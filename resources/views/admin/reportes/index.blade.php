@extends('layouts.admin')

@push('styles')
<style>
    :root {
        --stellar-blue: #0e5cad;
        --stellar-button: linear-gradient(45deg, #22349e 0%, #8183e6 100%);
    }

    .text-stellar-blue { color: var(--stellar-blue); }
    .border-stellar-blue { border-bottom-color: var(--stellar-blue) !important; }

    .uppercase-tracking {
        font-size: 0.65rem;
        text-transform: uppercase;
        letter-spacing: 1.2px;
        font-weight: 700;
        color: #888;
    }

    .letter-spacing-1 { letter-spacing: 1px; }

    .btn-stellar-blue {
        background: var(--stellar-button);
        color: white !important;
        border-radius: 50px;
        font-weight: bold;
        border: none;
        padding: 10px 25px;
        transition: 0.3s;
    }
    .btn-stellar-blue:hover {
        transform: translateY(-2px);
        box-shadow: 0 5px 15px rgba(34, 52, 158, 0.3);
    }

    .btn-stellar-excel {
        background: linear-gradient(45deg, #157347 0%, #20c997 100%);
        color: white !important;
        border-radius: 50px;
        font-weight: bold;
        border: none;
        padding: 10px 25px;
        transition: 0.3s;
    }
    .btn-stellar-excel:hover {
        transform: translateY(-2px);
        box-shadow: 0 5px 15px rgba(21, 115, 71, 0.3);
    }

    .rounded-4 { border-radius: 1.25rem !important; }
    .table thead th { border-top: none; }

    .rubro-card {
        border: none;
        border-radius: 1rem;
        border-left: 4px solid #0e5cad;
        transition: transform 0.2s ease;
    }
    .rubro-card:hover { transform: translateY(-3px); }
    .rubro-card.agua { border-left-color: #0284c7; }
    .rubro-card.mante { border-left-color: #d97706; }
    .rubro-card.expensas { border-left-color: #7c3aed; }
    .rubro-card.reservas { border-left-color: #059669; }
</style>
@endpush

@section('content')
@php
    $rubroActual = $rubro ?? request('rubro', 'todos');

    $etiquetaPdf = match($rubroActual) {
        'agua'          => 'Descargar PDF (Solo Agua)',
        'mantenimiento' => 'Descargar PDF (Mantenimiento)',
        'remesas'       => 'Descargar PDF (Solo Expensas)',
        'reservas'      => 'Descargar PDF (Solo Reservas)',
        'egresos'       => 'Descargar PDF (Solo Egresos)',
        default         => 'Descargar PDF',
    };

    $etiquetaExcel = match($rubroActual) {
        'agua'          => 'Exportar Excel (Solo Agua)',
        'mantenimiento' => 'Exportar Excel (Mantenimiento)',
        'remesas'       => 'Exportar Excel (Solo Expensas)',
        'reservas'      => 'Exportar Excel (Solo Reservas)',
        'egresos'       => 'Exportar Excel (Solo Egresos)',
        default         => 'Exportar Excel',
    };

    $ingresosMostrados = match($rubroActual) {
        'agua'          => $detallesAgua,
        'mantenimiento' => $detallesMante,
        'remesas'       => $detallesRemesas,
        'reservas'      => $detallesReservas,
        default         => $listaIngresos,
    };

    $totalMostrado = match($rubroActual) {
        'agua'          => $ingAgua,
        'mantenimiento' => $ingMante,
        'remesas'       => $ingRemesas,
        'reservas'      => $ingReservas,
        default         => $totalIngresos,
    };

    $tituloIngresos = match($rubroActual) {
        'agua'          => 'Detalle de Ingresos: Agua Potable',
        'mantenimiento' => 'Detalle de Ingresos: Mantenimiento',
        'remesas'       => 'Detalle de Ingresos: Expensas / Remesas',
        'reservas'      => 'Detalle de Ingresos: Reservas de Áreas',
        default         => 'Detalle de Ingresos Consolidados',
    };
@endphp

<div class="reporte-stellar">
    <!-- Cabecera -->
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-start align-items-md-center mb-4 border-bottom pb-4 gap-3">
        <div>
            <h2 class="text-stellar-blue mb-0 fw-bold">
                <i class="fas fa-chart-pie me-2"></i> Reporte Económico General
            </h2>
            <p class="text-muted mb-0">Balance desglosado por rubros, ingresos consolidados, egresos y saldo en caja de URBANIZACIÓN SIDUMSS NORTE A.</p>
        </div>
        <div class="no-print d-flex flex-column flex-sm-row gap-2 w-100 w-md-auto">
            <a href="{{ route('admin.reportes.general.excel', request()->query()) }}"
               class="btn btn-stellar-excel shadow-sm d-flex align-items-center justify-content-center text-nowrap">
                <i class="fas fa-file-excel me-2"></i> {{ $etiquetaExcel }}
            </a>
            <a href="{{ route('admin.reportes.general.descargar', request()->query()) }}"
               class="btn btn-stellar-blue shadow-sm d-flex align-items-center justify-content-center text-nowrap">
                <i class="fas fa-file-pdf me-2"></i> {{ $etiquetaPdf }}
            </a>
        </div>
    </div>

    <!-- FILTRO POR RANGO DE FECHAS Y RUBRO -->
    <div class="card border-0 shadow-sm rounded-4 mb-4 bg-light">
        <div class="card-body p-3 p-md-4">
            <form action="{{ route('admin.reportes.general') }}" method="GET" class="row g-3 align-items-end">
                <div class="col-md-3">
                    <label class="uppercase-tracking mb-1 d-block"><i class="fas fa-calendar-alt me-1"></i> Fecha Inicio</label>
                    <input type="date" name="fecha_inicio" class="form-control" value="{{ request('fecha_inicio') }}">
                </div>
                <div class="col-md-3">
                    <label class="uppercase-tracking mb-1 d-block"><i class="fas fa-calendar-check me-1"></i> Fecha Fin</label>
                    <input type="date" name="fecha_fin" class="form-control" value="{{ request('fecha_fin') }}">
                </div>
                <div class="col-md-3">
                    <label class="uppercase-tracking mb-1 d-block"><i class="fas fa-list me-1"></i> Rubro / Tipo</label>
                    <select name="rubro" class="form-select">
                        <option value="todos" {{ $rubroActual == 'todos' ? 'selected' : '' }}>Consolidado General (Todo)</option>
                        <option value="agua" {{ $rubroActual == 'agua' ? 'selected' : '' }}>Solo Agua Potable</option>
                        <option value="mantenimiento" {{ $rubroActual == 'mantenimiento' ? 'selected' : '' }}>Solo Mantenimiento</option>
                        <option value="remesas" {{ $rubroActual == 'remesas' ? 'selected' : '' }}>Solo Expensas / Remesas</option>
                        <option value="reservas" {{ $rubroActual == 'reservas' ? 'selected' : '' }}>Solo Reservas</option>
                        <option value="egresos" {{ $rubroActual == 'egresos' ? 'selected' : '' }}>Solo Egresos (Gastos)</option>
                    </select>
                </div>
                <div class="col-md-3 d-flex gap-2">
                    <button type="submit" class="btn btn-primary w-100 fw-bold">
                        <i class="fas fa-filter me-1"></i> Filtrar
                    </button>
                    @if(request('fecha_inicio') || request('fecha_fin') || $rubroActual !== 'todos')
                        <a href="{{ route('admin.reportes.general') }}" class="btn btn-outline-secondary" title="Limpiar filtro">
                            <i class="fas fa-sync-alt"></i>
                        </a>
                    @endif
                </div>
            </form>

            @if(request('fecha_inicio') || request('fecha_fin') || $rubroActual !== 'todos')
                <div class="mt-3 small text-stellar-blue fw-semibold">
                    <i class="fas fa-info-circle me-1"></i>
                    Filtro activo:
                    @if($rubroActual !== 'todos') <span class="badge bg-primary text-uppercase me-1">{{ $rubroActual }}</span> @endif
                    @if(request('fecha_inicio')) desde <b>{{ \Carbon\Carbon::parse(request('fecha_inicio'))->format('d/m/Y') }}</b> @endif
                    @if(request('fecha_fin')) hasta <b>{{ \Carbon\Carbon::parse(request('fecha_fin'))->format('d/m/Y') }}</b> @endif
                </div>
            @endif
        </div>
    </div>

    <!-- TARJETAS DE RESUMEN -->
    @if($rubroActual === 'todos')
        <!-- 1. DESGLOSE POR RUBRO -->
        <h6 class="uppercase-tracking mb-3"><i class="fas fa-layer-group me-1"></i> Recaudación por Servicio</h6>
        <div class="row g-3 mb-4">
            <div class="col-6 col-lg-3">
                <div class="card shadow-sm p-3 rubro-card agua h-100">
                    <span class="uppercase-tracking">Agua Potable</span>
                    <h4 class="fw-bold mb-0 mt-1" style="color: #0284c7;">Bs. {{ number_format($ingAgua, 2) }}</h4>
                    <small class="text-muted">{{ $detallesAgua->count() }} cobro(s)</small>
                </div>
            </div>
            <div class="col-6 col-lg-3">
                <div class="card shadow-sm p-3 rubro-card mante h-100">
                    <span class="uppercase-tracking">Mantenimiento</span>
                    <h4 class="fw-bold mb-0 mt-1" style="color: #d97706;">Bs. {{ number_format($ingMante, 2) }}</h4>
                    <small class="text-muted">{{ $detallesMante->count() }} cobro(s)</small>
                </div>
            </div>
            <div class="col-6 col-lg-3">
                <div class="card shadow-sm p-3 rubro-card expensas h-100">
                    <span class="uppercase-tracking">Expensas / Remesas</span>
                    <h4 class="fw-bold mb-0 mt-1" style="color: #7c3aed;">Bs. {{ number_format($ingRemesas, 2) }}</h4>
                    <small class="text-muted">{{ $detallesRemesas->count() }} planilla(s)</small>
                </div>
            </div>
            <div class="col-6 col-lg-3">
                <div class="card shadow-sm p-3 rubro-card reservas h-100">
                    <span class="uppercase-tracking">Reservas / Áreas</span>
                    <h4 class="fw-bold mb-0 mt-1" style="color: #059669;">Bs. {{ number_format($ingReservas, 2) }}</h4>
                    <small class="text-muted">{{ $detallesReservas->count() }} reserva(s)</small>
                </div>
            </div>
        </div>

        <!-- 2. CONSOLIDADO GENERAL -->
        <div class="row g-4 mb-5">
            <div class="col-md-4">
                <div class="card border-0 shadow-sm rounded-4 border-bottom border-success border-5 h-100">
                    <div class="card-body text-center p-4">
                        <h6 class="text-success fw-bold small text-uppercase letter-spacing-1">Total Recaudado (Consolidado)</h6>
                        <h2 class="fw-bold text-dark mt-2">Bs. {{ number_format($totalIngresos, 2) }}</h2>
                    </div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="card border-0 shadow-sm rounded-4 border-bottom border-danger border-5 h-100">
                    <div class="card-body text-center p-4">
                        <h6 class="text-danger fw-bold small text-uppercase letter-spacing-1">Gastos Realizados (Egresos)</h6>
                        <h2 class="fw-bold text-dark mt-2">Bs. {{ number_format($totalEgresos, 2) }}</h2>
                    </div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="card border-0 shadow-sm rounded-4 border-bottom border-stellar-blue border-5 h-100">
                    <div class="card-body text-center p-4">
                        <h6 class="text-stellar-blue fw-bold small text-uppercase letter-spacing-1">Saldo Disponible en Caja</h6>
                        <h2 class="fw-bold {{ $saldoCaja < 0 ? 'text-danger' : 'text-dark' }} mt-2">Bs. {{ number_format($saldoCaja, 2) }}</h2>
                    </div>
                </div>
            </div>
        </div>
    @endif

    <!-- TABLA DE INGRESOS -->
    @if($rubroActual !== 'egresos')
    <div class="card border-0 shadow-sm rounded-4 overflow-hidden mb-5">
        <div class="card-header bg-success text-white py-3 border-0 d-flex justify-content-between align-items-center">
            <h5 class="mb-0 fw-bold"><i class="fas fa-arrow-circle-down me-2"></i> {{ $tituloIngresos }}</h5>
            <span class="badge bg-white text-success rounded-pill px-3">Total: Bs. {{ number_format($totalMostrado, 2) }}</span>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="bg-light">
                        <tr>
                            <th class="ps-4 py-3 uppercase-tracking">Fecha / Casa</th>
                            <th class="py-3 uppercase-tracking">Rubro</th>
                            <th class="py-3 uppercase-tracking">Concepto</th>
                            <th class="py-3 text-end pe-4 uppercase-tracking">Monto</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($ingresosMostrados as $ing)
                        <tr>
                            <td class="ps-4">
                                <small class="text-muted d-block">{{ $ing->fecha ? \Carbon\Carbon::parse($ing->fecha)->format('d/m/Y') : 'S/F' }}</small>
                                <span class="fw-bold text-dark">Casa #{{ $ing->casa }}</span>
                            </td>
                            <td><span class="badge bg-light text-dark border">{{ $ing->rubro }}</span></td>
                            <td>{{ $ing->concepto }}</td>
                            <td class="text-end pe-4">
                                <span class="text-success fw-bold">Bs. {{ number_format($ing->monto, 2) }}</span>
                            </td>
                        </tr>
                        @empty
                        <tr><td colspan="4" class="text-center py-5 text-muted">No hay ingresos registrados con este filtro.</td></tr>
                        @endforelse
                    </tbody>
                    @if($ingresosMostrados->count() > 0)
                    <tfoot class="bg-light fw-bold">
                        <tr>
                            <td colspan="3" class="ps-4 py-3 text-end text-uppercase small">Total Recaudado:</td>
                            <td class="text-end pe-4 text-success">Bs. {{ number_format($totalMostrado, 2) }}</td>
                        </tr>
                    </tfoot>
                    @endif
                </table>
            </div>
        </div>
    </div>
    @endif

    <!-- TABLA DE EGRESOS (GASTOS REALIZADOS) -->
    @if(in_array($rubroActual, ['todos', 'egresos']))
    <div class="card border-0 shadow-sm rounded-4 overflow-hidden">
        <div class="card-header bg-danger text-white py-3 border-0 d-flex justify-content-between align-items-center">
            <h5 class="mb-0 fw-bold"><i class="fas fa-arrow-circle-up me-2"></i> Detalle de Egresos (Gastos Realizados)</h5>
            <span class="badge bg-white text-danger rounded-pill px-3">Total: Bs. {{ number_format($totalEgresos, 2) }}</span>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="bg-light">
                        <tr>
                            <th class="ps-4 py-3 uppercase-tracking">Fecha</th>
                            <th class="py-3 uppercase-tracking">Descripción / Categoría</th>
                            <th class="py-3 text-end pe-4 uppercase-tracking">Monto</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($listaEgresos as $eg)
                        <tr>
                            <td class="ps-4">{{ \Carbon\Carbon::parse($eg->fecha_egreso)->format('d/m/Y') }}</td>
                            <td>
                                <div class="fw-bold text-dark">{{ $eg->descripcion }}</div>
                                <span class="badge bg-light text-muted border fw-normal">{{ $eg->categoria }}</span>
                            </td>
                            <td class="text-end pe-4">
                                <span class="text-danger fw-bold">Bs. {{ number_format($eg->monto, 2) }}</span>
                            </td>
                        </tr>
                        @empty
                        <tr><td colspan="3" class="text-center py-5 text-muted">No hay egresos registrados en este rango de fechas.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    @endif
</div>
@endsection