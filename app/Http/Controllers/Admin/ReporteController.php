<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Vivienda;
use App\Models\User;
use App\Models\Egreso;
use App\Models\Lectura;
use App\Models\CobroAgua;
use App\Models\CobroMantenimiento;
use App\Models\CobroRemesa;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Barryvdh\DomPDF\Facade\Pdf;

class ReporteController extends Controller
{
    // 1. Obtiene toda la data para el Reporte General (con filtro opcional por rango de fechas y rubro)
    private function getDatosReporteGeneral(Request $request)
    {
        $fechaInicio = $request->get('fecha_inicio');
        $fechaFin    = $request->get('fecha_fin');
        $rubro       = $request->filled('rubro') ? $request->get('rubro') : 'todos';

        // 1. AGUA POTABLE
        $qAgua = CobroAgua::with('vivienda')->where('estado_pago', 'Pagado');
        if ($fechaInicio) $qAgua->whereDate('fecha_pago', '>=', $fechaInicio);
        if ($fechaFin)    $qAgua->whereDate('fecha_pago', '<=', $fechaFin);
        $pagosAgua = $qAgua->orderByDesc('fecha_pago')->get();
        $ingAgua   = $pagosAgua->sum('total_pagar');

        // 2. MANTENIMIENTO
        $qMante = CobroMantenimiento::with('vivienda')->where('estado_pago', 'Pagado');
        if ($fechaInicio) $qMante->whereDate('fecha_pago', '>=', $fechaInicio);
        if ($fechaFin)    $qMante->whereDate('fecha_pago', '<=', $fechaFin);
        $pagosMante = $qMante->orderByDesc('fecha_pago')->get();
        $ingMante   = $pagosMante->sum('monto_fijo');

        // 3. EXPENSAS / REMESAS
        $qRemesas = CobroRemesa::with('vivienda')
            ->selectRaw('id_vivienda, mes, anio, MAX(fecha_pago) as fecha_pago, SUM(monto_pactado) as monto_pactado')
            ->where('estado_pago', 'Pagado');
        if ($fechaInicio) $qRemesas->whereDate('fecha_pago', '>=', $fechaInicio);
        if ($fechaFin)    $qRemesas->whereDate('fecha_pago', '<=', $fechaFin);
        $pagosRemesas = $qRemesas->groupBy('id_vivienda', 'mes', 'anio')->orderByDesc('fecha_pago')->get();
        $ingRemesas   = $pagosRemesas->sum('monto_pactado');

        // 4. RESERVAS DE ÁREAS RECREATIVAS
        $qReservas = DB::table('reservas')
            ->join('areas_recreativas', 'reservas.id_area', '=', 'areas_recreativas.id_area')
            ->leftJoin('viviendas', 'reservas.id_vivienda', '=', 'viviendas.id_vivienda')
            ->where('reservas.estado_pago', 'Pagado')
            ->where('reservas.estado_reserva', 'Aceptado');
        if ($fechaInicio) $qReservas->whereDate('reservas.fecha_reserva', '>=', $fechaInicio);
        if ($fechaFin)    $qReservas->whereDate('reservas.fecha_reserva', '<=', $fechaFin);
        $pagosReservas = $qReservas->select(
                'reservas.fecha_reserva as fecha',
                DB::raw("COALESCE(viviendas.nro_casa, 'S/N') as casa"),
                DB::raw("CONCAT('Alquiler: ', areas_recreativas.nombre_area) as concepto"),
                'reservas.costo_pactado as monto'
            )
            ->orderByDesc('reservas.fecha_reserva')
            ->get();
        $ingReservas = $pagosReservas->sum('monto') ?? 0;

        // 5. EGRESOS (GASTOS REALIZADOS)
        $qEgresos = Egreso::query();
        if ($fechaInicio) $qEgresos->whereDate('fecha_egreso', '>=', $fechaInicio);
        if ($fechaFin)    $qEgresos->whereDate('fecha_egreso', '<=', $fechaFin);
        $listaEgresos = $qEgresos->orderBy('fecha_egreso', 'desc')->get();
        $totalEgresos = $listaEgresos->sum('monto');

        // 6. CONSOLIDADO
        $totalIngresos = $ingAgua + $ingMante + $ingRemesas + $ingReservas;
        $saldoCaja     = $totalIngresos - $totalEgresos;

        // Listas formateadas por rubro
        $detallesAgua = $pagosAgua->map(fn($i) => (object)[
            'fecha'    => $i->fecha_pago,
            'casa'     => $i->vivienda->nro_casa ?? 'S/N',
            'concepto' => 'Agua ' . $i->mes . '/' . $i->anio,
            'rubro'    => 'Agua',
            'monto'    => $i->total_pagar,
        ]);

        $detallesMante = $pagosMante->map(fn($i) => (object)[
            'fecha'    => $i->fecha_pago,
            'casa'     => $i->vivienda->nro_casa ?? 'S/N',
            'concepto' => 'Mantenimiento ' . $i->mes . '/' . $i->anio,
            'rubro'    => 'Mantenimiento',
            'monto'    => $i->monto_fijo,
        ]);

        $detallesRemesas = $pagosRemesas->map(fn($i) => (object)[
            'fecha'    => $i->fecha_pago,
            'casa'     => $i->vivienda->nro_casa ?? 'S/N',
            'concepto' => 'Expensas Totales ' . $i->mes . '/' . $i->anio,
            'rubro'    => 'Expensas',
            'monto'    => $i->monto_pactado,
        ]);

        $detallesReservas = $pagosReservas->map(fn($r) => (object)[
            'fecha'    => $r->fecha,
            'casa'     => $r->casa,
            'concepto' => $r->concepto,
            'rubro'    => 'Reservas',
            'monto'    => $r->monto,
        ]);

        $listaIngresos = $detallesAgua
            ->concat($detallesMante)
            ->concat($detallesRemesas)
            ->concat($detallesReservas)
            ->sortByDesc('fecha')
            ->values();

        return [
            'rubro'            => $rubro,
            'fechaInicio'      => $fechaInicio,
            'fechaFin'         => $fechaFin,
            'ingAgua'          => $ingAgua,
            'ingMante'         => $ingMante,
            'ingRemesas'       => $ingRemesas,
            'ingReservas'      => $ingReservas,
            'totalIngresos'    => $totalIngresos,
            'totalEgresos'     => $totalEgresos,
            'saldoCaja'        => $saldoCaja,
            'totalPendiente'   => CobroAgua::where('estado_pago', 'Pendiente')->sum('total_pagar'),
            'totalUsuarios'    => User::where('id_rol', 3)->count(),
            'detallesAgua'     => $detallesAgua,
            'detallesMante'    => $detallesMante,
            'detallesRemesas'  => $detallesRemesas,
            'detallesReservas' => $detallesReservas,
            'listaIngresos'    => $listaIngresos,
            'listaEgresos'     => $listaEgresos,
        ];
    }

// 2. Obtiene toda la data para el Reporte de Morosidad (solo por rango de fechas)
    private function getDatosMorosidad(Request $request)
    {
        $fechaInicio = $request->get('fecha_inicio');
        $fechaFin    = $request->get('fecha_fin');

        $periodoInicio = $fechaInicio
            ? (\Carbon\Carbon::parse($fechaInicio)->year * 100 + \Carbon\Carbon::parse($fechaInicio)->month)
            : null;
        $periodoFin = $fechaFin
            ? (\Carbon\Carbon::parse($fechaFin)->year * 100 + \Carbon\Carbon::parse($fechaFin)->month)
            : null;

        // 1. Agua pendiente
        $qAgua = CobroAgua::with('vivienda.propietario')->where('estado_pago', 'Pendiente');
        if ($periodoInicio) $qAgua->whereRaw('(anio * 100 + mes) >= ?', [$periodoInicio]);
        if ($periodoFin)    $qAgua->whereRaw('(anio * 100 + mes) <= ?', [$periodoFin]);
        $pendientesAgua = $qAgua->get();

        // 2. Mantenimiento pendiente
        $qMante = CobroMantenimiento::with('vivienda.propietario')->where('estado_pago', 'Pendiente');
        if ($periodoInicio) $qMante->whereRaw('(anio * 100 + mes) >= ?', [$periodoInicio]);
        if ($periodoFin)    $qMante->whereRaw('(anio * 100 + mes) <= ?', [$periodoFin]);
        $pendientesMante = $qMante->get();

        // 3. Expensas / Remesas pendientes
        $qRemesas = CobroRemesa::with('vivienda.propietario')
            ->selectRaw('id_vivienda, mes, anio, SUM(monto_pactado) as monto_pactado')
            ->where('estado_pago', 'Pendiente');
        if ($periodoInicio) $qRemesas->whereRaw('(anio * 100 + mes) >= ?', [$periodoInicio]);
        if ($periodoFin)    $qRemesas->whereRaw('(anio * 100 + mes) <= ?', [$periodoFin]);
        $pendientesRemesas = $qRemesas->groupBy('id_vivienda', 'mes', 'anio')->get();

        // 4. Reservas pendientes aceptadas
        $qReservas = DB::table('reservas')
            ->join('areas_recreativas', 'reservas.id_area', '=', 'areas_recreativas.id_area')
            ->leftJoin('viviendas', 'reservas.id_vivienda', '=', 'viviendas.id_vivienda')
            ->join('usuarios', 'reservas.id_usuario', '=', 'usuarios.id_usuario')
            ->where('reservas.estado_pago', 'Pendiente')
            ->where('reservas.estado_reserva', 'Aceptado');
        if ($fechaInicio) $qReservas->whereDate('reservas.fecha_reserva', '>=', $fechaInicio);
        if ($fechaFin)    $qReservas->whereDate('reservas.fecha_reserva', '<=', $fechaFin);
        $pendientesReservas = $qReservas->select(
                'reservas.*',
                'viviendas.nro_casa',
                'usuarios.nombre',
                'areas_recreativas.nombre_area'
            )->get();

        $todoPendiente = collect();

        foreach ($pendientesAgua as $a) {
            $todoPendiente->push((object)[
                'mes'         => $a->mes,
                'anio'        => $a->anio,
                'monto'       => $a->total_pagar,
                'casa'        => $a->vivienda->nro_casa ?? 'S/N',
                'propietario' => $a->vivienda->propietario->nombre ?? 'S/N',
                'concepto'    => 'Agua Potable'
            ]);
        }
        foreach ($pendientesMante as $m) {
            $todoPendiente->push((object)[
                'mes'         => $m->mes,
                'anio'        => $m->anio,
                'monto'       => $m->monto_fijo,
                'casa'        => $m->vivienda->nro_casa ?? 'S/N',
                'propietario' => $m->vivienda->propietario->nombre ?? 'S/N',
                'concepto'    => 'Mantenimiento Fijo'
            ]);
        }
        foreach ($pendientesRemesas as $r) {
            $todoPendiente->push((object)[
                'mes'         => $r->mes,
                'anio'        => $r->anio,
                'monto'       => $r->monto_pactado,
                'casa'        => $r->vivienda->nro_casa ?? 'S/N',
                'propietario' => $r->vivienda->propietario->nombre ?? 'S/N',
                'concepto'    => 'Total Expensas/Remesas'
            ]);
        }
        foreach ($pendientesReservas as $res) {
            $todoPendiente->push((object)[
                'mes'         => \Carbon\Carbon::parse($res->fecha_reserva)->month,
                'anio'        => \Carbon\Carbon::parse($res->fecha_reserva)->year,
                'monto'       => $res->costo_pactado,
                'casa'        => $res->nro_casa ?? 'S/N',
                'propietario' => $res->nombre,
                'concepto'    => 'Alquiler: ' . $res->nombre_area
            ]);
        }

        $todoPendiente = $todoPendiente->sortByDesc(fn($item) => ($item->anio * 100) + $item->mes)->values();

        return [
            'fechaInicio'      => $fechaInicio,
            'fechaFin'         => $fechaFin,
            'morosidadPorMes'  => $todoPendiente->groupBy(['anio', 'mes']),
            'totalDeudaGlobal' => $todoPendiente->sum('monto')
        ];
    }
// 3. Obtiene toda la data para el Reporte de una sola Vivienda (con filtro opcional por año)
    private function getDatosVivienda($id_vivienda, $anio = null)
    {
        $vivienda = Vivienda::with('propietario')->findOrFail($id_vivienda);

        // 1. Agua
        $qAgua = CobroAgua::where('id_vivienda', $id_vivienda)
            ->where('estado_pago', '!=', 'Anulado');
        if ($anio) $qAgua->where('anio', $anio);

        // 2. Mantenimiento
        $qMante = CobroMantenimiento::where('id_vivienda', $id_vivienda)
            ->where('estado_pago', '!=', 'Anulado');
        if ($anio) $qMante->where('anio', $anio);

        // 3. Lecturas
        $qLecturas = Lectura::where('id_vivienda', $id_vivienda)
            ->where('estado_lectura', '!=', 'Anulada');
        if ($anio) $qLecturas->where('periodo_anio', $anio);

        // 4. Expensas / Remesas
        $qRemesas = CobroRemesa::selectRaw('id_vivienda, mes, anio, estado_pago, SUM(monto_pactado) as monto_pactado')
            ->where('id_vivienda', $id_vivienda)
            ->where('estado_pago', '!=', 'Anulado');
        if ($anio) $qRemesas->where('anio', $anio);

        // 5. Reservas de esta vivienda
        $qReservas = DB::table('reservas')
            ->join('areas_recreativas', 'reservas.id_area', '=', 'areas_recreativas.id_area')
            ->where('reservas.estado_pago', '!=', 'Anulado')
            ->where(function ($q) use ($vivienda) {
                $q->where('reservas.id_vivienda', $vivienda->id_vivienda);
                if ($vivienda->id_propietario) {
                    $q->orWhere(function ($q2) use ($vivienda) {
                        $q2->whereNull('reservas.id_vivienda')
                           ->where('reservas.id_usuario', $vivienda->id_propietario);
                    });
                }
            });
        if ($anio) $qReservas->whereYear('reservas.fecha_reserva', $anio);

        return [
            'vivienda'          => $vivienda,
            'anio'              => $anio,
            'pagosAgua'         => $qAgua->orderBy('anio', 'desc')->orderBy('mes', 'desc')->get(),
            'pagosMante'        => $qMante->orderBy('anio', 'desc')->orderBy('mes', 'desc')->get(),
            'historialLecturas' => $qLecturas->orderBy('periodo_anio', 'desc')->orderBy('periodo_mes', 'desc')->get(),
            'pagosRemesas'      => $qRemesas->groupBy('id_vivienda', 'mes', 'anio', 'estado_pago')
                                            ->orderBy('anio', 'desc')->orderBy('mes', 'desc')->get(),
            'pagosReservas'     => $qReservas->select('reservas.*', 'areas_recreativas.nombre_area')
                                             ->orderBy('fecha_reserva', 'desc')->get(),
        ];
    }

