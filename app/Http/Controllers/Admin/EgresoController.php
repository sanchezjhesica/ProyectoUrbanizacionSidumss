<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Egreso;
use App\Models\CobroAgua;
use App\Models\CobroMantenimiento;
use App\Models\CobroRemesa;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class EgresoController extends Controller
{
    public function index()
    {
        $egresos = Egreso::with('administrador')->orderBy('fecha_egreso', 'desc')->get();
        return view('admin.egresos.index', compact('egresos'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'descripcion'  => 'required|string|max:255',
            'monto'        => 'required|numeric|min:0.01',
            'categoria'    => 'required|string',
            'fecha_egreso' => 'required|date',
        ], [
            'monto.min' => 'El monto del gasto debe ser mayor a Bs. 0.00.',
        ]);

        // Calcular el saldo disponible real en el servidor
        $ingresosAgua    = CobroAgua::where('estado_pago', 'Pagado')->sum('total_pagar');
        $ingresosMante   = CobroMantenimiento::where('estado_pago', 'Pagado')->sum('monto_fijo');
        $ingresosRemesas = CobroRemesa::where('estado_pago', 'Pagado')->sum('monto_pactado');
        $ingresosReservas = DB::table('reservas')
            ->where('estado_pago', 'Pagado')
            ->sum('costo_pactado') ?? 0;

        $ingresos = $ingresosAgua + $ingresosMante + $ingresosRemesas + $ingresosReservas;
        $egresos  = Egreso::sum('monto');
        $saldoDisponible = round($ingresos - $egresos, 2);

        $montoIngresado = round((float) $request->monto, 2);

        if ($montoIngresado > $saldoDisponible) {
            return back()
                ->withInput()
                ->withErrors([
                    'monto' => 'El monto (Bs. ' . number_format($montoIngresado, 2) . ') excede el saldo disponible (Bs. ' . number_format($saldoDisponible, 2) . ').'
                ])
                ->with('error', 'No se pudo registrar el gasto: fondos insuficientes (Saldo disponible: Bs. ' . number_format($saldoDisponible, 2) . ').');
        }

        Egreso::create([
            'descripcion'  => $request->descripcion,
            'monto'        => $montoIngresado,
            'categoria'    => $request->categoria,
            'fecha_egreso' => $request->fecha_egreso,
            'id_admin'     => auth()->id(),
        ]);

        return redirect()->route('admin.dashboard')->with('success', 'Gasto registrado correctamente.');
    }

    public function destroy($id)
    {
        $egreso = Egreso::findOrFail($id);
        $egreso->delete();

        return back()->with('success', 'Registro de gasto eliminado.');
    }
}