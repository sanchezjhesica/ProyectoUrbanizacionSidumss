@extends('layouts.admin')

@push('styles')
<style>
    :root {
        --stellar-blue: #0e5cad;
        --stellar-danger: #e74c3c;
    }

    .text-danger-stellar { color: var(--stellar-danger); }
    .text-stellar-blue { color: var(--stellar-blue); }
    .bg-danger-soft { background: rgba(231, 76, 60, 0.1); }
    .bg-blue-soft { background: rgba(14, 92, 173, 0.1); }
    .letter-spacing-1 { letter-spacing: 1px; }

    .btn-stellar-danger {
        background: var(--stellar-danger);
        color: white !important;
        border-radius: 50px;
        font-weight: 700;
        border: none;
        transition: 0.3s;
    }
    .btn-stellar-danger:hover {
        opacity: 0.92;
        transform: translateY(-1px);
    }

    .uppercase-tracking {
        font-size: 0.65rem;
        text-transform: uppercase;
        letter-spacing: 1px;
        font-weight: 700;
        color: #888;
    }

    /* Ajustes específicos para móviles */
    @media (max-width: 767.98px) {
        .morosidad-stellar h2 { font-size: 1.5rem; }
        .card-header h6 { font-size: 0.9rem; }
        .table td { padding: 12px 5px !important; }
        .badge { font-size: 0.7rem; }
        .gestion-divider { text-align: center; }
        .bg-blue-soft { padding: 4px 8px; font-size: 0.7rem; }
    }

    .rounded-4 { border-radius: 1.25rem !important; }
    .gestion-divider { border-bottom: 2px dashed #ddd; line-height: 0.1em; margin: 10px 0 20px; text-align: left; }
    .gestion-divider span { background: #f4f7f6; padding: 0 10px; }

    .view-style-cb8a8ef79f { font-size: 0.7rem !important; }
</style>
@endpush

@section('content')
<div class="morosidad-stellar">
    <!-- 1. CABECERA RESPONSIVA -->
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-start align-items-md-center mb-4 border-bottom pb-4 gap-3">
        <div>
            <h2 class="text-danger-stellar mb-0 fw-bold"><i class="fas fa-calendar-times me-2"></i> Morosidad</h2>
            <p class="text-muted mb-0 small">Deudas pendientes organizadas por gestión y mes.</p>
        </div>
        <div class="d-flex flex-column flex-sm-row gap-2 w-100 w-md-auto">
            <a href="{{ route('admin.reportes.morosidad.excel', request()->query()) }}" class="btn btn-success rounded-pill px-4 py-2 fw-bold shadow-sm d-flex align-items-center justify-content-center">
                <i class="fas fa-file-excel me-2"></i> Exportar Excel
            </a>
            <a href="{{ route('admin.reportes.morosidad.descargar', request()->query()) }}" class="btn btn-stellar-danger px-4 py-2 shadow-sm d-flex align-items-center justify-content-center">
                <i class="fas fa-file-pdf me-2"></i> Descargar PDF
            </a>
        </div>
    </div>

<!-- 2. FILTRO POR RANGO DE FECHAS -->
    <div class="card border-0 shadow-sm rounded-4 mb-4 bg-light">
        <div class="card-body p-3 p-md-4">
            <form action="{{ route('admin.reportes.morosidad') }}" method="GET" class="row g-3 align-items-end">
                <div class="col-6 col-md-4">
                    <label class="uppercase-tracking mb-1 d-block">
                        <i class="fas fa-calendar-alt me-1"></i> Fecha Inicio
                    </label>
                    <input type="date" name="fecha_inicio" class="form-control" value="{{ request('fecha_inicio') }}">
                </div>

                <div class="col-6 col-md-4">
                    <label class="uppercase-tracking mb-1 d-block">
                        <i class="fas fa-calendar-check me-1"></i> Fecha Fin
                    </label>
                    <input type="date" name="fecha_fin" class="form-control" value="{{ request('fecha_fin') }}">
                </div>

                <div class="col-md-4 d-flex gap-2">
                    <button type="submit" class="btn btn-danger w-100 fw-bold">
                        <i class="fas fa-filter me-1"></i> Filtrar
                    </button>
                    @if(request('fecha_inicio') || request('fecha_fin'))
                        <a href="{{ route('admin.reportes.morosidad') }}" class="btn btn-outline-secondary" title="Limpiar filtros">
                            <i class="fas fa-sync-alt"></i>
                        </a>
                    @endif
                </div>
            </form>

            @if(request('fecha_inicio') || request('fecha_fin'))
                <div class="mt-3 small text-danger fw-semibold">
                    <i class="fas fa-info-circle me-1"></i>
                    Filtro aplicado:
                    @if(request('fecha_inicio')) desde <b>{{ \Carbon\Carbon::parse(request('fecha_inicio'))->format('d/m/Y') }}</b> @endif
                    @if(request('fecha_fin')) hasta <b>{{ \Carbon\Carbon::parse(request('fecha_fin'))->format('d/m/Y') }}</b> @endif
                </div>
            @endif
        </div>
    </div>

    <!-- 3. RESUMEN DE DEUDA -->
    <div class="row mb-4 g-3">
        <div class="col-12 col-md-6">
            <div class="card border-0 shadow-sm rounded-4 p-3 p-md-4 border-start border-5 border-danger">
                <h6 class="text-muted small fw-bold text-uppercase letter-spacing-1">Deuda Total Global (Según Filtro)</h6>
                <h2 class="fw-bold text-danger-stellar mb-0">Bs. {{ number_format($totalDeudaGlobal, 2) }}</h2>
            </div>
        </div>
    </div>

    <!-- 4. LISTADO CRONOLÓGICO -->
    @forelse($morosidadPorMes as $anio => $meses)
        <div class="gestion-divider mt-5 mb-3">
            <span class="bg-dark text-white px-3 py-1 rounded-pill small fw-bold">GESTIÓN {{ $anio }}</span>
        </div>
        
        @foreach($meses as $numMes => $cobros)
            <div class="card border-0 shadow-sm rounded-4 overflow-hidden mb-4">
                <!-- Header del Mes Responsivo -->
                <div class="card-header bg-white py-3 d-flex flex-wrap justify-content-between align-items-center border-bottom gap-2">
                    <h6 class="mb-0 fw-bold text-stellar-blue text-uppercase">
                        <i class="fas fa-calendar-day me-2"></i>{{ \Carbon\Carbon::create()->month($numMes)->translatedFormat('F') }}
                    </h6>
                    <span class="badge bg-danger-soft text-danger-stellar rounded-pill px-3 py-2">
                        Total Mes: Bs. {{ number_format($cobros->sum('monto'), 2) }}
                    </span>
                </div>

                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover mb-0 align-middle">
                            <thead class="bg-light text-muted view-style-cb8a8ef79f">
                                <tr>
                                    <th class="ps-4">CASA / DUEÑO</th>
                                    <th class="d-none d-md-table-cell">CONCEPTO</th>
                                    <th class="text-end pe-4">MONTO</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($cobros as $c)
                                <tr>
                                    <td class="ps-4">
                                        <div class="d-flex align-items-center">
                                            <div class="badge bg-blue-soft text-stellar-blue me-2">#{{ $c->casa }}</div>
                                            <div>
                                                <span class="fw-bold d-block text-dark small">{{ $c->propietario }}</span>
                                                <small class="text-muted d-md-none">{{ $c->concepto }}</small>
                                            </div>
                                        </div>
                                    </td>
                                    <td class="d-none d-md-table-cell">
                                        <span class="badge bg-light text-dark border fw-normal">{{ $c->concepto }}</span>
                                    </td>
                                    <td class="text-end pe-4">
                                        <span class="fw-bold text-danger-stellar">Bs. {{ number_format($c->monto, 2) }}</span>
                                    </td>
                                </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        @endforeach
    @empty
        <div class="card border-0 shadow-sm rounded-4 p-5 text-center text-muted">
            <i class="fas fa-check-circle fa-3x text-success mb-3 opacity-50"></i>
            <h5 class="fw-bold text-dark">Sin deudas pendientes</h5>
            <p class="mb-0 small">No se encontraron cobros pendientes para el año o rango de fechas seleccionado.</p>
        </div>
    @endforelse
</div>
@endsection