    /* --- 1. REPORTE GENERAL --- */
    public function index(Request $request)
    {
        $data = $this->getDatosReporteGeneral($request);

        $vista = view()->exists('admin.reportes.general') ? 'admin.reportes.general' : 'admin.reportes.index';
        return view($vista, $data);
    }

    public function descargarGeneral(Request $request)
    {
        $data = $this->getDatosReporteGeneral($request);

        $nombresArchivo = [
            'agua'          => 'Reporte_Agua_SIDUMSS.pdf',
            'mantenimiento' => 'Reporte_Mantenimiento_SIDUMSS.pdf',
            'remesas'       => 'Reporte_Expensas_SIDUMSS.pdf',
            'reservas'      => 'Reporte_Reservas_SIDUMSS.pdf',
            'egresos'       => 'Reporte_Egresos_SIDUMSS.pdf',
        ];
        $nombrePdf = $nombresArchivo[$data['rubro'] ?? 'todos'] ?? 'Reporte_General_SIDUMSS.pdf';

        $vistaPdf = view()->exists('admin.reportes.general_pdf') ? 'admin.reportes.general_pdf' : 'admin.reportes.pdf_general';
        $pdf = Pdf::loadView($vistaPdf, $data);
        return $pdf->setPaper('letter', 'portrait')->download($nombrePdf);
    }
/* --- 2. REPORTE POR VIVIENDA --- */
    public function porVivienda(Request $request)
    {
        $viviendas = Vivienda::with('propietario')->orderByRaw('CAST(nro_casa AS UNSIGNED) ASC')->get();
        $viviendaSeleccionada = null;
        $anio = $request->get('anio');
        $datos = [
            'pagosAgua' => [], 'pagosMante' => [], 'pagosRemesas' => [],
            'historialLecturas' => [], 'pagosReservas' => [], 'anio' => $anio
        ];

        if ($request->filled('nro_casa')) {
            $termino = trim(str_ireplace(['casa', '#'], '', $request->nro_casa));
            $viviendaSeleccionada = Vivienda::with('propietario')
                ->where('nro_casa', $request->nro_casa)
                ->orWhere('nro_casa', $termino)
                ->first();

            if (!$viviendaSeleccionada) {
                return redirect()->route('admin.reportes.vivienda')->with('error', "No se encontró la vivienda '{$request->nro_casa}'.");
            }
        } elseif ($request->filled('id_vivienda')) {
            $viviendaSeleccionada = Vivienda::with('propietario')->find($request->id_vivienda);
        }

        if ($viviendaSeleccionada) {
            $datos = $this->getDatosVivienda($viviendaSeleccionada->id_vivienda, $anio);
        }

        return view('admin.reportes.vivienda', array_merge(compact('viviendas', 'viviendaSeleccionada'), $datos));
    }

