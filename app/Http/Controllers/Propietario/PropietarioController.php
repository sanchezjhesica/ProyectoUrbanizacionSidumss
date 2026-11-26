<?php

namespace App\Http\Controllers\Propietario;

use App\Http\Controllers\Controller;
use App\Models\Vivienda;
use App\Models\CobroAgua;
use App\Models\CobroMantenimiento;
use App\Models\CobroRemesa;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Hash;

class PropietarioController extends Controller
{
    public function index() {
        $id_usuario = Auth::id(); 
        $viviendas = Vivienda::where('id_propietario', $id_usuario)->get();
        return view('propietario.dashboard', compact('viviendas'));
    }

    public function misAvisos() {
        $id_usuario = Auth::id();
        $misViviendasIds = Vivienda::where('id_propietario', $id_usuario)->pluck('id_vivienda');

        $avisosAgua = CobroAgua::with('vivienda')
            ->whereIn('id_vivienda', $misViviendasIds)
            ->where('estado_pago', '!=', 'Anulado')
            ->orderBy('anio', 'desc')
            ->orderBy('mes', 'desc')
            ->get();

        foreach ($avisosAgua as $aviso) {
            $montoReservas = DB::table('reservas')
                ->where('id_vivienda', $aviso->id_vivienda)
                ->whereMonth('fecha_reserva', $aviso->mes)
                ->whereYear('fecha_reserva', $aviso->anio)
                ->where('estado_reserva', 'Aceptado')
                ->sum('costo_pactado');

            $aviso->total_real = $aviso->total_pagar + $montoReservas;
        }
            
        $avisosMantenimiento = CobroMantenimiento::with('vivienda')
            ->whereIn('id_vivienda', $misViviendasIds)
            ->where('estado_pago', '!=', 'Anulado')
            ->orderBy('anio', 'desc')
            ->orderBy('mes', 'desc')
            ->get();
            
        $avisosRemesas = CobroRemesa::with('vivienda')
            ->whereIn('id_vivienda', $misViviendasIds)
            ->where('estado_pago', '!=', 'Anulado') // Excluye cualquier registro anulado desde el inicio
            ->select(
                'id_vivienda', 
                'mes', 
                'anio', 
                DB::raw('MAX(estado_pago) as estado_pago'), 
                DB::raw('SUM(monto_pactado) as total_mes'), 
                DB::raw('MAX(id_cobro_remesa) as id_referencia')
            )
            ->groupBy('id_vivienda', 'mes', 'anio')
            ->orderBy('anio', 'desc')
            ->orderBy('mes', 'desc')
            ->get();

        $config = DB::table('configuracion_tarifas')->where('estado', true)->first();

        return view('propietario.avisos', compact('avisosAgua', 'avisosMantenimiento', 'avisosRemesas', 'config'));
    }

    public function misReservas() {
        $id_usuario = Auth::id();

        $misViviendas = Vivienda::where('id_propietario', $id_usuario)
            ->orderByRaw('CAST(nro_casa AS UNSIGNED) ASC')
            ->get();

        $reservas = DB::table('reservas')
            ->join('areas_recreativas', 'reservas.id_area', '=', 'areas_recreativas.id_area')
            ->leftJoin('viviendas', 'reservas.id_vivienda', '=', 'viviendas.id_vivienda')
            ->where('reservas.id_usuario', $id_usuario)
            ->whereMonth('reservas.fecha_reserva', now()->month)
            ->whereYear('reservas.fecha_reserva', now()->year)
            ->select('reservas.*', 'areas_recreativas.nombre_area', 'viviendas.nro_casa') 
            ->orderBy('fecha_reserva', 'desc')
            ->get();

        $areas = DB::table('areas_recreativas')->get();
        return view('propietario.reservas', compact('reservas', 'areas', 'misViviendas'));
    }

