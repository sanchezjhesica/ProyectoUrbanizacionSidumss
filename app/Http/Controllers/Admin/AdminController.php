<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\Vivienda;
use App\Models\Egreso;
use App\Models\CobroAgua;
use App\Models\CobroMantenimiento;
use App\Models\CobroRemesa;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AdminController extends Controller
{
    public function dashboard()
    {
        $mesActual  = now()->month;
        $anioActual = now()->year;

        // 1. Estadísticas básicas (globales)
        $totalUsuarios  = User::count();
        $totalViviendas = Vivienda::count();

        // 2. INGRESOS SOLO DEL MES ACTUAL (se reinician cada 1° de mes)
        $ingresosAgua = CobroAgua::where('estado_pago', 'Pagado')
            ->whereMonth('fecha_pago', $mesActual)
            ->whereYear('fecha_pago', $anioActual)
            ->sum('total_pagar');

        $ingresosMante = CobroMantenimiento::where('estado_pago', 'Pagado')
            ->whereMonth('fecha_pago', $mesActual)
            ->whereYear('fecha_pago', $anioActual)
            ->sum('monto_fijo');

        $ingresosRemesas = CobroRemesa::where('estado_pago', 'Pagado')
            ->whereMonth('fecha_pago', $mesActual)
            ->whereYear('fecha_pago', $anioActual)
            ->sum('monto_pactado');

        $ingresosReservas = DB::table('reservas')
            ->where('estado_pago', 'Pagado')
            ->whereMonth('fecha_reserva', $mesActual)
            ->whereYear('fecha_reserva', $anioActual)
            ->sum('costo_pactado') ?? 0;

        $ingresos = $ingresosAgua + $ingresosMante + $ingresosRemesas + $ingresosReservas;

        // 3. EGRESOS SOLO DEL MES ACTUAL (se reinician cada 1° de mes)
        $egresos = Egreso::whereMonth('fecha_egreso', $mesActual)
            ->whereYear('fecha_egreso', $anioActual)
            ->sum('monto');

        $balanceMes = $ingresos - $egresos;

        // 4. SALDO REAL EN CAJA (Arrastra lo que sobró de meses anteriores)
        $totalHistoricoIngresos = CobroAgua::where('estado_pago', 'Pagado')->sum('total_pagar')
            + CobroMantenimiento::where('estado_pago', 'Pagado')->sum('monto_fijo')
            + CobroRemesa::where('estado_pago', 'Pagado')->sum('monto_pactado')
            + (DB::table('reservas')->where('estado_pago', 'Pagado')->sum('costo_pactado') ?? 0);

        $totalHistoricoEgresos = Egreso::sum('monto');

        $saldo         = $totalHistoricoIngresos - $totalHistoricoEgresos;
        $saldoAnterior = $saldo - $balanceMes;

        // 5. Deudas Pendientes
        $deudasPendientes = CobroAgua::with('vivienda')
            ->where('estado_pago', 'Pendiente')
            ->orderBy('id_cobro_agua', 'desc')
            ->take(5)->get();

        // 6. Egresos Recientes del MES ACTUAL
        $ultimosEgresos = Egreso::whereMonth('fecha_egreso', $mesActual)
            ->whereYear('fecha_egreso', $anioActual)
            ->orderBy('fecha_egreso', 'desc')
            ->take(5)->get();

        return view('admin.dashboard', compact(
            'totalUsuarios', 'totalViviendas', 'ingresos', 'ingresosReservas',
            'egresos', 'saldo', 'saldoAnterior', 'balanceMes', 'deudasPendientes', 'ultimosEgresos'
        ));
    }

    /**
     * Registrar pago de un Aviso de Agua
     */
    public function registrarPagoAgua($id)
    {
        $cobro = CobroAgua::with('vivienda')->findOrFail($id);

        $cobro->update([
            'estado_pago' => 'Pagado',
            'fecha_pago'  => now()
        ]);

        if ($cobro->id_vivienda) {
            DB::table('reservas')
                ->where('id_vivienda', $cobro->id_vivienda)
                ->whereMonth('fecha_reserva', $cobro->mes)
                ->whereYear('fecha_reserva', $cobro->anio)
                ->where('estado_reserva', 'Aceptado')
                ->update([
                    'estado_pago' => 'Pagado'
                ]);
        }

        return back()->with('success', '¡Cobro de agua y áreas recreativas registrado como PAGADO!');
    }

    /**
     * Registrar pago de Mantenimiento
     */
    public function registrarPagoMantenimiento($id)
    {
        $cobro = CobroMantenimiento::findOrFail($id);
        $cobro->estado_pago = 'Pagado';
        $cobro->fecha_pago = now();
        $cobro->save();

        return redirect()->back()->with('success', 'Pago de Mantenimiento registrado.');
    }

    /**
     * Registrar el pago de la planilla de remesas completa
     */
    public function registrarPagoRemesas(Request $request)
    {
        $request->validate([
            'id_vivienda' => 'required',
            'mes'         => 'required',
            'anio'        => 'required'
        ]);

        CobroRemesa::where('id_vivienda', $request->id_vivienda)
            ->where('mes', $request->mes)
            ->where('anio', $request->anio)
            ->update([
                'estado_pago' => 'Pagado',
                'fecha_pago'  => now()
            ]);

        return redirect()->back()->with('success', 'Planilla de remesas cobrada correctamente.');
    }

   public function imagenesRecibidas()
    {
        $config = DB::table('configuracion_tarifas')->where('estado', true)->first();

        $comprobantes = DB::table('comprobantes_pago as cp')
            ->join('usuarios as u', 'cp.id_usuario', '=', 'u.id_usuario')
            ->leftJoin('cobros_agua as ca', function ($join) {
                $join->on('cp.id_referencia_pago', '=', 'ca.id_cobro_agua')
                     ->where('cp.tipo_pago', '=', 'agua');
            })
            ->leftJoin('cobros_mantenimiento as cm', function ($join) {
                $join->on('cp.id_referencia_pago', '=', 'cm.id_cobro_mantenimiento')
                     ->where('cp.tipo_pago', '=', 'mantenimiento');
            })
            ->leftJoin('cobros_remesas as cr', function ($join) {
                $join->on('cp.id_referencia_pago', '=', 'cr.id_cobro_remesa')
                     ->where('cp.tipo_pago', '=', 'remesas');
            })
            ->leftJoin('viviendas as va', 'ca.id_vivienda', '=', 'va.id_vivienda')
            ->leftJoin('viviendas as vm', 'cm.id_vivienda', '=', 'vm.id_vivienda')
            ->leftJoin('viviendas as vr', 'cr.id_vivienda', '=', 'vr.id_vivienda')
            ->select(
                'cp.*',
                'u.nombre',
                'u.apellido_paterno',
                'u.ci',
                DB::raw("COALESCE(
                    va.nro_casa,
                    vm.nro_casa,
                    vr.nro_casa,
                    (SELECT v_fb.nro_casa FROM viviendas v_fb WHERE v_fb.id_propietario = cp.id_usuario ORDER BY v_fb.id_vivienda ASC LIMIT 1)
                ) as nro_casa")
            )
            ->orderBy('cp.fecha_subida', 'desc')
            ->get();

        return view('admin.imagenes.QR', compact('config', 'comprobantes'));
    }
    /**
     * QR y el administrador valida el comprobante
     */
    public function validarComprobante($id)
    {
        $comprobante = DB::table('comprobantes_pago')->where('id_comprobante', $id)->first();

        if (!$comprobante) {
            return back()->with('error', 'Comprobante no encontrado.');
        }

        DB::table('comprobantes_pago')
            ->where('id_comprobante', $id)
            ->update(['estado' => 'Validado']);

        if ($comprobante->tipo_pago == 'agua') {
            $cobro = CobroAgua::with('vivienda')->find($comprobante->id_referencia_pago);

            if ($cobro) {
                $cobro->update(['estado_pago' => 'Pagado', 'fecha_pago' => now()]);

                if ($cobro->id_vivienda) {
                    DB::table('reservas')
                        ->where('id_vivienda', $cobro->id_vivienda)
                        ->whereMonth('fecha_reserva', $cobro->mes)
                        ->whereYear('fecha_reserva', $cobro->anio)
                        ->where('estado_reserva', 'Aceptado')
                        ->update(['estado_pago' => 'Pagado']);
                }
            }
        } elseif ($comprobante->tipo_pago == 'mantenimiento') {
            DB::table('cobros_mantenimiento')
                ->where('id_cobro_mantenimiento', $comprobante->id_referencia_pago)
                ->update(['estado_pago' => 'Pagado', 'fecha_pago' => now()]);
        } elseif ($comprobante->tipo_pago == 'remesas') {
            DB::table('cobros_remesas')
                ->where('id_cobro_remesa', $comprobante->id_referencia_pago)
                ->update(['estado_pago' => 'Pagado', 'fecha_pago' => now()]);
        }

        return back()->with('success', '¡Comprobante validado! El cobro y sus reservas asociadas pasaron a PAGADO.');
    }

    public function rechazarComprobante($id)
    {
        DB::table('comprobantes_pago')->where('id_comprobante', $id)->update(['estado' => 'Rechazado']);

        return back()->with('success', 'El comprobante ha sido rechazado.');
    }
}