    public function descargarPorVivienda(Request $request, $id)
    {
        $anio = $request->get('anio');
        $datos = $this->getDatosVivienda($id, $anio);

        if (!$anio) {
            $datos['historialLecturas'] = $datos['historialLecturas']->take(12);
        }

        $sufijoAnio = $anio ? "_{$anio}" : '';
        $pdf = Pdf::loadView('admin.reportes.vivienda_pdf', $datos);
        return $pdf->setPaper('letter', 'portrait')->download("Reporte_Casa_{$datos['vivienda']->nro_casa}{$sufijoAnio}.pdf");
    }

    /* --- 3. REPORTE DE MOROSIDAD --- */
/* --- 3. REPORTE DE MOROSIDAD --- */
    public function morosidad(Request $request)
    {
        return view('admin.reportes.morosidad', $this->getDatosMorosidad($request));
    }

    public function descargarMorosidad(Request $request)
    {
        $pdf = Pdf::loadView('admin.reportes.morosidad_pdf', $this->getDatosMorosidad($request));
        return $pdf->setPaper('letter', 'portrait')->download('Reporte_Morosidad_Cronologico.pdf');
    }
    public function descargarExcel(Request $request)
    {
        $data = $this->getDatosReporteGeneral($request);

        $nombresArchivo = [
            'agua'          => 'Reporte_Agua_SIDUMSS.xls',
            'mantenimiento' => 'Reporte_Mantenimiento_SIDUMSS.xls',
            'remesas'       => 'Reporte_Expensas_SIDUMSS.xls',
            'reservas'      => 'Reporte_Reservas_SIDUMSS.xls',
            'egresos'       => 'Reporte_Egresos_SIDUMSS.xls',
        ];
        $nombreExcel = $nombresArchivo[$data['rubro'] ?? 'todos'] ?? 'Reporte_General_SIDUMSS.xls';

        $contenido = view('admin.reportes.general_excel', $data)->render();

        return response("\xEF\xBB\xBF" . $contenido, 200, [
            'Content-Type'        => 'application/vnd.ms-excel; charset=UTF-8',
            'Content-Disposition' => "attachment; filename=\"{$nombreExcel}\"",
            'Pragma'              => 'no-cache',
            'Expires'             => '0',
        ]);
    }
    public function descargarExcelPorVivienda(Request $request, $id)
    {
        $anio  = $request->get('anio');
        $datos = $this->getDatosVivienda($id, $anio);

        if (!$anio) {
            $datos['historialLecturas'] = $datos['historialLecturas']->take(12);
        }

        $sufijoAnio  = $anio ? "_{$anio}" : '';
        $nombreExcel = "Reporte_Casa_{$datos['vivienda']->nro_casa}{$sufijoAnio}.xls";
        $contenido   = view('admin.reportes.vivienda_excel', $datos)->render();

        return response("\xEF\xBB\xBF" . $contenido, 200, [
            'Content-Type'        => 'application/vnd.ms-excel; charset=UTF-8',
            'Content-Disposition' => "attachment; filename=\"{$nombreExcel}\"",
            'Pragma'              => 'no-cache',
            'Expires'             => '0',
        ]);
    }

    public function descargarExcelMorosidad(Request $request)
    {
        $datos       = $this->getDatosMorosidad($request);
        $nombreExcel = 'Reporte_Morosidad_SIDUMSS.xls';
        $contenido   = view('admin.reportes.morosidad_excel', $datos)->render();

        return response("\xEF\xBB\xBF" . $contenido, 200, [
            'Content-Type'        => 'application/vnd.ms-excel; charset=UTF-8',
            'Content-Disposition' => "attachment; filename=\"{$nombreExcel}\"",
            'Pragma'              => 'no-cache',
            'Expires'             => '0',
        ]);
    }
}