    public function guardarReserva(Request $request) 
    {
        $request->validate([
            'id_vivienda' => 'required|exists:viviendas,id_vivienda',
            'id_area'     => 'required|exists:areas_recreativas,id_area',
            'fecha'       => 'required|date|after_or_equal:today',
            'hora_inicio' => 'nullable',
            'hora_fin'    => 'nullable',
        ], [
            'id_vivienda.required' => 'Debe seleccionar a qué vivienda se cargará el cobro de la reserva.',
            'fecha.after_or_equal' => 'No puede reservar en fechas pasadas.',
        ]);

        $id_usuario = Auth::id();
        $area = DB::table('areas_recreativas')->where('id_area', $request->id_area)->first();

        $horaInicio = $request->filled('hora_inicio') ? $request->hora_inicio : '08:00:00';
        $horaFin    = $request->filled('hora_fin')    ? $request->hora_fin    : '23:59:00';

        $consultaCruce = DB::table('reservas')
            ->where('id_area', $request->id_area)
            ->where('fecha_reserva', $request->fecha)
            ->whereIn('estado_reserva', ['Pendiente', 'Aceptado'])
            ->where(function($query) use ($horaInicio, $horaFin) {
                $query->whereBetween('hora_inicio', [$horaInicio, $horaFin])
                      ->orWhereBetween('hora_fin', [$horaInicio, $horaFin])
                      ->orWhere(function($sub) use ($horaInicio, $horaFin) {
                          $sub->where('hora_inicio', '<=', $horaInicio)
                              ->where('hora_fin', '>=', $horaFin);
                      });
            });

        if ($consultaCruce->exists()) {
            return back()->withInput()->withErrors([
                'cruce' => "El espacio '{$area->nombre_area}' ya tiene una reserva en el horario de {$horaInicio} a {$horaFin} para el día seleccionado."
            ]);
        }

        DB::table('reservas')->insert([
            'id_usuario'     => $id_usuario,
            'id_vivienda'    => $request->id_vivienda,
            'id_area'        => $request->id_area,
            'fecha_reserva'  => $request->fecha,
            'hora_inicio'    => $horaInicio,
            'hora_fin'       => $horaFin,
            'costo_pactado'  => $area->costo_reserva,
            'estado_pago'    => 'Pendiente',
            'estado_reserva' => 'Pendiente'
        ]);

        return redirect()->back()->with('success', 'Solicitud de reserva enviada con éxito. Pendiente de aprobación.');
    }

    public function descargarAvisoAgua($id) {
        $cobro = CobroAgua::with(['vivienda.propietario', 'lectura'])->findOrFail($id);
        
        $montoReservas = DB::table('reservas')
            ->where('id_vivienda', $cobro->id_vivienda)
            ->whereMonth('fecha_reserva', $cobro->mes)
            ->whereYear('fecha_reserva', $cobro->anio)
            ->where('estado_reserva', 'Aceptado')
            ->sum('costo_pactado') ?? 0;

        $pdf = Pdf::loadView('propietario.recibo_agua', compact('cobro', 'montoReservas'));
        $pdf->setPaper('letter', 'portrait');
        return $pdf->download("Aviso_Agua_{$cobro->mes}_{$cobro->anio}.pdf");
    }

    public function descargarAvisoMantenimiento($id) {
        $cobro = CobroMantenimiento::with(['vivienda.propietario'])->findOrFail($id);
        $pdf = Pdf::loadView('propietario.recibo_mantenimiento', compact('cobro'));
        $pdf->setPaper('letter', 'portrait');
        return $pdf->download("Aviso_Mantenimiento_{$cobro->mes}_{$cobro->anio}.pdf");
    }

    public function descargarAvisoRemesas($id) {
        $cobro = CobroRemesa::with(['vivienda.propietario'])->findOrFail($id);

        $detallesRemesas = CobroRemesa::with('configuracion')
            ->where('id_vivienda', $cobro->id_vivienda)
            ->where('mes', $cobro->mes)
            ->where('anio', $cobro->anio)
            ->where('estado_pago', '!=', 'Anulado')
            ->get();

        $pdf = Pdf::loadView('propietario.recibo_remesas', compact('cobro', 'detallesRemesas'));
        $pdf->setPaper('letter', 'portrait');
        return $pdf->download("Aviso_Expensas_{$cobro->mes}_{$cobro->anio}.pdf");
    }

    public function subirComprobante(Request $request)
    {
        $request->validate([
            'comprobante' => 'required|image|max:2048',
            'id_pago' => 'required',
            'tipo_pago' => 'required'
        ]);

        $ruta = $request->file('comprobante')->store('comprobantes', 'public');

        DB::table('comprobantes_pago')->insert([
            'id_usuario' => Auth::id(),
            'id_referencia_pago' => $request->id_pago,
            'tipo_pago' => $request->tipo_pago,
            'ruta_imagen' => $ruta,
            'estado' => 'Pendiente',
            'fecha_subida' => now()
        ]);

        return back()->with('success', '¡Comprobante enviado con éxito! Espere la validación del administrador.');
    }

    public function editPassword() {
        return view('propietario.seguridad');
    }

