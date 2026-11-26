<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Reporte de Estado de Cuenta</title>
    <style>
        @page {
            margin: 22px 26px;
        }
        body {
            font-family: Helvetica, Arial, sans-serif;
            font-size: 10.5px;
            color: #2b2d42;
            margin: 0;
            padding: 0;
        }

        /* UTILIDADES */
        .text-right { text-align: right !important; }
        .text-center { text-align: center !important; }
        .text-left { text-align: left !important; }
        .fw-bold { font-weight: bold; }

        /* ENCABEZADO */
        .header-table {
            width: 100%;
            border-collapse: collapse;
            border-bottom: 3px solid #0e5cad;
            padding-bottom: 10px;
            margin-bottom: 14px;
        }
        .brand-title {
            color: #0e5cad;
            font-size: 18px;
            font-weight: bold;
            margin: 0;
            letter-spacing: 0.5px;
        }
        .brand-subtitle {
            color: #555;
            font-size: 11px;
            font-weight: bold;
            margin: 3px 0 0 0;
            text-transform: uppercase;
        }
        .doc-meta {
            text-align: right;
            font-size: 9.5px;
            color: #555;
            line-height: 1.5;
        }

        /* FICHA DEL PROPIETARIO */
        .owner-box {
            width: 100%;
            border-collapse: collapse;
            background-color: #f4f7fb;
            border-left: 4px solid #0e5cad;
            margin-bottom: 14px;
        }
        .owner-box td {
            padding: 8px 12px;
            font-size: 10px;
            line-height: 1.45;
        }
        .owner-label {
            color: #6c757d;
            font-weight: bold;
            text-transform: uppercase;
            font-size: 8.5px;
        }

        /* TARJETAS KPI */
        .kpi-table {
            width: 100%;
            border-collapse: separate;
            border-spacing: 8px 0;
            margin: 0 -8px 14px -8px;
        }
        .kpi-card {
            width: 25%;
            background: #ffffff;
            border: 1px solid #dce4ef;
            border-top: 3px solid #0e5cad;
            padding: 8px 10px;
            vertical-align: top;
        }
        .kpi-card.cyan { border-top-color: #0284c7; }
        .kpi-card.green { border-top-color: #157347; }
        .kpi-card.red { border-top-color: #dc3545; }
        .kpi-title {
            font-size: 8px;
            text-transform: uppercase;
            color: #6c757d;
            font-weight: bold;
            margin-bottom: 3px;
        }
        .kpi-value {
            font-size: 13.5px;
            font-weight: bold;
            color: #1e293b;
        }
        .kpi-value.green { color: #157347; }
        .kpi-value.red { color: #dc3545; }
        .kpi-value.blue { color: #0e5cad; }

        /* TABLA PRINCIPAL */
        table.datos {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 14px;
        }
        table.datos thead th {
            background-color: #0e5cad;
            color: #ffffff;
            padding: 8px 7px;
            font-size: 9px;
            text-transform: uppercase;
            letter-spacing: 0.4px;
            border: 1px solid #0e5cad;
            text-align: left;
        }
        table.datos tbody td {
            border: 1px solid #e2e8f0;
            padding: 7px;
            vertical-align: middle;
        }
        table.datos tbody tr:nth-child(even) {
            background-color: #f9fbfd;
        }
        table.datos tfoot td {
            background-color: #eef4fb;
            border: 1px solid #cbd5e1;
            padding: 8px 7px;
            font-weight: bold;
            color: #0e5cad;
            font-size: 10px;
        }

        /* ETIQUETAS DE ESTADO */
        .sub-status {
            display: block;
            font-size: 8px;
            margin-top: 2px;
        }
        .status-pagado { color: #157347; }
        .status-pendiente { color: #dc3545; font-weight: bold; }

        .badge-ok {
            background-color: #d1e7dd;
            color: #0f5132;
            padding: 3px 7px;
            font-weight: bold;
            font-size: 8.5px;
            border-radius: 4px;
        }
        .badge-deuda {
            background-color: #f8d7da;
            color: #842029;
            padding: 3px 7px;
            font-weight: bold;
            font-size: 8.5px;
            border-radius: 4px;
        }
        .badge-casa {
            background-color: #e7f1ff;
            color: #0e5cad;
            padding: 2px 6px;
            font-weight: bold;
            font-size: 9px;
            border-radius: 3px;
        }

        /* NOTA FINAL Y PIE */
        .notice-box {
            padding: 9px 12px;
            border-radius: 4px;
            font-size: 9.5px;
            margin-bottom: 14px;
        }
        .notice-ok {
            background-color: #edf7f1;
            border: 1px solid #badbcc;
            color: #0f5132;
        }
        .notice-deuda {
            background-color: #fdf2f2;
            border: 1px solid #f5c2c7;
            color: #842029;
        }
        .footer {
            border-top: 1px dashed #cbd5e1;
            padding-top: 7px;
            font-size: 8.5px;
            color: #6c757d;
            width: 100%;
        }
    </style>
</head>
<body>
    @php
        $meses = [
            1 => 'Enero', 2 => 'Febrero', 3 => 'Marzo', 4 => 'Abril',
            5 => 'Mayo', 6 => 'Junio', 7 => 'Julio', 8 => 'Agosto',
            9 => 'Septiembre', 10 => 'Octubre', 11 => 'Noviembre', 12 => 'Diciembre'
        ];
        $casasLista = $misViviendas->pluck('nro_casa')->map(fn($n) => "#{$n}")->implode(', ');
    @endphp

    <!-- ENCABEZADO -->
    <table class="header-table">
        <tr>
            <td style="padding-bottom: 8px;">
                <p class="brand-title">URBANIZACIÓN SIDUMSS NORTE A</p>
                <p class="brand-subtitle">Estado de Cuenta y Consumo de Servicios</p>
            </td>
            <td class="doc-meta" style="padding-bottom: 8px;">
                <b>Fecha de Emisión:</b> {{ date('d/m/Y H:i') }}<br>
                <b>Periodo Consultado:</b>
                @if(!empty($fechaInicio) || !empty($fechaFin))
                    {{ !empty($fechaInicio) ? \Carbon\Carbon::parse($fechaInicio)->format('d/m/Y') : 'Inicio' }}
                    al
                    {{ !empty($fechaFin) ? \Carbon\Carbon::parse($fechaFin)->format('d/m/Y') : 'Hoy' }}
                @else
                    Todas las fechas
                @endif
                <br>
                <b>Filtro Estado:</b> {{ request('estado') ?: 'Todos' }}
            </td>
        </tr>
    </table>

    <!-- DATOS DEL PROPIETARIO -->
    <table class="owner-box">
        <tr>
            <td style="width: 42%;">
                <div class="owner-label">Propietario Titular</div>
                <div class="fw-bold" style="font-size: 11px;">
                    {{ $usuario->nombre }} {{ $usuario->apellido_paterno }} {{ $usuario->apellido_materno }}
                </div>
            </td>
            <td style="width: 18%;">
                <div class="owner-label">Cédula (CI)</div>
                <div class="fw-bold">{{ $usuario->ci }}</div>
            </td>
            <td style="width: 20%;">
                <div class="owner-label">Teléfono / Contacto</div>
                <div>{{ $usuario->telefono ?? 'No registrado' }}</div>
            </td>
            <td style="width: 20%;">
                <div class="owner-label">Vivienda(s) Asociada(s)</div>
                <div class="fw-bold" style="color: #0e5cad;">Casa(s): {{ $casasLista ?: 'Ninguna' }}</div>
            </td>
        </tr>
    </table>

    <!-- TARJETAS RESUMEN -->
    <table class="kpi-table">
        <tr>
            <td class="kpi-card cyan">
                <div class="kpi-title">Consumo Total Agua</div>
                <div class="kpi-value">{{ number_format($totales->consumo, 2) }} m³</div>
            </td>
            <td class="kpi-card green">
                <div class="kpi-title">Total Pagado</div>
                <div class="kpi-value green">Bs. {{ number_format($totales->pagado, 2) }}</div>
            </td>
            <td class="kpi-card red">
                <div class="kpi-title">Saldo Pendiente</div>
                <div class="kpi-value red">Bs. {{ number_format($totales->pendiente, 2) }}</div>
            </td>
            <td class="kpi-card">
                <div class="kpi-title">Total Facturado</div>
                <div class="kpi-value blue">Bs. {{ number_format($totales->general, 2) }}</div>
            </td>
        </tr>
    </table>

    <!-- TABLA DE DETALLE -->
    <table class="datos">
        <thead>
            <tr>
                <th>Periodo</th>
                <th class="text-center">Casa</th>
                <th class="text-center">Consumo</th>
                <th class="text-right">Agua</th>
                <th class="text-right">Mantenimiento</th>
                <th class="text-right">Expensas</th>
                <th class="text-right">Reservas</th>
                <th class="text-right">Total Mes</th>
                <th class="text-center">Estado</th>
            </tr>
        </thead>
        <tbody>
            @forelse($reporte as $r)
                <tr>
                    <td class="fw-bold">{{ $meses[$r['mes']] ?? $r['mes'] }} {{ $r['anio'] }}</td>
                    <td class="text-center"><span class="badge-casa">#{{ $r['nro_casa'] }}</span></td>
                    <td class="text-center fw-bold">{{ number_format($r['consumo_m3'], 2) }} m³</td>

                    <td class="text-right">
                        Bs. {{ number_format($r['agua_monto'], 2) }}
                        @if($r['agua_estado'])
                            <span class="sub-status {{ $r['agua_estado'] === 'Pagado' ? 'status-pagado' : 'status-pendiente' }}">
                                {{ $r['agua_estado'] }}
                            </span>
                        @endif
                    </td>

                    <td class="text-right">
                        Bs. {{ number_format($r['mante_monto'], 2) }}
                        @if($r['mante_estado'])
                            <span class="sub-status {{ $r['mante_estado'] === 'Pagado' ? 'status-pagado' : 'status-pendiente' }}">
                                {{ $r['mante_estado'] }}
                            </span>
                        @endif
                    </td>

                    <td class="text-right">
                        Bs. {{ number_format($r['remesa_monto'], 2) }}
                        @if($r['remesa_estado'])
                            <span class="sub-status {{ $r['remesa_estado'] === 'Pagado' ? 'status-pagado' : 'status-pendiente' }}">
                                {{ $r['remesa_estado'] }}
                            </span>
                        @endif
                    </td>

                    <td class="text-right">
                        Bs. {{ number_format($r['reserva_monto'], 2) }}
                        @if($r['reserva_estado'])
                            <span class="sub-status {{ $r['reserva_estado'] === 'Pagado' ? 'status-pagado' : 'status-pendiente' }}">
                                {{ $r['reserva_estado'] }}
                            </span>
                        @endif
                    </td>

                    <td class="text-right fw-bold" style="color: #0e5cad;">
                        Bs. {{ number_format($r['total_mes'], 2) }}
                    </td>

                    <td class="text-center">
                        @if($r['total_pendiente'] <= 0)
                            <span class="badge-ok">AL DÍA</span>
                        @else
                            <span class="badge-deuda">Debe Bs. {{ number_format($r['total_pendiente'], 2) }}</span>
                        @endif
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="9" class="text-center" style="padding: 20px; color: #6c757d;">
                        No existen registros para los filtros seleccionados.
                    </td>
                </tr>
            @endforelse
        </tbody>

        @if($reporte->count() > 0)
        <tfoot>
            <tr>
                <td colspan="2">TOTALES DEL PERIODO</td>
                <td class="text-center">{{ number_format($totales->consumo, 2) }} m³</td>
                <td class="text-right">Bs. {{ number_format($reporte->sum('agua_monto'), 2) }}</td>
                <td class="text-right">Bs. {{ number_format($reporte->sum('mante_monto'), 2) }}</td>
                <td class="text-right">Bs. {{ number_format($reporte->sum('remesa_monto'), 2) }}</td>
                <td class="text-right">Bs. {{ number_format($reporte->sum('reserva_monto'), 2) }}</td>
                <td class="text-right">Bs. {{ number_format($totales->general, 2) }}</td>
                <td class="text-center">
                    @if($totales->pendiente <= 0)
                        <span style="color: #157347;">Bs. 0.00</span>
                    @else
                        <span style="color: #dc3545;">Bs. {{ number_format($totales->pendiente, 2) }}</span>
                    @endif
                </td>
            </tr>
        </tfoot>
        @endif
    </table>

    <!-- MENSAJE DE ESTADO -->
    @if($totales->pendiente > 0)
        <div class="notice-box notice-deuda">
            <b>Aviso Importante:</b> Registra un saldo pendiente de <b>Bs. {{ number_format($totales->pendiente, 2) }}</b>.
            Puede realizar el pago mediante transferencia QR y subir su comprobante en el apartado <i>"Mis Avisos"</i> de su Portal Propietario.
        </div>
    @else
        <div class="notice-box notice-ok">
            <b>Estado de Cuenta al Día:</b> No presenta deudas pendientes para los criterios consultados. ¡Gracias por su puntualidad!
        </div>
    @endif

    <!-- PIE DE PÁGINA -->
    <table class="footer">
        <tr>
            <td>Urbanización SIDUMSS Norte A &bull; Documento informativo generado desde el Portal Propietario</td>
            <td class="text-right">Total de periodos listados: {{ $reporte->count() }}</td>
        </tr>
    </table>
</body>
</html>