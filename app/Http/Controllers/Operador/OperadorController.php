<?php

namespace App\Http\Controllers\Operador;

use App\Http\Controllers\Controller;
use App\Models\Vivienda;
use App\Models\Lectura;
use App\Models\CobroAgua;
use App\Models\CobroMantenimiento;
use App\Models\CobroRemesa;
use App\Models\ConfiguracionTarifa;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;
use Carbon\Carbon;

class OperadorController extends Controller
{
    /**
     * PÁGINA 1: DASHBOARD (Estadísticas de trabajo)
     */
    public function index()
    {
        $idOperador = Auth::id();
        $mesActual  = now()->month;
        $anioActual = now()->year;

        // 1. Total de casas en la urbanización
        $totalCasas = Vivienda::count();

        // 2. Lecturas VÁLIDAS del mes actual (Ignora las anuladas en las estadísticas)
        $lecturasMesQuery = Lectura::where('periodo_mes', $mesActual)
            ->where('periodo_anio', $anioActual)
            ->where('estado_lectura', 'Valida');

        $lecturasDelMesCount = (clone $lecturasMesQuery)->count();
        $consumoTotalMes     = (clone $lecturasMesQuery)->sum('consumo_m3') ?? 0;
        $promedioConsumo     = (clone $lecturasMesQuery)->avg('consumo_m3') ?? 0;

        // 3. Lecturas válidas registradas HOY
        $lecturasHoyCount = Lectura::where('id_operador', $idOperador)
            ->where('estado_lectura', 'Valida')
            ->whereDate('fecha_registro', now()->toDateString())
            ->count();

        // 4. Porcentaje de avance de trabajo este mes
        $porcentajeAvance = $totalCasas > 0 ? round(($lecturasDelMesCount / $totalCasas) * 100) : 0;
        $casasFaltantes   = max(0, $totalCasas - $lecturasDelMesCount);

        // 5. Historial reciente del operador
        $lecturas = Lectura::where('id_operador', $idOperador)
            ->with('vivienda.propietario')
            ->orderBy('fecha_registro', 'desc')
            ->take(10)
            ->get();

        return view('operador.dashboard', compact(
            'lecturas',
            'lecturasHoyCount',
            'lecturasDelMesCount',
            'totalCasas',
            'casasFaltantes',
            'porcentajeAvance',
            'consumoTotalMes',
            'promedioConsumo'
        ));
    }

    /**
     * PÁGINA 2: FORMULARIO DE NUEVA LECTURA
     */
    public function nuevaLectura()
    {
        $viviendas = Vivienda::with('propietario')
            ->orderByRaw('CAST(nro_casa AS UNSIGNED) ASC')
            ->get();

        // Obtenemos la última lectura real VÁLIDA de cada casa (ignorando las anuladas)
        foreach ($viviendas as $v) {
            $ultima = Lectura::where('id_vivienda', $v->id_vivienda)
                             ->where('estado_lectura', 'Valida')
                             ->orderBy('periodo_anio', 'desc')
                             ->orderBy('periodo_mes', 'desc')
                             ->orderBy('id_lectura', 'desc')
                             ->first();

            $v->ultima_lectura = $ultima ? floatval($ultima->lectura_actual) : 0.00;
        }

        return view('operador.lecturas_form', compact('viviendas'));
    }

