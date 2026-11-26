<!DOCTYPE html>
<html lang="es" xmlns:x="urn:schemas-microsoft-com:office:excel">
<head>
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
    <style>
        body { font-family: Arial, sans-serif; font-size: 11pt; }
        .titulo { font-size: 15pt; font-weight: bold; color: #0e5cad; text-align: center; }
        .subtitulo { font-size: 11pt; font-weight: bold; text-align: center; color: #333; }
        th { background-color: #0e5cad; color: #ffffff; font-weight: bold; padding: 6px; border: 1px solid #cccccc; }
        td { padding: 5px; border: 1px solid #cccccc; }
        .num { mso-number-format: "#,##0.00"; text-align: right; }
        .totales { background-color: #eaf4ec; font-weight: bold; color: #157347; }
        .egresos-tot { background-color: #fdecea; font-weight: bold; color: #dc3545; }
        .saldo-tot { background-color: #e8f1fb; font-weight: bold; color: #0e5cad; }
    </style>
</head>
<body>
    @php
        $rubro = $rubro ?? 'todos';
        $titulos = [
            'todos'         => 'REPORTE ECONÓMICO GENERAL CONSOLIDADO',
            'agua'          => 'REPORTE DE RECAUDACIÓN: AGUA POTABLE',
            'mantenimiento' => 'REPORTE DE RECAUDACIÓN: MANTENIMIENTO',
            'remesas'       => 'REPORTE DE RECAUDACIÓN: EXPENSAS / REMESAS',
            'reservas'      => 'REPORTE DE RECAUDACIÓN: RESERVAS DE ÁREAS',
            'egresos'       => 'REPORTE DE GASTOS REALIZADOS (EGRESOS)',
        ];
    @endphp

    <table>
        <tr>
            <td colspan="5" class="titulo">URBANIZACIÓN SIDUMSS NORTE A</td>
        </tr>
        <tr>
            <td colspan="5" class="subtitulo">{{ $titulos[$rubro] ?? $titulos['todos'] }}</td>
        </tr>
        <tr>
            <td colspan="5" style="text-align: center;">
                Periodo:
                @if($fechaInicio || $fechaFin)
                    {{ $fechaInicio ? \Carbon\Carbon::parse($fechaInicio)->format('d/m/Y') : 'Inicio' }}
                    al
                    {{ $fechaFin ? \Carbon\Carbon::parse($fechaFin)->format('d/m/Y') : 'Hoy' }}
                @else
                    Histórico Completo
                @endif
                | Emitido: {{ date('d/m/Y H:i') }}
            </td>
        </tr>
    </table>

    <br>

    @if($rubro === 'todos')
    <table>
        <thead>
            <tr>
                <th colspan="3">RESUMEN ECONÓMICO CONSOLIDADO</th>
                <th>REGISTROS</th>
                <th>MONTO (Bs.)</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td colspan="3">Ingresos por Agua Potable</td>
                <td style="text-align: center;">{{ $detallesAgua->count() }}</td>
                <td class="num">{{ number_format($ingAgua, 2, '.', '') }}</td>
            </tr>
            <tr>
                <td colspan="3">Ingresos por Mantenimiento</td>
                <td style="text-align: center;">{{ $detallesMante->count() }}</td>
                <td class="num">{{ number_format($ingMante, 2, '.', '') }}</td>
            </tr>
            <tr>
                <td colspan="3">Ingresos por Expensas / Remesas</td>
                <td style="text-align: center;">{{ $detallesRemesas->count() }}</td>
                <td class="num">{{ number_format($ingRemesas, 2, '.', '') }}</td>
            </tr>
            <tr>
                <td colspan="3">Ingresos por Reservas de Áreas</td>
                <td style="text-align: center;">{{ $detallesReservas->count() }}</td>
                <td class="num">{{ number_format($ingReservas, 2, '.', '') }}</td>
            </tr>
            <tr class="totales">
                <td colspan="4">TOTAL RECAUDADO CONSOLIDADO</td>
                <td class="num">{{ number_format($totalIngresos, 2, '.', '') }}</td>
            </tr>
            <tr class="egresos-tot">
                <td colspan="4">TOTAL GASTOS REALIZADOS (EGRESOS)</td>
                <td class="num">{{ number_format($totalEgresos, 2, '.', '') }}</td>
            </tr>
            <tr class="saldo-tot">
                <td colspan="4">SALDO DISPONIBLE EN CAJA</td>
                <td class="num">{{ number_format($saldoCaja, 2, '.', '') }}</td>
            </tr>
        </tbody>
    </table>
    <br>
    @endif

    @if(in_array($rubro, ['todos', 'agua', 'mantenimiento', 'remesas', 'reservas']))
        @php
            $listaSeleccionada = match($rubro) {
                'agua'          => $detallesAgua,
                'mantenimiento' => $detallesMante,
                'remesas'       => $detallesRemesas,
                'reservas'      => $detallesReservas,
                default         => $listaIngresos,
            };
            $totalSeleccionado = match($rubro) {
                'agua'          => $ingAgua,
                'mantenimiento' => $ingMante,
                'remesas'       => $ingRemesas,
                'reservas'      => $ingReservas,
                default         => $totalIngresos,
            };
        @endphp

        <table>
            <thead>
                <tr>
                    <th colspan="5" style="background-color: #157347;">DETALLE DE INGRESOS RECAUDADOS</th>
                </tr>
                <tr>
                    <th>FECHA</th>
                    <th>CASA</th>
                    <th>RUBRO</th>
                    <th>CONCEPTO</th>
                    <th>MONTO (Bs.)</th>
                </tr>
            </thead>
            <tbody>
                @forelse($listaSeleccionada as $ing)
                    <tr>
                        <td>{{ $ing->fecha ? \Carbon\Carbon::parse($ing->fecha)->format('d/m/Y') : 'S/F' }}</td>
                        <td>Casa #{{ $ing->casa }}</td>
                        <td>{{ $ing->rubro }}</td>
                        <td>{{ $ing->concepto }}</td>
                        <td class="num">{{ number_format($ing->monto, 2, '.', '') }}</td>
                    </tr>
                @empty
                    <tr><td colspan="5" style="text-align: center;">Sin ingresos en este periodo.</td></tr>
                @endforelse
                <tr class="totales">
                    <td colspan="4" style="text-align: right;">TOTAL INGRESOS:</td>
                    <td class="num">{{ number_format($totalSeleccionado, 2, '.', '') }}</td>
                </tr>
            </tbody>
        </table>
        <br>
    @endif

    @if(in_array($rubro, ['todos', 'egresos']))
        <table>
            <thead>
                <tr>
                    <th colspan="4" style="background-color: #dc3545;">DETALLE DE GASTOS REALIZADOS (EGRESOS)</th>
                </tr>
                <tr>
                    <th>FECHA</th>
                    <th>CATEGORÍA</th>
                    <th>DESCRIPCIÓN</th>
                    <th>MONTO (Bs.)</th>
                </tr>
            </thead>
            <tbody>
                @forelse($listaEgresos as $eg)
                    <tr>
                        <td>{{ \Carbon\Carbon::parse($eg->fecha_egreso)->format('d/m/Y') }}</td>
                        <td>{{ $eg->categoria }}</td>
                        <td>{{ $eg->descripcion }}</td>
                        <td class="num">{{ number_format($eg->monto, 2, '.', '') }}</td>
                    </tr>
                @empty
                    <tr><td colspan="4" style="text-align: center;">Sin egresos en este periodo.</td></tr>
                @endforelse
                <tr class="egresos-tot">
                    <td colspan="3" style="text-align: right;">TOTAL EGRESOS:</td>
                    <td class="num">{{ number_format($totalEgresos, 2, '.', '') }}</td>
                </tr>
            </tbody>
        </table>
    @endif
</body>
</html>