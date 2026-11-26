<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Reporte de Morosidad - SIDUMSS</title>
    <style>
        @page { margin: 22px 26px; }
        body {
            font-family: Helvetica, Arial, sans-serif;
            font-size: 10.5px;
            color: #333;
            margin: 0;
            padding: 0;
        }
        .header {
            text-align: center;
            border-bottom: 2px solid #e74c3c;
            padding-bottom: 10px;
            margin-bottom: 16px;
        }
        .header h1 {
            color: #e74c3c;
            margin: 0;
            font-size: 19px;
        }
        .header p {
            margin: 3px 0 0;
            color: #555;
        }

        .total-banner {
            background: #fff5f5;
            border: 1px solid #fab1a0;
            border-left: 5px solid #e74c3c;
            padding: 10px;
            text-align: center;
            margin-bottom: 16px;
        }
        .total-monto {
            font-size: 18px;
            color: #e74c3c;
            font-weight: bold;
        }

        .mes-header-table {
            width: 100%;
            border-collapse: collapse;
            background: #f4f7fb;
            border-left: 4px solid #0e5cad;
            border-bottom: 1px solid #cbd5e1;
            margin-top: 12px;
        }
        .mes-header-table td {
            padding: 6px 8px;
            font-weight: bold;
            color: #0e5cad;
            font-size: 10.5px;
        }

        table.datos {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 12px;
        }
        table.datos th {
            background-color: #f2f4f7;
            border: 1px solid #ddd;
            padding: 6px;
            text-align: left;
            font-size: 9px;
            text-transform: uppercase;
            color: #555;
        }
        table.datos td {
            border: 1px solid #e2e8f0;
            padding: 6px;
        }
        table.datos tbody tr:nth-child(even) {
            background-color: #fafafa;
        }

        .text-right { text-align: right !important; }
        .text-center { text-align: center !important; }
        .text-danger { color: #e74c3c; font-weight: bold; }

        .empty-box {
            border: 1px dashed #cbd5e1;
            padding: 20px;
            text-align: center;
            color: #64748b;
            margin-top: 15px;
        }

        .footer {
            margin-top: 20px;
            border-top: 1px dashed #cbd5e1;
            padding-top: 6px;
            text-align: center;
            font-size: 8.5px;
            color: #888;
        }
    </style>
</head>
<body>

    <div class="header">
        <h1>URBANIZACIÓN SIDUMSS NORTE A</h1>
        <p><b>REPORTE DE MOROSIDAD POR PERIODO</b></p>
        <p style="font-size: 9.5px;">
            <b>Rango consultado:</b>
            @if(!empty($fechaInicio) || !empty($fechaFin))
                {{ !empty($fechaInicio) ? \Carbon\Carbon::parse($fechaInicio)->format('d/m/Y') : 'Inicio' }}
                al
                {{ !empty($fechaFin) ? \Carbon\Carbon::parse($fechaFin)->format('d/m/Y') : 'Hoy' }}
            @else
                Todas las fechas
            @endif
            &nbsp;|&nbsp; <b>Fecha de emisión:</b> {{ date('d/m/Y H:i') }}
        </p>
    </div>

    <div class="total-banner">
        DEUDA TOTAL PENDIENTE (SEGÚN FILTRO):<br>
        <span class="total-monto">Bs. {{ number_format($totalDeudaGlobal, 2) }}</span>
    </div>

    @forelse($morosidadPorMes as $anio => $meses)
        @foreach($meses as $numMes => $cobros)
            <table class="mes-header-table">
                <tr>
                    <td>
                        {{ strtoupper(\Carbon\Carbon::create()->month($numMes)->translatedFormat('F')) }} {{ $anio }}
                    </td>
                    <td class="text-right" style="color: #e74c3c;">
                        Subtotal Mes: Bs. {{ number_format($cobros->sum('monto'), 2) }}
                    </td>
                </tr>
            </table>

            <table class="datos">
                <thead>
                    <tr>
                        <th style="width: 15%;">Casa</th>
                        <th style="width: 40%;">Propietario</th>
                        <th style="width: 25%;">Concepto</th>
                        <th style="width: 20%;" class="text-right">Monto</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($cobros as $c)
                        <tr>
                            <td><b>Casa #{{ $c->casa }}</b></td>
                            <td>{{ $c->propietario }}</td>
                            <td>{{ $c->concepto }}</td>
                            <td class="text-right text-danger">Bs. {{ number_format($c->monto, 2) }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endforeach
    @empty
        <div class="empty-box">
            No se encontraron deudas pendientes para el rango de fechas seleccionado.
        </div>
    @endforelse

    <div class="footer">
        Este reporte incluye únicamente los cobros con estado "Pendiente" dentro del rango consultado.
    </div>

</body>
</html>