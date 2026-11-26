<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Reporte Económico - SIDUMSS</title>
    <style>
        @page {
            margin: 22px 26px;
        }
        body {
            font-family: Helvetica, Arial, sans-serif;
            font-size: 10px;
            color: #1e293b;
            margin: 0;
            padding: 0;
        }

        .text-right { text-align: right !important; }
        .text-center { text-align: center !important; }
        .fw-bold { font-weight: bold; }

        /* BARRA SUPERIOR */
        .top-accent {
            height: 6px;
            background-color: #0e5cad;
            margin-bottom: 12px;
        }

        /* ENCABEZADO */
        .header-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 14px;
            border-bottom: 2px solid #cbd5e1;
        }
        .header-table td {
            padding-bottom: 10px;
            vertical-align: middle;
        }
        .brand-title {
            color: #0e5cad;
            font-size: 18px;
            font-weight: bold;
            margin: 0;
            letter-spacing: 0.5px;
        }
        .brand-sub {
            color: #475569;
            font-size: 10.5px;
            font-weight: bold;
            margin: 3px 0 0 0;
            text-transform: uppercase;
        }
        .meta-box {
            background-color: #f4f7fb;
            border: 1px solid #dce4ef;
            border-radius: 4px;
            padding: 7px 10px;
            text-align: right;
            font-size: 9px;
            color: #475569;
            line-height: 1.5;
        }

        /* TARJETAS KPI */
        .kpi-table {
            width: 100%;
            border-collapse: separate;
            border-spacing: 8px 0;
            margin: 0 -8px 14px -8px;
        }
        .kpi-card {
            width: 33.33%;
            background: #ffffff;
            border: 1px solid #dce4ef;
            border-top: 4px solid #0e5cad;
            padding: 9px 12px;
            vertical-align: top;
        }
        .kpi-card.green { border-top-color: #157347; background: #f6fbf8; }
        .kpi-card.red { border-top-color: #dc3545; background: #fdf7f7; }
        .kpi-card.blue { border-top-color: #0e5cad; background: #f4f8fd; }
        .kpi-label {
            font-size: 8px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            color: #64748b;
            font-weight: bold;
            margin-bottom: 4px;
        }
        .kpi-amount {
            font-size: 15px;
            font-weight: bold;
        }
        .c-green { color: #157347; }
        .c-red { color: #dc3545; }
        .c-blue { color: #0e5cad; }

        /* TITULOS DE SECCIÓN */
        .section-bar {
            background-color: #0e5cad;
            color: #ffffff;
            padding: 6px 10px;
            font-weight: bold;
            text-transform: uppercase;
            font-size: 9.5px;
            letter-spacing: 0.5px;
            margin: 14px 0 0 0;
        }
        .section-bar.danger { background-color: #c82333; }
        .section-bar.success { background-color: #157347; }

        /* TABLAS DE DATOS */
        table.datos {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 14px;
        }
        table.datos thead th {
            background-color: #f1f5f9;
            color: #334155;
            border: 1px solid #cbd5e1;
            padding: 7px 8px;
            font-size: 8.5px;
            text-transform: uppercase;
            letter-spacing: 0.4px;
            text-align: left;
        }
        table.datos tbody td {
            border: 1px solid #e2e8f0;
            padding: 6px 8px;
            vertical-align: middle;
        }
        table.datos tbody tr:nth-child(even) {
            background-color: #f8fafc;
        }
        table.datos tfoot td {
            background-color: #eef4fb;
            border: 1px solid #cbd5e1;
            padding: 8px;
            font-weight: bold;
            font-size: 10.5px;
        }

        /* BADGES POR RUBRO */
        .badge {
            display: inline-block;
            padding: 2px 7px;
            border-radius: 4px;
            font-size: 8.5px;
            font-weight: bold;
        }
        .b-agua { background: #e0f2fe; color: #0369a1; }
        .b-mante { background: #fef3c7; color: #b45309; }
        .b-expensas { background: #ede9fe; color: #6d28d9; }
        .b-reservas { background: #d1fae5; color: #047857; }
        .b-cat { background: #f1f5f9; color: #475569; border: 1px solid #cbd5e1; }

        /* PIE DE PÁGINA */
        .footer-table {
            width: 100%;
            margin-top: 24px;
            border-top: 1px dashed #cbd5e1;
            padding-top: 8px;
            font-size: 8.5px;
            color: #64748b;
        }
        .firma-line {
            width: 180px;
            border-top: 1px solid #94a3b8;
            margin: 22px auto 4px auto;
        }
    </style>
</head>
<body>
    @php
        $rubro = $rubro ?? 'todos';
        $titulos = [
            'todos'         => 'Reporte Económico General Consolidado',
            'agua'          => 'Reporte de Recaudación: Agua Potable',
            'mantenimiento' => 'Reporte de Recaudación: Mantenimiento',
            'remesas'       => 'Reporte de Recaudación: Expensas / Remesas',
            'reservas'      => 'Reporte de Recaudación: Reservas de Áreas',
            'egresos'       => 'Reporte de Gastos Realizados (Egresos)',
        ];
    @endphp

    <div class="top-accent"></div>

    <!-- ENCABEZADO -->
    <table class="header-table">
        <tr>
            <td style="width: 62%;">
                <p class="brand-title">URBANIZACIÓN SIDUMSS NORTE A</p>
                <p class="brand-sub">{{ $titulos[$rubro] ?? $titulos['todos'] }}</p>
            </td>
            <td style="width: 38%;">
                <div class="meta-box">
                    <b>Periodo:</b>
                    @if($fechaInicio || $fechaFin)
                        {{ $fechaInicio ? \Carbon\Carbon::parse($fechaInicio)->format('d/m/Y') : 'Inicio' }}
                        al
                        {{ $fechaFin ? \Carbon\Carbon::parse($fechaFin)->format('d/m/Y') : 'Hoy' }}
                    @else
                        Histórico Completo
                    @endif
                    <br>
                    <b>Fecha de Emisión:</b> {{ date('d/m/Y H:i') }}
                </div>
            </td>
        </tr>
    </table>

    @if($rubro === 'todos')
        <!-- TARJETAS KPI PRINCIPALES -->
        <table class="kpi-table">
            <tr>
                <td class="kpi-card green">
                    <div class="kpi-label">Total Recaudado (Consolidado)</div>
                    <div class="kpi-amount c-green">Bs. {{ number_format($totalIngresos, 2) }}</div>
                </td>
                <td class="kpi-card red">
                    <div class="kpi-label">Gastos Realizados (Egresos)</div>
                    <div class="kpi-amount c-red">Bs. {{ number_format($totalEgresos, 2) }}</div>
                </td>
                <td class="kpi-card blue">
                    <div class="kpi-label">Saldo Disponible en Caja</div>
                    <div class="kpi-amount {{ $saldoCaja < 0 ? 'c-red' : 'c-blue' }}">Bs. {{ number_format($saldoCaja, 2) }}</div>
                </td>
            </tr>
        </table>

        <!-- 1. DESGLOSE POR SERVICIO -->
        <div class="section-bar">1. Resumen de Recaudación por Servicio</div>
        <table class="datos">
            <thead>
                <tr>
                    <th style="width: 55%;">Servicio / Rubro</th>
                    <th class="text-center" style="width: 20%;">Registros</th>
                    <th class="text-right" style="width: 25%;">Total Recaudado</th>
                </tr>
            </thead>
            <tbody>
                <tr>
                    <td class="fw-bold">Agua Potable</td>
                    <td class="text-center">{{ $detallesAgua->count() }}</td>
                    <td class="text-right fw-bold">Bs. {{ number_format($ingAgua, 2) }}</td>
                </tr>
                <tr>
                    <td class="fw-bold">Mantenimiento</td>
                    <td class="text-center">{{ $detallesMante->count() }}</td>
                    <td class="text-right fw-bold">Bs. {{ number_format($ingMante, 2) }}</td>
                </tr>
                <tr>
                    <td class="fw-bold">Expensas / Remesas</td>
                    <td class="text-center">{{ $detallesRemesas->count() }}</td>
                    <td class="text-right fw-bold">Bs. {{ number_format($ingRemesas, 2) }}</td>
                </tr>
                <tr>
                    <td class="fw-bold">Reservas de Áreas Recreativas</td>
                    <td class="text-center">{{ $detallesReservas->count() }}</td>
                    <td class="text-right fw-bold">Bs. {{ number_format($ingReservas, 2) }}</td>
                </tr>
            </tbody>
            <tfoot>
                <tr>
                    <td colspan="2" class="text-right c-green">TOTAL INGRESOS CONSOLIDADO:</td>
                    <td class="text-right c-green">Bs. {{ number_format($totalIngresos, 2) }}</td>
                </tr>
            </tfoot>
        </table>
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

        <div class="section-bar success">
            {{ $rubro === 'todos' ? '2. Detalle de Ingresos Recaudados' : 'Detalle de Ingresos Recaudados (' . $listaSeleccionada->count() . ' registros)' }}
        </div>
        <table class="datos">
            <thead>
                <tr>
                    <th style="width: 14%;">Fecha</th>
                    <th class="text-center" style="width: 12%;">Casa</th>
                    <th style="width: 18%;">Rubro</th>
                    <th style="width: 36%;">Concepto</th>
                    <th class="text-right" style="width: 20%;">Monto</th>
                </tr>
            </thead>
            <tbody>
                @forelse($listaSeleccionada as $ing)
                    @php
                        $badgeClass = match($ing->rubro) {
                            'Agua'          => 'b-agua',
                            'Mantenimiento' => 'b-mante',
                            'Expensas'      => 'b-expensas',
                            'Reservas'      => 'b-reservas',
                            default         => 'b-cat',
                        };
                    @endphp
                    <tr>
                        <td>{{ $ing->fecha ? \Carbon\Carbon::parse($ing->fecha)->format('d/m/Y') : 'S/F' }}</td>
                        <td class="text-center fw-bold">#{{ $ing->casa }}</td>
                        <td><span class="badge {{ $badgeClass }}">{{ $ing->rubro }}</span></td>
                        <td>{{ $ing->concepto }}</td>
                        <td class="text-right c-green fw-bold">Bs. {{ number_format($ing->monto, 2) }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" class="text-center" style="padding: 14px; color: #64748b;">
                            No hay ingresos registrados en este periodo.
                        </td>
                    </tr>
                @endforelse
            </tbody>
            <tfoot>
                <tr style="background-color: #edf7f1;">
                    <td colspan="4" class="text-right c-green">TOTAL RECAUDADO:</td>
                    <td class="text-right c-green">Bs. {{ number_format($totalSeleccionado, 2) }}</td>
                </tr>
            </tfoot>
        </table>
    @endif

    @if(in_array($rubro, ['todos', 'egresos']))
        <div class="section-bar danger">
            {{ $rubro === 'todos' ? '3. Detalle de Gastos Realizados (Egresos)' : 'Detalle de Gastos Realizados (Egresos)' }}
        </div>
        <table class="datos">
            <thead>
                <tr>
                    <th style="width: 15%;">Fecha</th>
                    <th style="width: 22%;">Categoría</th>
                    <th style="width: 43%;">Descripción del Gasto</th>
                    <th class="text-right" style="width: 20%;">Monto</th>
                </tr>
            </thead>
            <tbody>
                @forelse($listaEgresos as $eg)
                    <tr>
                        <td>{{ \Carbon\Carbon::parse($eg->fecha_egreso)->format('d/m/Y') }}</td>
                        <td><span class="badge b-cat">{{ $eg->categoria }}</span></td>
                        <td class="fw-bold">{{ $eg->descripcion }}</td>
                        <td class="text-right c-red fw-bold">Bs. {{ number_format($eg->monto, 2) }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="4" class="text-center" style="padding: 14px; color: #64748b;">
                            No se registraron egresos en este periodo.
                        </td>
                    </tr>
                @endforelse
            </tbody>
            <tfoot>
                <tr style="background-color: #fdf2f2;">
                    <td colspan="3" class="text-right c-red">TOTAL EGRESOS:</td>
                    <td class="text-right c-red">Bs. {{ number_format($totalEgresos, 2) }}</td>
                </tr>
            </tfoot>
        </table>
    @endif

    <!-- PIE DE PÁGINA Y FIRMA -->
    <table class="footer-table">
        <tr>
            <td style="width: 60%; vertical-align: bottom;">
                <b>Urbanización SIDUMSS Norte A</b> &bull; Sistema de Administración y Control Económico<br>
                Documento generado automáticamente el {{ date('d/m/Y H:i') }}.
            </td>
            <td style="width: 40%; text-align: center;">
                <div class="firma-line"></div>
                <span>Administración / Tesorería</span>
            </td>
        </tr>
    </table>
</body>
</html>