<!DOCTYPE html>
<html lang="es" xmlns:x="urn:schemas-microsoft-com:office:excel">
<head>
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
    <style>
        body { font-family: Arial, sans-serif; font-size: 11pt; }
        .titulo { font-size: 15pt; font-weight: bold; color: #0e5cad; text-align: center; }
        th { background-color: #0e5cad; color: #ffffff; font-weight: bold; padding: 6px; border: 1px solid #cccccc; }
        td { padding: 5px; border: 1px solid #cccccc; }
        .num { mso-number-format: "#,##0.00"; text-align: right; }
    </style>
</head>
<body>
    <table>
        <tr><td colspan="5" class="titulo">URBANIZACIÓN SIDUMSS NORTE A - REPORTE CASA #{{ $vivienda->nro_casa }}</td></tr>
        <tr>
            <td colspan="3"><b>Propietario:</b> {{ $vivienda->propietario->nombre ?? 'Sin Asignar' }} {{ $vivienda->propietario->apellido_paterno ?? '' }}</td>
            <td colspan="2"><b>Medidor:</b> {{ $vivienda->nro_medidor }} | <b>Gestión:</b> {{ !empty($anio) ? $anio : 'Todas' }}</td>
        </tr>
    </table>
    <br>

    <!-- AGUA -->
    <table>
        <thead>
            <tr><th colspan="3">1. CONSUMOS DE AGUA</th></tr>
            <tr><th>PERIODO</th><th>MONTO (Bs.)</th><th>ESTADO</th></tr>
        </thead>
        <tbody>
            @forelse($pagosAgua as $a)
                <tr>
                    <td>{{ $a->mes }}/{{ $a->anio }}</td>
                    <td class="num">{{ number_format($a->total_pagar, 2, '.', '') }}</td>
                    <td>{{ $a->estado_pago }}</td>
                </tr>
            @empty
                <tr><td colspan="3">Sin registros de agua.</td></tr>
            @endforelse
        </tbody>
    </table>
    <br>

    <!-- MANTENIMIENTO -->
    <table>
        <thead>
            <tr><th colspan="3" style="background-color: #d97706;">2. MANTENIMIENTO FIJO</th></tr>
            <tr><th>PERIODO</th><th>MONTO (Bs.)</th><th>ESTADO</th></tr>
        </thead>
        <tbody>
            @forelse($pagosMante as $m)
                <tr>
                    <td>{{ $m->mes }}/{{ $m->anio }}</td>
                    <td class="num">{{ number_format($m->monto_fijo, 2, '.', '') }}</td>
                    <td>{{ $m->estado_pago }}</td>
                </tr>
            @empty
                <tr><td colspan="3">Sin registros de mantenimiento.</td></tr>
            @endforelse
        </tbody>
    </table>
    <br>

    <!-- EXPENSAS -->
    <table>
        <thead>
            <tr><th colspan="4" style="background-color: #5f4d93;">3. EXPENSAS Y REMESAS</th></tr>
            <tr><th>CONCEPTO</th><th>PERIODO</th><th>MONTO (Bs.)</th><th>ESTADO</th></tr>
        </thead>
        <tbody>
            @forelse($pagosRemesas as $r)
                <tr>
                    <td>{{ $r->configuracion->nombre_remesa ?? 'Planilla de Expensas' }}</td>
                    <td>{{ $r->mes }}/{{ $r->anio }}</td>
                    <td class="num">{{ number_format($r->total_remesa ?? $r->monto_pactado, 2, '.', '') }}</td>
                    <td>{{ $r->estado_pago }}</td>
                </tr>
            @empty
                <tr><td colspan="4">Sin registros de expensas.</td></tr>
            @endforelse
        </tbody>
    </table>
    <br>

    <!-- LECTURAS M3 -->
    <table>
        <thead>
            <tr><th colspan="2" style="background-color: #0284c7;">4. CONSUMO MENSUAL (m³)</th></tr>
            <tr><th>PERIODO</th><th>CONSUMO (m³)</th></tr>
        </thead>
        <tbody>
            @forelse($historialLecturas as $l)
                <tr>
                    <td>Mes {{ $l->periodo_mes }} / {{ $l->periodo_anio }}</td>
                    <td class="num">{{ number_format($l->consumo_m3, 2, '.', '') }}</td>
                </tr>
            @empty
                <tr><td colspan="2">Sin lecturas.</td></tr>
            @endforelse
        </tbody>
    </table>
    <br>

    <!-- RESERVAS -->
    <table>
        <thead>
            <tr><th colspan="5" style="background-color: #157347;">5. RESERVAS DE ÁREAS RECREATIVAS</th></tr>
            <tr><th>FECHA EVENTO</th><th>ESPACIO</th><th>COSTO (Bs.)</th><th>SOLICITUD</th><th>ESTADO PAGO</th></tr>
        </thead>
        <tbody>
            @forelse($pagosReservas ?? [] as $res)
                <tr>
                    <td>{{ \Carbon\Carbon::parse($res->fecha_reserva)->format('d/m/Y') }}</td>
                    <td>{{ $res->nombre_area }}</td>
                    <td class="num">{{ number_format($res->costo_pactado, 2, '.', '') }}</td>
                    <td>{{ $res->estado_reserva }}</td>
                    <td>{{ $res->estado_pago }}</td>
                </tr>
            @empty
                <tr><td colspan="5">Sin reservas registradas.</td></tr>
            @endforelse
        </tbody>
    </table>
</body>
</html>