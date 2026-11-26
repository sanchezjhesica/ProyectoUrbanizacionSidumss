<!DOCTYPE html>
<html lang="es" xmlns:x="urn:schemas-microsoft-com:office:excel">
<head>
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
    <style>
        body { font-family: Arial, sans-serif; font-size: 11pt; }
        .titulo { font-size: 15pt; font-weight: bold; color: #e74c3c; text-align: center; }
        .subtitulo { font-size: 11pt; font-weight: bold; text-align: center; color: #333; }
        th { background-color: #e74c3c; color: #ffffff; font-weight: bold; padding: 6px; border: 1px solid #cccccc; }
        td { padding: 5px; border: 1px solid #cccccc; }
        .mes-row { background-color: #eef4fb; font-weight: bold; color: #0e5cad; }
        .num { mso-number-format: "#,##0.00"; text-align: right; }
        .total-row { background-color: #fdecea; font-weight: bold; color: #dc3545; }
    </style>
</head>
<body>
    <table>
        <tr><td colspan="4" class="titulo">URBANIZACIÓN SIDUMSS NORTE A</td></tr>
        <tr><td colspan="4" class="subtitulo">REPORTE DE MOROSIDAD POR PERIODO</td></tr>
        <tr>
            <td colspan="4" style="text-align: center;">
                Rango:
                @if(!empty($fechaInicio) || !empty($fechaFin))
                    {{ !empty($fechaInicio) ? \Carbon\Carbon::parse($fechaInicio)->format('d/m/Y') : 'Inicio' }}
                    al
                    {{ !empty($fechaFin) ? \Carbon\Carbon::parse($fechaFin)->format('d/m/Y') : 'Hoy' }}
                @else
                    Todas las fechas
                @endif
                | Emitido: {{ date('d/m/Y H:i') }}
            </td>
        </tr>
        <tr class="total-row">
            <td colspan="3" style="text-align: right;">DEUDA TOTAL PENDIENTE (Bs.):</td>
            <td class="num">{{ number_format($totalDeudaGlobal, 2, '.', '') }}</td>
        </tr>
    </table>

    <br>

    <table>
        <thead>
            <tr>
                <th>CASA</th>
                <th>PROPIETARIO</th>
                <th>CONCEPTO</th>
                <th>MONTO PENDIENTE (Bs.)</th>
            </tr>
        </thead>
        <tbody>
            @forelse($morosidadPorMes as $anio => $meses)
                @foreach($meses as $numMes => $cobros)
                    <tr class="mes-row">
                        <td colspan="3">{{ strtoupper(\Carbon\Carbon::create()->month($numMes)->translatedFormat('F')) }} {{ $anio }}</td>
                        <td class="num">{{ number_format($cobros->sum('monto'), 2, '.', '') }}</td>
                    </tr>
                    @foreach($cobros as $c)
                        <tr>
                            <td>Casa #{{ $c->casa }}</td>
                            <td>{{ $c->propietario }}</td>
                            <td>{{ $c->concepto }}</td>
                            <td class="num">{{ number_format($c->monto, 2, '.', '') }}</td>
                        </tr>
                    @endforeach
                @endforeach
            @empty
                <tr><td colspan="4" style="text-align: center;">No se encontraron deudas pendientes.</td></tr>
            @endforelse
        </tbody>
    </table>
</body>
</html>