    public function updatePassword(Request $request) 
    {
        $request->validate([
            'current_password' => ['required'],
            'new_password'     => [
                'required', 
                'string', 
                'min:8', 
                'confirmed', 
                'different:current_password',
                'regex:/^(?=.*[a-z])(?=.*[A-Z])(?=.*\d)(?=.*[@$!%*?&#.\-_]).+$/'
            ],
        ], [
            'current_password.required' => 'Debe ingresar su contraseña actual.',
            'new_password.required'     => 'Debe ingresar la nueva contraseña.',
            'new_password.min'          => 'La nueva contraseña debe tener al menos 8 caracteres.',
            'new_password.confirmed'    => 'La confirmación de la nueva contraseña no coincide.',
            'new_password.different'    => 'La nueva contraseña debe ser diferente a la contraseña actual.',
            'new_password.regex'        => 'La nueva contraseña debe tener al menos una letra mayúscula, una minúscula, un número y un carácter especial (ej: @, $, !, %, *, ?, &, #, .).',
        ]);

        $user = Auth::user();

        $user = Auth::user();

        if (!Hash::check($request->current_password, $user->password)) {
            return back()->withErrors(['current_password' => 'La contraseña actual ingresada es incorrecta.']);
        }

        $user->password = Hash::make($request->new_password);
        $user->save();

        return back()->with('success', '¡Su contraseña ha sido actualizada con éxito!');
    }
    public function miReporte(Request $request)
    {
        $datos = $this->obtenerDatosReporte($request);
        return view('propietario.reporte', $datos);
    }

