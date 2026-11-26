@extends('layouts.propietario')

@push('styles')
<style>
    :root {
        --stellar-blue: #0e5cad;
        --stellar-button: linear-gradient(45deg, #22349e 0%, #8183e6 100%);
    }
    .card-glass {
        background: rgba(255, 255, 255, 0.85) !important;
        backdrop-filter: blur(12px);
        -webkit-backdrop-filter: blur(12px);
        border: 1px solid rgba(255, 255, 255, 0.35) !important;
    }
    .text-stellar-blue { color: var(--stellar-blue); }
    .bg-blue-soft { background-color: rgba(14, 92, 173, 0.08); }
    .bg-success-soft { background-color: rgba(40, 167, 69, 0.12); }
    .bg-danger-soft { background-color: rgba(220, 53, 69, 0.12); }
    .bg-info-soft { background-color: rgba(14, 165, 233, 0.12); color: #0284c7; }
    .uppercase-tracking {
        font-size: 0.65rem;
        text-transform: uppercase;
        letter-spacing: 1.2px;
        font-weight: 700;
        color: #888;
        white-space: nowrap;
    }
    .stat-box {
        border-radius: 1.1rem;
        border-left: 4px solid var(--stellar-blue);
    }
    .stat-box.green { border-left-color: #198754; }
    .stat-box.red { border-left-color: #dc3545; }
    .stat-box.cyan { border-left-color: #0ea5e9; }
    .btn-stellar-pdf {
        background: linear-gradient(45deg, #dc2626, #ef4444);
        color: #fff !important;
        border: none;
        border-radius: 50px;
        font-weight: 700;
        font-size: 0.82rem;
        transition: 0.3s;
    }
    .btn-stellar-pdf:hover {
        transform: translateY(-2px);
        box-shadow: 0 5px 15px rgba(220, 38, 38, 0.28);
    }
    .btn-stellar-filter {
        background: var(--stellar-button);
        color: #fff !important;
        border: none;
        border-radius: 10px;
        font-weight: 700;
    }
</style>
@endpush

@section('content')
@php
    $meses = [
        1 => 'Enero', 2 => 'Febrero', 3 => 'Marzo', 4 => 'Abril',
        5 => 'Mayo', 6 => 'Junio', 7 => 'Julio', 8 => 'Agosto',
        9 => 'Septiembre', 10 => 'Octubre', 11 => 'Noviembre', 12 => 'Diciembre'
    ];
@endphp

<div class="propietario-reporte">
    <!-- CABECERA -->
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-start align-items-md-center mb-4 border-bottom border-white border-opacity-25 pb-3 gap-3">
        <div>
            <h2 class="text-stellar-blue mb-0 fw-bold">
                <i class="fas fa-chart-line me-2"></i>Reporte de Estado de Cuenta
            </h2>
            <p class="text-muted mb-0 small">Resumen consolidado de consumos, servicios pagados y saldos pendientes.</p>
        </div>
        <div>
            <a href="{{ route('propietario.reporte.pdf', request()->query()) }}" class="btn btn-stellar-pdf px-4 py-2 shadow-sm">
                <i class="fas fa-file-pdf me-2"></i>Descargar Reporte PDF
            </a>
        </div>
    </div>

    <!-- TARJETAS RESUMEN -->
    <div class="row g-3 mb-4">
        <div class="col-6 col-lg-3">
            <div class="card card-glass stat-box cyan p-3 shadow-sm">
                <span class="uppercase-tracking">Consumo Total</span>
                <h4 class="fw-bold mb-0 mt-1 text-dark">{{ number_format($totales->consumo, 2) }} m³</h4>
            </div>
        </div>
        <div class="col-6 col-lg-3">
            <div class="card card-glass stat-box green p-3 shadow-sm">
                <span class="uppercase-tracking">Total Pagado</span>
                <h4 class="fw-bold mb-0 mt-1 text-success">Bs. {{ number_format($totales->pagado, 2) }}</h4>
            </div>
        </div>
        <div class="col-6 col-lg-3">
            <div class="card card-glass stat-box red p-3 shadow-sm">
                <span class="uppercase-tracking">Saldo Pendiente</span>
                <h4 class="fw-bold mb-0 mt-1 text-danger">Bs. {{ number_format($totales->pendiente, 2) }}</h4>
            </div>
        </div>
        <div class="col-6 col-lg-3">
            <div class="card card-glass stat-box p-3 shadow-sm">
                <span class="uppercase-tracking">Total Facturado</span>
                <h4 class="fw-bold mb-0 mt-1 text-stellar-blue">Bs. {{ number_format($totales->general, 2) }}</h4>
            </div>
        </div>
    </div>
<!-- FILTROS -->
    <div class="card card-glass border-0 shadow-sm rounded-4 mb-4">
        <div class="card-body p-3">
            <form action="{{ route('propietario.reporte') }}" method="GET" class="row g-2 align-items-end">
                <div class="col-md-3">
                    <label class="uppercase-tracking mb-1 d-block">Vivienda</label>
                    <select name="id_vivienda" class="form-select form-select-sm">
                        <option value="">Todas mis viviendas</option>
                        @foreach($misViviendas as $v)
                            <option value="{{ $v->id_vivienda }}" {{ request('id_vivienda') == $v->id_vivienda ? 'selected' : '' }}>
                                Casa #{{ $v->nro_casa }} ({{ $v->nro_lote }})
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="col-6 col-md-2">
                    <label class="uppercase-tracking mb-1 d-block">Fecha Inicio</label>
                    <input type="date" name="fecha_inicio" class="form-control form-control-sm" value="{{ request('fecha_inicio') }}">
                </div>

                <div class="col-6 col-md-2">
                    <label class="uppercase-tracking mb-1 d-block">Fecha Fin</label>
                    <input type="date" name="fecha_fin" class="form-control form-control-sm" value="{{ request('fecha_fin') }}">
                </div>

                <div class="col-md-3">
                    <label class="uppercase-tracking mb-1 d-block">Estado de Cuenta</label>
                    <select name="estado" class="form-select form-select-sm">
                        <option value="">Todos</option>
                        <option value="Pagado" {{ request('estado') == 'Pagado' ? 'selected' : '' }}>Al día (Pagado)</option>
                        <option value="Pendiente" {{ request('estado') == 'Pendiente' ? 'selected' : '' }}>Con saldo pendiente</option>
                    </select>
                </div>

                <div class="col-md-2 d-flex gap-2">
                    <button type="submit" class="btn btn-sm btn-stellar-filter w-100 py-2">
                        <i class="fas fa-filter me-1"></i>Filtrar
                    </button>
                    <a href="{{ route('propietario.reporte') }}" class="btn btn-sm btn-light border py-2" title="Limpiar">
                        <i class="fas fa-sync-alt"></i>
                    </a>
                </div>
            </form>
        </div>
    </div>

    <!-- TABLA CONSOLIDADA -->
    <div class="card card-glass border-0 shadow-sm rounded-4 overflow-hidden">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="bg-light">
                    <tr>
                        <th class="ps-4 py-3 uppercase-tracking">Periodo / Casa</th>
                        <th class="py-3 text-center uppercase-tracking">Consumo</th>
                        <th class="py-3 text-end uppercase-tracking">Agua</th>
                        <th class="py-3 text-end uppercase-tracking">Mante.</th>
                        <th class="py-3 text-end uppercase-tracking">Expensas</th>
                        <th class="py-3 text-end uppercase-tracking">Reservas</th>
                        <th class="py-3 text-end uppercase-tracking">Total Mes</th>
                        <th class="py-3 text-center uppercase-tracking pe-4">Estado</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($reporte as $r)
                        <tr>
                            <td class="ps-4">
                                <div class="fw-bold text-dark small">
                                    {{ $meses[$r['mes']] ?? $r['mes'] }} {{ $r['anio'] }}
                                </div>
                                <span class="badge bg-blue-soft text-stellar-blue font-monospace" style="font-size: 0.68rem;">
                                    <i class="fas fa-home me-1"></i>Casa #{{ $r['nro_casa'] }}
                                </span>
                            </td>
                            <td class="text-center">
                                <span class="badge bg-info-soft rounded-pill px-2 py-1 fw-bold" style="font-size: 0.72rem;">
                                    {{ number_format($r['consumo_m3'], 2) }} m³
                                </span>
                            </td>
                            <td class="text-end small">
                                Bs. {{ number_format($r['agua_monto'], 2) }}
                                @if($r['agua_estado'] === 'Pendiente')
                                    <span class="d-block text-danger" style="font-size: 0.65rem;">Pendiente</span>
                                @endif
                            </td>
                            <td class="text-end small">
                                Bs. {{ number_format($r['mante_monto'], 2) }}
                                @if($r['mante_estado'] === 'Pendiente')
                                    <span class="d-block text-danger" style="font-size: 0.65rem;">Pendiente</span>
                                @endif
                            </td>
                            <td class="text-end small">
                                Bs. {{ number_format($r['remesa_monto'], 2) }}
                                @if($r['remesa_estado'] === 'Pendiente')
                                    <span class="d-block text-danger" style="font-size: 0.65rem;">Pendiente</span>
                                @endif
                            </td>
                            <td class="text-end small">
                                Bs. {{ number_format($r['reserva_monto'], 2) }}
                                @if($r['reserva_estado'] === 'Pendiente')
                                    <span class="d-block text-danger" style="font-size: 0.65rem;">Pendiente</span>
                                @endif
                            </td>
                            <td class="text-end fw-bold text-stellar-blue small">
                                Bs. {{ number_format($r['total_mes'], 2) }}
                            </td>
                            <td class="text-center pe-4">
                                @if($r['total_pendiente'] <= 0)
                                    <span class="badge bg-success-soft text-success rounded-pill px-2 py-1 fw-bold" style="font-size: 0.7rem;">
                                        <i class="fas fa-check-circle me-1"></i>Al día
                                    </span>
                                @else
                                    <span class="badge bg-danger-soft text-danger rounded-pill px-2 py-1 fw-bold" style="font-size: 0.7rem;">
                                        Debe Bs. {{ number_format($r['total_pendiente'], 2) }}
                                    </span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="text-center py-5 text-muted small">
                                <i class="fas fa-folder-open fa-2x mb-2 opacity-25 d-block"></i>
                                No hay movimientos registrados para los filtros seleccionados.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
                @if($reporte->count() > 0)
                <tfoot class="bg-light fw-bold">
                    <tr>
                        <td class="ps-4 py-3 text-uppercase small">Totales</td>
                        <td class="text-center small">{{ number_format($totales->consumo, 2) }} m³</td>
                        <td colspan="4" class="text-end small text-muted">
                            Pagado: <span class="text-success">Bs. {{ number_format($totales->pagado, 2) }}</span> &nbsp;|&nbsp;
                            Pendiente: <span class="text-danger">Bs. {{ number_format($totales->pendiente, 2) }}</span>
                        </td>
                        <td class="text-end text-stellar-blue">Bs. {{ number_format($totales->general, 2) }}</td>
                        <td></td>
                    </tr>
                </tfoot>
                @endif
            </table>
        </div>
    </div>
</div>
@endsection