    /**
     * ACCIÓN: PROCESAR Y VALIDAR EL GUARDADO (Mes actual o mes anterior)
     */
    public function guardarLectura(Request $request)
    {
        $hoy           = Carbon::now();
        $mesActual     = (int) $hoy->month;
        $anioActual    = (int) $hoy->year;

        $fechaAnterior = $hoy->copy()->subMonthNoOverflow();
        $mesAnterior   = (int) $fechaAnterior->month;
        $anioAnterior  = (int) $fechaAnterior->year;

        // 1. VALIDACIÓN INICIAL DE CAMPOS
        $request->validate([
            'id_vivienda'    => ['required', 'exists:viviendas,id_vivienda'],
            'lectura_actual' => ['required', 'numeric', 'min:0.01'],
            'mes'            => ['required', 'integer', 'between:1,12'],
            'anio'           => ['required', 'integer', 'min:2020', 'max:' . $anioActual],
        ], [
            'id_vivienda.required'    => 'Debe buscar y seleccionar una vivienda válida.',
            'id_vivienda.exists'      => 'La vivienda seleccionada no existe en el sistema.',
            'lectura_actual.required' => 'Debe ingresar la nueva lectura del medidor.',
            'lectura_actual.numeric'  => 'La lectura debe ser un valor numérico.',
            'lectura_actual.min'      => 'La lectura no puede ser cero ni negativa.',
            'mes.required'            => 'Debe seleccionar el mes de la lectura.',
            'mes.between'             => 'El mes seleccionado no es válido.',
            'anio.required'           => 'Debe seleccionar el año de la lectura.',
        ]);

        $mes  = (int) $request->mes;
        $anio = (int) $request->anio;

        // Validar que el periodo sea ÚNICAMENTE el mes actual o el mes inmediatamente anterior
        $esMesActual   = ($mes === $mesActual && $anio === $anioActual);
        $esMesAnterior = ($mes === $mesAnterior && $anio === $anioAnterior);

        if (!$esMesActual && !$esMesAnterior) {
            $nombreActual   = $hoy->copy()->translatedFormat('F Y');
            $nombreAnterior = $fechaAnterior->copy()->translatedFormat('F Y');
            return back()->withInput()->withErrors([
                'mes' => "Solo se permite registrar lecturas del mes anterior ({$nombreAnterior}) o del mes actual ({$nombreActual})."
            ]);
        }

        $nombreMesSeleccionado = Carbon::create($anio, $mes, 1)->translatedFormat('F');

        DB::beginTransaction();

        try {
            // 2. VALIDAR QUE LA VIVIENDA TENGA PROPIETARIO
            $vivienda = Vivienda::with('propietario')->findOrFail($request->id_vivienda);
            if (!$vivienda->id_propietario) {
                throw new \Exception("La Casa #{$vivienda->nro_casa} no tiene un propietario asignado. No se puede emitir el cobro.");
            }

            // 3. VALIDAR DUPLICIDAD PARA EL MES Y AÑO SELECCIONADOS (SOLO LECTURAS VÁLIDAS)
            $yaRegistrada = Lectura::where('id_vivienda', $request->id_vivienda)
                                   ->where('periodo_mes', $mes)
                                   ->where('periodo_anio', $anio)
                                   ->where('estado_lectura', 'Valida')
                                   ->exists();

            if ($yaRegistrada) {
                throw new \Exception("Ya existe una lectura activa para la Casa #{$vivienda->nro_casa} en {$nombreMesSeleccionado} {$anio}.");
            }

            // 3.1 VALIDAR QUE NO EXISTA YA UNA LECTURA POSTERIOR (para no alterar el historial del medidor)
            $existePosterior = Lectura::where('id_vivienda', $request->id_vivienda)
                ->where('estado_lectura', 'Valida')
                ->where(function ($q) use ($anio, $mes) {
                    $q->where('periodo_anio', '>', $anio)
                      ->orWhere(function ($q2) use ($anio, $mes) {
                          $q2->where('periodo_anio', $anio)
                             ->where('periodo_mes', '>', $mes);
                      });
                })
                ->exists();

            if ($existePosterior) {
                throw new \Exception("No puede registrar {$nombreMesSeleccionado} {$anio} porque la Casa #{$vivienda->nro_casa} ya tiene una lectura registrada de un mes posterior.");
            }

            // 4. OBTENER LA ÚLTIMA LECTURA VÁLIDA ANTERIOR PARA COMPARAR
            $ultimaLectura = Lectura::where('id_vivienda', $request->id_vivienda)
                                    ->where('estado_lectura', 'Valida')
                                    ->orderBy('periodo_anio', 'desc')
                                    ->orderBy('periodo_mes', 'desc')
                                    ->orderBy('id_lectura', 'desc')
                                    ->first();

            $lecturaAnterior = $ultimaLectura ? floatval($ultimaLectura->lectura_actual) : 0.00;
            $lecturaActual   = floatval($request->lectura_actual);

            if ($lecturaActual <= $lecturaAnterior) {
                throw new \Exception("La nueva lectura ({$lecturaActual} m³) debe ser MAYOR a la lectura anterior ({$lecturaAnterior} m³).");
            }

            $consumoM3 = $lecturaActual - $lecturaAnterior;

            // 5. OBTENER TARIFAS VIGENTES
            $tarifa = ConfiguracionTarifa::where('estado', true)->first();
            if (!$tarifa) {
                throw new \Exception("No hay tarifas configuradas en el sistema.");
            }

            // 6. GUARDAR LA NUEVA LECTURA COMO 'Valida' CON EL MES Y AÑO SELECCIONADOS
            $nuevaLectura = Lectura::create([
                'id_vivienda'      => $request->id_vivienda,
                'id_operador'      => Auth::id(),
                'periodo_mes'      => $mes,
                'periodo_anio'     => $anio,
                'lectura_anterior' => $lecturaAnterior,
                'lectura_actual'   => $lecturaActual,
                'consumo_m3'       => $consumoM3,
                'estado_lectura'   => 'Valida',
            ]);

            // 7. GENERAR LOS 3 AVISOS DE COBRO CON EL MES Y AÑO SELECCIONADOS

            // --- AVISO 1: AGUA POTABLE ---
            $subtotalAgua   = $consumoM3 * $tarifa->precio_m3_agua;
            $tieneDeudaAgua = CobroAgua::where('id_vivienda', $request->id_vivienda)
                                       ->where('estado_pago', 'Pendiente')->exists();
            $montoMora = $tieneDeudaAgua ? ($subtotalAgua * ($tarifa->porcentaje_mora / 100)) : 0;

            CobroAgua::create([
                'id_vivienda'          => $request->id_vivienda,
                'id_lectura'           => $nuevaLectura->id_lectura,
                'mes'                  => $mes,
                'anio'                 => $anio,
                'subtotal_consumo'     => $subtotalAgua,
                'monto_alcantarillado' => $tarifa->monto_alcantarillado,
                'monto_mora'           => $montoMora,
                'total_pagar'          => $subtotalAgua + $tarifa->monto_alcantarillado + $montoMora,
                'estado_pago'          => 'Pendiente'
            ]);

            // --- AVISO 2: MANTENIMIENTO ---
            CobroMantenimiento::create([
                'id_vivienda' => $request->id_vivienda,
                'mes'         => $mes,
                'anio'        => $anio,
                'monto_fijo'  => $tarifa->monto_mantenimiento_fijo,
                'estado_pago' => 'Pendiente'
            ]);

            // --- AVISO 3: REMESAS / EXPENSAS ---
            $remesasConfigs = DB::table('remesas_config')->get();

            foreach ($remesasConfigs as $remesa) {
                CobroRemesa::create([
                    'id_vivienda'      => $request->id_vivienda,
                    'id_remesa_config' => $remesa->id_remesa_config,
                    'mes'              => $mes,
                    'anio'             => $anio,
                    'monto_pactado'    => $remesa->monto_estandar,
                    'estado_pago'      => 'Pendiente'
                ]);
            }

            DB::commit();
            return redirect()->route('operador.lecturas.crear')
                ->with('success', "¡Éxito! Lectura de {$nombreMesSeleccionado} {$anio} registrada para la Casa #{$vivienda->nro_casa}.");

        } catch (\Exception $e) {
            DB::rollBack();
            return back()->withInput()->withErrors(['error' => $e->getMessage()]);
        }
    }