    public function descargarReportePdf(Request $request)
    {
        $datos = $this->obtenerDatosReporte($request);
        $datos['usuario'] = Auth::user();

        $pdf = Pdf::loadView('propietario.reporte_pdf', $datos);
        $pdf->setPaper('letter', 'landscape');
        return $pdf->download('Reporte_Estado_Cuenta_' . date('Y-m-d') . '.pdf');
    }

private function obtenerDatosReporte(Request $request)
    {
        $id_usuario = Auth::id();
        $misViviendas = Vivienda::where('id_propietario', $id_usuario)
            ->orderByRaw('CAST(nro_casa AS UNSIGNED) ASC')
            ->get();

        $viviendasIds = $misViviendas->pluck('id_vivienda');

        if ($request->filled('id_vivienda') && $viviendasIds->contains((int) $request->id_vivienda)) {
            $viviendasFiltradas = [(int) $request->id_vivienda];
        } else {
            $viviendasFiltradas = $viviendasIds->toArray();
        }

        $fechaInicio = $request->get('fecha_inicio');
        $fechaFin    = $request->get('fecha_fin');

        $periodoInicio = $fechaInicio
            ? (\Carbon\Carbon::parse($fechaInicio)->year * 100 + \Carbon\Carbon::parse($fechaInicio)->month)
            : null;
        $periodoFin = $fechaFin
            ? (\Carbon\Carbon::parse($fechaFin)->year * 100 + \Carbon\Carbon::parse($fechaFin)->month)
            : null;

        // 1. Agua
        $qAgua = CobroAgua::with(['vivienda', 'lectura'])
            ->whereIn('id_vivienda', $viviendasFiltradas)
            ->where('estado_pago', '!=', 'Anulado');
        if ($periodoInicio) $qAgua->whereRaw('(anio * 100 + mes) >= ?', [$periodoInicio]);
        if ($periodoFin)    $qAgua->whereRaw('(anio * 100 + mes) <= ?', [$periodoFin]);
        $aguas = $qAgua->get();

        // 2. Mantenimiento
        $qMante = CobroMantenimiento::with('vivienda')
            ->whereIn('id_vivienda', $viviendasFiltradas)
            ->where('estado_pago', '!=', 'Anulado');
        if ($periodoInicio) $qMante->whereRaw('(anio * 100 + mes) >= ?', [$periodoInicio]);
        if ($periodoFin)    $qMante->whereRaw('(anio * 100 + mes) <= ?', [$periodoFin]);
        $mantes = $qMante->get();

        // 3. Remesas / Expensas
        $qRemesas = CobroRemesa::with('vivienda')
            ->whereIn('id_vivienda', $viviendasFiltradas)
            ->where('estado_pago', '!=', 'Anulado');
        if ($periodoInicio) $qRemesas->whereRaw('(anio * 100 + mes) >= ?', [$periodoInicio]);
        if ($periodoFin)    $qRemesas->whereRaw('(anio * 100 + mes) <= ?', [$periodoFin]);
        $remesas = $qRemesas->get();

        // 4. Reservas aceptadas
        $qReservas = DB::table('reservas as r')
            ->leftJoin('viviendas as v', 'r.id_vivienda', '=', 'v.id_vivienda')
            ->whereIn('r.id_vivienda', $viviendasFiltradas)
            ->where('r.estado_reserva', 'Aceptado')
            ->where('r.estado_pago', '!=', 'Anulado')
            ->select('r.*', 'v.nro_casa');
        if ($fechaInicio) $qReservas->whereDate('r.fecha_reserva', '>=', $fechaInicio);
        if ($fechaFin)    $qReservas->whereDate('r.fecha_reserva', '<=', $fechaFin);
        $reservas = $qReservas->get();

        // Consolidar todo por (año - mes - vivienda)
        $filas = [];
        $inicializar = function ($idVivienda, $nroCasa, $m, $a) use (&$filas) {
            $key = sprintf('%04d-%02d-%d', $a, $m, $idVivienda);
            if (!isset($filas[$key])) {
                $filas[$key] = [
                    'id_vivienda'     => $idVivienda,
                    'nro_casa'        => $nroCasa,
                    'mes'             => (int) $m,
                    'anio'            => (int) $a,
                    'consumo_m3'      => 0,
                    'agua_monto'      => 0,
                    'agua_estado'     => null,
                    'mante_monto'     => 0,
                    'mante_estado'    => null,
                    'remesa_monto'    => 0,
                    'remesa_estado'   => null,
                    'reserva_monto'   => 0,
                    'reserva_estado'  => null,
                    'total_pagado'    => 0,
                    'total_pendiente' => 0,
                    'total_mes'       => 0,
                ];
            }
            return $key;
        };

        foreach ($aguas as $a) {
            $k = $inicializar($a->id_vivienda, $a->vivienda->nro_casa ?? 'S/N', $a->mes, $a->anio);
            $filas[$k]['consumo_m3'] += $a->lectura->consumo_m3 ?? 0;
            $filas[$k]['agua_monto'] += $a->total_pagar;
            $filas[$k]['agua_estado'] = $a->estado_pago;
            if ($a->estado_pago === 'Pagado') $filas[$k]['total_pagado'] += $a->total_pagar;
            else $filas[$k]['total_pendiente'] += $a->total_pagar;
        }

        foreach ($mantes as $m) {
            $k = $inicializar($m->id_vivienda, $m->vivienda->nro_casa ?? 'S/N', $m->mes, $m->anio);
            $filas[$k]['mante_monto'] += $m->monto_fijo;
            $filas[$k]['mante_estado'] = $m->estado_pago;
            if ($m->estado_pago === 'Pagado') $filas[$k]['total_pagado'] += $m->monto_fijo;
            else $filas[$k]['total_pendiente'] += $m->monto_fijo;
        }

        foreach ($remesas as $r) {
            $k = $inicializar($r->id_vivienda, $r->vivienda->nro_casa ?? 'S/N', $r->mes, $r->anio);
            $filas[$k]['remesa_monto'] += $r->monto_pactado;
            $filas[$k]['remesa_estado'] = $r->estado_pago;
            if ($r->estado_pago === 'Pagado') $filas[$k]['total_pagado'] += $r->monto_pactado;
            else $filas[$k]['total_pendiente'] += $r->monto_pactado;
        }

        foreach ($reservas as $res) {
            $fecha = \Carbon\Carbon::parse($res->fecha_reserva);
            $k = $inicializar($res->id_vivienda, $res->nro_casa ?? 'S/N', $fecha->month, $fecha->year);
            $filas[$k]['reserva_monto'] += $res->costo_pactado;
            $filas[$k]['reserva_estado'] = $res->estado_pago;
            if ($res->estado_pago === 'Pagado') $filas[$k]['total_pagado'] += $res->costo_pactado;
            else $filas[$k]['total_pendiente'] += $res->costo_pactado;
        }

        foreach ($filas as &$f) {
            $f['total_mes'] = $f['total_pagado'] + $f['total_pendiente'];
        }
        unset($f);

        krsort($filas);
        $reporte = collect(array_values($filas));

        if ($request->filled('estado')) {
            if ($request->estado === 'Pagado') {
                $reporte = $reporte->filter(fn($r) => $r['total_pendiente'] <= 0 && $r['total_pagado'] > 0)->values();
            } elseif ($request->estado === 'Pendiente') {
                $reporte = $reporte->filter(fn($r) => $r['total_pendiente'] > 0)->values();
            }
        }

        $totales = (object) [
            'consumo'   => $reporte->sum('consumo_m3'),
            'pagado'    => $reporte->sum('total_pagado'),
            'pendiente' => $reporte->sum('total_pendiente'),
            'general'   => $reporte->sum('total_mes'),
        ];

        return compact('misViviendas', 'reporte', 'totales', 'fechaInicio', 'fechaFin');
    }
}