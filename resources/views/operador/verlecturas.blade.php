@extends('layouts.operador')

@push('styles')
<style>
    .text-stellar {
        color: #0e5cad;
    }
    .btn-stellar {
        background: linear-gradient(45deg, #0e5cad, #2b82d9);
        color: #fff;
        border: none;
        border-radius: 10px;
        font-weight: 600;
        transition: all 0.3s ease;
    }
    .btn-stellar:hover {
        color: #fff;
        transform: translateY(-2px);
        box-shadow: 0 5px 15px rgba(14, 92, 173, 0.3);
    }
    .stat-card {
        border: none;
        border-radius: 15px;
        background: #f8fafc;
        border-left: 4px solid #0e5cad;
        transition: transform 0.2s ease;
    }
    .stat-card.green { border-left-color: #198754; }
    .stat-card.cyan { border-left-color: #0dcaf0; }
    .stat-card.red { border-left-color: #dc3545; }
    .table thead th {
        background-color: #0e5cad;
        color: #fff;
        font-size: 0.78rem;
        text-transform: uppercase;
        letter-spacing: 0.5px;
        border: none;
        vertical-align: middle;
    }
    .table tbody td {
        vertical-align: middle;
        font-size: 0.9rem;
    }
    .badge-consumo {
        background: rgba(14, 92, 173, 0.12);
        color: #0e5cad;
        font-weight: 700;
        padding: 0.45em 0.75em;
        border-radius: 8px;
    }
    .modal-backdrop {
        z-index: 2040 !important;
    }
    .modal {
        z-index: 2050 !important;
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

<div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center mb-4 gap-3">
    <div>
        <h2 class="fw-bold text-stellar mb-1">
            <i class="fas fa-clipboard-list me-2"></i>Historial de Lecturas
        </h2>
        <p class="text-muted mb-0">Consulta y seguimiento de lecturas de medidores de agua registradas</p>
    </div>
</div>

<!-- RESUMEN RÁPIDO -->
<div class="row g-3 mb-4">
    <div class="col-6 col-lg-3">
        <div class="card stat-card p-3 shadow-sm">
            <span class="text-muted small fw-bold text-uppercase">Total Registros</span>
            <h4 class="fw-bold mb-0 mt-1 text-stellar">{{ $resumen->total_lecturas ?? 0 }}</h4>
        </div>
    </div>
    <div class="col-6 col-lg-3">
        <div class="card stat-card cyan p-3 shadow-sm">
            <span class="text-muted small fw-bold text-uppercase">Consumo Válido</span>
            <h4 class="fw-bold mb-0 mt-1 text-dark">{{ number_format($resumen->total_consumo ?? 0, 2) }} m³</h4>
        </div>
    </div>
    <div class="col-6 col-lg-3">
        <div class="card stat-card green p-3 shadow-sm">
            <span class="text-muted small fw-bold text-uppercase">Lecturas Válidas</span>
            <h4 class="fw-bold mb-0 mt-1 text-success">{{ $resumen->total_validas ?? 0 }}</h4>
        </div>
    </div>
    <div class="col-6 col-lg-3">
        <div class="card stat-card red p-3 shadow-sm">
            <span class="text-muted small fw-bold text-uppercase">Anuladas</span>
            <h4 class="fw-bold mb-0 mt-1 text-danger">{{ $resumen->total_anuladas ?? 0 }}</h4>
        </div>
    </div>
</div>

<!-- FILTROS DE BÚSQUEDA -->
<div class="card border-0 shadow-sm rounded-4 mb-4 bg-light">
    <div class="card-body p-3">
        <form action="{{ route('operador.lecturas.index') }}" method="GET" class="row g-2 align-items-end">
            <div class="col-md-4">
                <label class="form-label small fw-bold text-muted mb-1">Buscar Casa, Medidor o Calle</label>
                <div class="input-group">
                    <span class="input-group-text bg-white border-end-0"><i class="fas fa-search text-muted"></i></span>
                    <input type="text" name="buscar" class="form-control border-start-0"
                           placeholder="Ej: 45, MED-045, Las Rosas..."
                           value="{{ request('buscar') }}">
                </div>
            </div>

            <div class="col-6 col-md-2">
                <label class="form-label small fw-bold text-muted mb-1">Mes</label>
                <select name="mes" class="form-select">
                    <option value="">Todos</option>
                    @foreach($meses as $num => $nombre)
                        <option value="{{ $num }}" {{ request('mes') == $num ? 'selected' : '' }}>
                            {{ $nombre }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="col-6 col-md-2">
                <label class="form-label small fw-bold text-muted mb-1">Año</label>
                <select name="anio" class="form-select">
                    <option value="">Todos</option>
                    @for($y = date('Y'); $y >= 2023; $y--)
                        <option value="{{ $y }}" {{ request('anio') == $y ? 'selected' : '' }}>
                            {{ $y }}
                        </option>
                    @endfor
                </select>
            </div>

            <div class="col-md-2">
                <label class="form-label small fw-bold text-muted mb-1">Estado</label>
                <select name="estado" class="form-select">
                    <option value="">Todos</option>
                    <option value="Valida" {{ request('estado') == 'Valida' ? 'selected' : '' }}>Válida</option>
                    <option value="Anulada" {{ request('estado') == 'Anulada' ? 'selected' : '' }}>Anulada</option>
                </select>
            </div>

            <div class="col-md-2 d-flex gap-2">
                <button type="submit" class="btn btn-primary w-100 fw-semibold">
                    <i class="fas fa-filter me-1"></i>Filtrar
                </button>
                <a href="{{ route('operador.lecturas.index') }}" class="btn btn-outline-secondary" title="Limpiar filtros">
                    <i class="fas fa-sync-alt"></i>
                </a>
            </div>
        </form>
    </div>
</div>

<!-- TABLA DE LECTURAS -->
<div class="table-responsive rounded-4 shadow-sm">
    <table class="table table-hover align-middle mb-0 bg-white">
        <thead>
            <tr>
                <th class="ps-3">#</th>
                <th>Vivienda / Medidor</th>
                <th>Periodo</th>
                <th class="text-end">Lec. Anterior</th>
                <th class="text-end">Lec. Actual</th>
                <th class="text-center">Consumo</th>
                <th>Estado Lectura</th>
                <th>Cobro Agua</th>
                <th>Fecha Registro</th>
                <th class="text-center pe-3">Detalle</th>
            </tr>
        </thead>
        <tbody>
            @forelse($lecturas as $lectura)
                <tr>
                    <td class="ps-3 fw-bold text-muted">{{ $lectura->id_lectura }}</td>
                    <td>
                        <div class="fw-bold text-dark">
                            Casa #{{ $lectura->nro_casa }}
                            <span class="badge bg-light text-secondary border ms-1">{{ $lectura->nro_lote }}</span>
                        </div>
                        <small class="text-muted d-block">
                            <i class="fas fa-tachometer-alt me-1 text-stellar"></i>{{ $lectura->nro_medidor }} &bull; {{ $lectura->calle }}
                        </small>
                    </td>
                    <td>
                        <span class="fw-semibold">{{ $meses[$lectura->periodo_mes] ?? $lectura->periodo_mes }}</span>
                        <span class="text-muted">{{ $lectura->periodo_anio }}</span>
                    </td>
                    <td class="text-end text-muted">{{ number_format($lectura->lectura_anterior, 2) }} m³</td>
                    <td class="text-end fw-semibold">{{ number_format($lectura->lectura_actual, 2) }} m³</td>
                    <td class="text-center">
                        <span class="badge-consumo">{{ number_format($lectura->consumo_m3, 2) }} m³</span>
                    </td>
                    <td>
                        @if($lectura->estado_lectura === 'Valida')
                            <span class="badge bg-success-subtle text-success border border-success-subtle px-2 py-1">
                                <i class="fas fa-check-circle me-1"></i>Válida
                            </span>
                        @else
                            <span class="badge bg-danger-subtle text-danger border border-danger-subtle px-2 py-1">
                                <i class="fas fa-ban me-1"></i>Anulada
                            </span>
                        @endif
                    </td>
                    <td>
                        @if($lectura->estado_pago)
                            @php
                                $colorPago = match($lectura->estado_pago) {
                                    'Pagado' => 'success',
                                    'Pendiente' => 'warning',
                                    'Anulado' => 'danger',
                                    default => 'secondary'
                                };
                            @endphp
                            <span class="badge bg-{{ $colorPago }}">{{ $lectura->estado_pago }}</span>
                            <small class="d-block text-muted fw-semibold">
                                Bs. {{ number_format($lectura->total_pagar, 2) }}
                            </small>
                        @else
                            <span class="text-muted small">Sin aviso</span>
                        @endif
                    </td>
                    <td>
                        <small class="d-block fw-semibold">
                            {{ \Carbon\Carbon::parse($lectura->fecha_registro)->format('d/m/Y') }}
                        </small>
                        <small class="text-muted">
                            {{ \Carbon\Carbon::parse($lectura->fecha_registro)->format('H:i') }}
                        </small>
                    </td>
                    <td class="text-center pe-3">
                        <button type="button"
                                class="btn btn-sm btn-outline-primary rounded-pill px-3 btn-ver-detalle"
                                data-bs-toggle="modal"
                                data-bs-target="#modalDetalleLectura"
                                data-id="{{ $lectura->id_lectura }}"
                                data-casa="Casa #{{ $lectura->nro_casa }} ({{ $lectura->nro_lote }}) - {{ $lectura->calle }}"
                                data-medidor="{{ $lectura->nro_medidor }}"
                                data-tipo="{{ $lectura->tipo_vivienda }}"
                                data-propietario="{{ $lectura->propietario_nombre ?? 'Sin propietario asignado' }}"
                                data-operador="{{ $lectura->operador_nombre }}"
                                data-periodo="{{ ($meses[$lectura->periodo_mes] ?? $lectura->periodo_mes) . ' ' . $lectura->periodo_anio }}"
                                data-anterior="{{ number_format($lectura->lectura_anterior, 2) }}"
                                data-actual="{{ number_format($lectura->lectura_actual, 2) }}"
                                data-consumo="{{ number_format($lectura->consumo_m3, 2) }}"
                                data-estado="{{ $lectura->estado_lectura }}"
                                data-registro="{{ \Carbon\Carbon::parse($lectura->fecha_registro)->format('d/m/Y H:i') }}"
                                data-anulacion="{{ $lectura->fecha_anulacion ? \Carbon\Carbon::parse($lectura->fecha_anulacion)->format('d/m/Y H:i') : 'No aplica' }}"
                                data-pago-estado="{{ $lectura->estado_pago ?? 'No generado' }}"
                                data-pago-total="{{ $lectura->total_pagar ? 'Bs. ' . number_format($lectura->total_pagar, 2) : '-' }}">
                            <i class="fas fa-eye"></i>
                        </button>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="10" class="text-center py-5 text-muted">
                        <i class="fas fa-faucet-drip fa-3x mb-3 opacity-25"></i>
                        <p class="mb-0 fw-semibold">No se encontraron lecturas registradas con los filtros aplicados.</p>
                    </td>
                </tr>
            @endforelse
        </tbody>
    </table>
</div>

<!-- PAGINACIÓN -->
<div class="d-flex justify-content-between align-items-center mt-4 flex-wrap gap-2">
    <small class="text-muted">
        Mostrando {{ $lecturas->firstItem() ?? 0 }} a {{ $lecturas->lastItem() ?? 0 }} de {{ $lecturas->total() }} lecturas
    </small>
    <div>
        {{ $lecturas->withQueryString()->links() }}
    </div>
</div>

<!-- MODAL DETALLE DE LECTURA -->
<div class="modal fade" id="modalDetalleLectura" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content border-0 shadow rounded-4">
            <div class="modal-header text-white rounded-top-4" style="background: #0e5cad;">
                <h5 class="modal-title fw-bold">
                    <i class="fas fa-tint me-2"></i>Detalle de Lectura #<span id="m-id"></span>
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>
            <div class="modal-body p-4">
                <ul class="list-group list-group-flush">
                    <li class="list-group-item d-flex justify-content-between px-0">
                        <span class="text-muted">Vivienda:</span>
                        <strong id="m-casa" class="text-end"></strong>
                    </li>
                    <li class="list-group-item d-flex justify-content-between px-0">
                        <span class="text-muted">Medidor / Tipo:</span>
                        <span><strong id="m-medidor"></strong> (<span id="m-tipo"></span>)</span>
                    </li>
                    <li class="list-group-item d-flex justify-content-between px-0">
                        <span class="text-muted">Propietario:</span>
                        <strong id="m-propietario"></strong>
                    </li>
                    <li class="list-group-item d-flex justify-content-between px-0">
                        <span class="text-muted">Periodo:</span>
                        <strong id="m-periodo"></strong>
                    </li>
                    <li class="list-group-item d-flex justify-content-between px-0">
                        <span class="text-muted">Lectura Anterior / Actual:</span>
                        <strong><span id="m-anterior"></span> m³ → <span id="m-actual"></span> m³</strong>
                    </li>
                    <li class="list-group-item d-flex justify-content-between px-0">
                        <span class="text-muted">Consumo Total:</span>
                        <span class="badge-consumo"><span id="m-consumo"></span> m³</span>
                    </li>
                    <li class="list-group-item d-flex justify-content-between px-0">
                        <span class="text-muted">Operador que registró:</span>
                        <strong id="m-operador"></strong>
                    </li>
                    <li class="list-group-item d-flex justify-content-between px-0">
                        <span class="text-muted">Fecha de Registro:</span>
                        <span id="m-registro"></span>
                    </li>
                    <li class="list-group-item d-flex justify-content-between px-0">
                        <span class="text-muted">Estado de Lectura:</span>
                        <strong id="m-estado"></strong>
                    </li>
                    <li class="list-group-item d-flex justify-content-between px-0" id="row-anulacion">
                        <span class="text-muted">Fecha Anulación:</span>
                        <span id="m-anulacion" class="text-danger"></span>
                    </li>
                    <li class="list-group-item d-flex justify-content-between px-0">
                        <span class="text-muted">Aviso de Cobro (Agua):</span>
                        <span><strong id="m-pago-estado"></strong> (<span id="m-pago-total"></span>)</span>
                    </li>
                </ul>
            </div>
            <div class="modal-footer border-0">
                <button type="button" class="btn btn-secondary rounded-pill px-4" data-bs-dismiss="modal">Cerrar</button>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
    $(document).ready(function () {
        // Mover el modal al body para evitar el bloqueo del fondo plomo por el backdrop-filter
        $('#modalDetalleLectura').appendTo('body');

        $('.btn-ver-detalle').on('click', function () {
            const btn = $(this);
            $('#m-id').text(btn.data('id'));
            $('#m-casa').text(btn.data('casa'));
            $('#m-medidor').text(btn.data('medidor'));
            $('#m-tipo').text(btn.data('tipo'));
            $('#m-propietario').text(btn.data('propietario'));
            $('#m-periodo').text(btn.data('periodo'));
            $('#m-anterior').text(btn.data('anterior'));
            $('#m-actual').text(btn.data('actual'));
            $('#m-consumo').text(btn.data('consumo'));
            $('#m-operador').text(btn.data('operador'));
            $('#m-registro').text(btn.data('registro'));
            $('#m-estado').text(btn.data('estado'));
            $('#m-anulacion').text(btn.data('anulacion'));
            $('#m-pago-estado').text(btn.data('pago-estado'));
            $('#m-pago-total').text(btn.data('pago-total'));

            if (btn.data('estado') === 'Anulada') {
                $('#row-anulacion').show();
            } else {
                $('#row-anulacion').hide();
            }
        });
    });
</script>
@endpush