    public function verlectura(Request $request)
    {
        $query = DB::table('lecturas as l')
            ->join('viviendas as v', 'l.id_vivienda', '=', 'v.id_vivienda')
            ->join('usuarios as op', 'l.id_operador', '=', 'op.id_usuario')
            ->leftJoin('usuarios as prop', 'v.id_propietario', '=', 'prop.id_usuario')
            ->leftJoin('cobros_agua as ca', 'l.id_lectura', '=', 'ca.id_lectura')
            ->select(
                'l.*',
                'v.nro_casa',
                'v.nro_lote',
                'v.calle',
                'v.tipo_vivienda',
                'v.nro_medidor',
                DB::raw("CONCAT(op.nombre, ' ', COALESCE(op.apellido_paterno, '')) as operador_nombre"),
                DB::raw("IF(prop.id_usuario IS NOT NULL, CONCAT(prop.nombre, ' ', COALESCE(prop.apellido_paterno, '')), NULL) as propietario_nombre"),
                'ca.total_pagar',
                'ca.estado_pago'
            );

        // Filtros
        if ($request->filled('buscar')) {
            $buscar = '%' . trim($request->buscar) . '%';
            $query->where(function ($q) use ($buscar) {
                $q->where('v.nro_casa', 'LIKE', $buscar)
                  ->orWhere('v.nro_medidor', 'LIKE', $buscar)
                  ->orWhere('v.calle', 'LIKE', $buscar)
                  ->orWhere('v.nro_lote', 'LIKE', $buscar);
            });
        }

        if ($request->filled('mes')) {
            $query->where('l.periodo_mes', $request->mes);
        }

        if ($request->filled('anio')) {
            $query->where('l.periodo_anio', $request->anio);
        }

        if ($request->filled('estado')) {
            $query->where('l.estado_lectura', $request->estado);
        }

        // Totales para las tarjetas de resumen (con los mismos filtros aplicados)
        $resumenQuery = clone $query;
        $resumen = DB::table(DB::raw("({$resumenQuery->toSql()}) as sub"))
            ->mergeBindings($resumenQuery)
            ->selectRaw("
                COUNT(*) as total_lecturas,
                COALESCE(SUM(CASE WHEN estado_lectura = 'Valida' THEN consumo_m3 ELSE 0 END), 0) as total_consumo,
                SUM(CASE WHEN estado_lectura = 'Valida' THEN 1 ELSE 0 END) as total_validas,
                SUM(CASE WHEN estado_lectura = 'Anulada' THEN 1 ELSE 0 END) as total_anuladas
            ")
            ->first();

        $lecturas = $query
            ->orderByDesc('l.periodo_anio')
            ->orderByDesc('l.periodo_mes')
            ->orderByDesc('l.fecha_registro')
            ->paginate(15);

        return view('operador.verlecturas', compact('lecturas', 'resumen'));
    }
}