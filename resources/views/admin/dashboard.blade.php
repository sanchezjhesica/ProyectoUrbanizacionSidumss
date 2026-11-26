@extends('layouts.admin')

@push('styles')
    <style>
    :root {
        --stellar-blue: #0e5cad;
        --stellar-button: linear-gradient(45deg, #22349e 0%, #8183e6 100%);
        --stellar-grad: linear-gradient(45deg, #79f1a4 15%, #0e5cad 85%);
    }

    /* CARDS DE FINANZAS */
    .finance-card { transition: transform 0.3s ease; }
    .finance-card:hover { transform: translateY(-5px); }

    .icon-circle {
        width: 50px; height: 50px;
        border-radius: 50%;
        display: flex; align-items: center; justify-content: center;
        font-size: 1.2rem;
    }

    .bg-success-soft { background-color: rgba(40, 167, 69, 0.1); }
    .bg-danger-soft { background-color: rgba(220, 53, 69, 0.1); }
    .bg-blue-soft { background-color: rgba(14, 92, 173, 0.1); }

    .border-stellar-blue { border-bottom-color: var(--stellar-blue) !important; }

    /* CARRUSEL */
    .img-carousel-hero { height: 350px; object-fit: cover; }
    .custom-caption {
        background: rgba(0, 0, 0, 0.5);
        backdrop-filter: blur(8px);
        width: 100%; left: 0; bottom: 0; padding: 20px 40px; text-align: left;
    }

    /* FORMULARIO Y TABLA */
    .form-label-stellar { font-size: 0.7rem; text-transform: uppercase; font-weight: 700; color: #888; margin-bottom: 5px; }
    .form-stellar { border-radius: 10px; border: 1px solid #eee; padding: 10px 15px; }
    .form-stellar:focus { border-color: var(--stellar-blue); box-shadow: 0 0 0 0.25rem rgba(14, 92, 173, 0.1); }

    .btn-stellar-blue {
        background: var(--stellar-button); color: white !important; border: none; border-radius: 50px; transition: 0.3s;
        text-transform: uppercase; letter-spacing: 1px; font-size: 0.8rem; padding: 12px;
    }
    .btn-stellar-blue:hover { transform: translateY(-2px); box-shadow: 0 8px 20px rgba(34, 52, 158, 0.3); }

    .icon-header-blue { width: 35px; height: 35px; background: rgba(14, 92, 173, 0.1); color: var(--stellar-blue); border-radius: 8px; display: flex; align-items: center; justify-content: center; }
    .uppercase-tracking { font-size: 0.65rem; text-transform: uppercase; letter-spacing: 1.2px; font-weight: 700; color: #888; }
    .letter-spacing-1 { letter-spacing: 1px; }

    @media (max-width: 768px) {
        .img-carousel-hero { height: 200px; }
    }

    .view-style-dbc8d1cddf { font-size: 0.72rem !important; }
</style>
@endpush

@section('content')
<div class="dashboard-stellar">
    <!-- 1. ENCABEZADO -->
    <div class="d-flex justify-content-between align-items-center mb-4 border-bottom pb-3">
        <div>
            <h2 class="text-stellar-blue fw-bold mb-0"><i class="fas fa-tachometer-alt me-2"></i> Panel de Control</h2>
            <p class="text-muted mb-0">Resumen general de la URBANIZACIÓN SIDUMSS NORTE A</p>
        </div>
        <div class="d-none d-md-block">
            <span class="badge bg-blue-soft text-stellar-blue p-2 px-3 rounded-pill fw-bold">
                <i class="far fa-calendar-alt me-1"></i> {{ date('d/m/Y') }}
            </span>
        </div>
    </div>

    <!-- ALERTAS DE ÉXITO / ERROR -->
    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show rounded-4 shadow-sm border-0 mb-4" role="alert">
            <i class="fas fa-check-circle me-2"></i> {{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Cerrar"></button>
        </div>
    @endif

    @if(session('error'))
        <div class="alert alert-danger alert-dismissible fade show rounded-4 shadow-sm border-0 mb-4" role="alert">
            <i class="fas fa-exclamation-triangle me-2"></i> {{ session('error') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Cerrar"></button>
        </div>
    @endif

    <!-- 2. CARRUSEL DE IMÁGENES -->
    <div class="row mb-5">
        <div class="col-12">
            <div class="card border-0 shadow-sm rounded-4 overflow-hidden bg-white">
                <div id="carouselUrbanizacion" class="carousel slide" data-bs-ride="carousel">
                    <div class="carousel-indicators">
                        <button type="button" data-bs-target="#carouselUrbanizacion" data-bs-slide-to="0" class="active"></button>
                        <button type="button" data-bs-target="#carouselUrbanizacion" data-bs-slide-to="1"></button>
                        <button type="button" data-bs-target="#carouselUrbanizacion" data-bs-slide-to="2"></button>
                    </div>
                    <div class="carousel-inner">
                        <div class="carousel-item active">
                            <img src="{{ asset('img/img1.jpeg') }}" class="d-block w-100 img-carousel-hero" alt="Imagen 1">
                            <div class="carousel-caption custom-caption">
                                <h4 class="fw-bold mb-0">SIDUMSS NORTE A</h4>
                            </div>
                        </div>
                        <div class="carousel-item">
                            <img src="{{ asset('img/img2.jpeg') }}" class="d-block w-100 img-carousel-hero" alt="Imagen 2">
                        </div>
                        <div class="carousel-item">
                            <img src="{{ asset('img/img3.jpeg') }}" class="d-block w-100 img-carousel-hero" alt="Imagen 3">
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- 3. SECCIÓN DE FINANZAS -->
    <div class="row g-4 mb-5">
        <!-- Ingresos del Mes -->
        <div class="col-md-4">
            <div class="card border-0 shadow-sm rounded-4 border-bottom border-success border-5 h-100 finance-card">
                <div class="card-body p-4 text-center">
                    <div class="icon-circle bg-success-soft text-success mb-3 mx-auto">
                        <i class="fas fa-arrow-up"></i>
                    </div>
                    <h6 class="text-uppercase small fw-bold text-muted letter-spacing-1">
                        Ingresos de {{ now()->translatedFormat('F') }}
                    </h6>
                    <h3 class="fw-bold text-dark mb-0">Bs. {{ number_format($ingresos, 2) }}</h3>

                    @if(($ingresosReservas ?? 0) > 0)
                        <small class="text-success fw-bold d-block mt-1 view-style-dbc8d1cddf">
                            <i class="fas fa-check-circle"></i> Inc. Bs. {{ number_format($ingresosReservas, 2) }} por áreas recreativas
                        </small>
                    @endif
                </div>
            </div>
        </div>

        <!-- Egresos del Mes -->
        <div class="col-md-4">
            <div class="card border-0 shadow-sm rounded-4 border-bottom border-danger border-5 h-100 finance-card">
                <div class="card-body p-4 text-center">
                    <div class="icon-circle bg-danger-soft text-danger mb-3 mx-auto">
                        <i class="fas fa-arrow-down"></i>
                    </div>
                    <h6 class="text-uppercase small fw-bold text-muted letter-spacing-1">
                        Egresos de {{ now()->translatedFormat('F') }}
                    </h6>
                    <h3 class="fw-bold text-dark mb-0">Bs. {{ number_format($egresos, 2) }}</h3>
                </div>
            </div>
        </div>

        <!-- Saldo Real Disponible en Caja (con saldo arrastrado) -->
        <div class="col-md-4">
            <div class="card border-0 shadow-sm rounded-4 border-bottom border-stellar-blue border-5 h-100 finance-card">
                <div class="card-body p-4 text-center">
                    <div class="icon-circle bg-blue-soft text-stellar-blue mb-3 mx-auto">
                        <i class="fas fa-wallet"></i>
                    </div>
                    <h6 class="text-uppercase small fw-bold text-muted letter-spacing-1">Saldo Disponible en Caja</h6>
                    <h3 class="fw-bold text-dark mb-0">Bs. {{ number_format($saldo, 2) }}</h3>
                    <small class="text-muted d-block mt-1 view-style-dbc8d1cddf">
                        Saldo anterior: <b>Bs. {{ number_format($saldoAnterior ?? 0, 2) }}</b> &bull;
                        Mes: <b class="{{ ($balanceMes ?? 0) >= 0 ? 'text-success' : 'text-danger' }}">Bs. {{ number_format($balanceMes ?? 0, 2) }}</b>
                    </small>
                </div>
            </div>
        </div>
    </div>

    <!-- 4. GESTIÓN DE EGRESOS -->
    <div class="row g-4">
        <!-- Formulario -->
        <div class="col-lg-5">
            <div class="card border-0 shadow-sm rounded-4">
                <div class="card-header bg-white py-3 border-bottom d-flex align-items-center">
                    <div class="icon-header-blue me-2"><i class="fas fa-plus"></i></div>
                    <h5 class="mb-0 text-stellar-blue fw-bold">Nuevo Gasto</h5>
                </div>
                <div class="card-body p-4">
                    <form action="{{ route('admin.egresos.store') }}" method="POST">
                        @csrf
                        <div class="mb-3">
                            <label class="form-label-stellar">Concepto</label>
                            <input type="text" name="descripcion"
                                   class="form-control form-stellar @error('descripcion') is-invalid @enderror"
                                   placeholder="Descripción del gasto"
                                   value="{{ old('descripcion') }}" required>
                            @error('descripcion')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                        <div class="row g-2 mb-3">
                            <div class="col-6">
                                <label class="form-label-stellar">Monto (Bs.)</label>
                                <input type="number" step="0.01" min="0.01"
                                       max="{{ max(0, round($saldo, 2)) }}"
                                       name="monto"
                                       class="form-control form-stellar @error('monto') is-invalid @enderror"
                                       value="{{ old('monto') }}" required>
                                @error('monto')
                                    <div class="invalid-feedback d-block">{{ $message }}</div>
                                @enderror
                                <small class="text-muted d-block mt-1" style="font-size: 0.72rem;">
                                    Máx. disponible: <b>Bs. {{ number_format(max(0, $saldo), 2) }}</b>
                                </small>
                            </div>
                            <div class="col-6">
                                <label class="form-label-stellar">Fecha</label>
                                <input type="date" name="fecha_egreso"
                                       class="form-control form-stellar @error('fecha_egreso') is-invalid @enderror"
                                       value="{{ old('fecha_egreso', date('Y-m-d')) }}" required>
                            </div>
                        </div>
                        <div class="mb-4">
                            <label class="form-label-stellar">Categoría</label>
                            <select name="categoria" class="form-select form-stellar">
                                <option value="Sueldos" {{ old('categoria') == 'Sueldos' ? 'selected' : '' }}>Sueldos</option>
                                <option value="Mantenimiento" {{ old('categoria') == 'Mantenimiento' ? 'selected' : '' }}>Mantenimiento</option>
                                <option value="Servicios Publicos" {{ old('categoria') == 'Servicios Publicos' ? 'selected' : '' }}>Servicios Públicos</option>
                                <option value="Otros" {{ old('categoria') == 'Otros' ? 'selected' : '' }}>Otros</option>
                            </select>
                        </div>

                        @if($saldo <= 0)
                            <div class="alert alert-warning py-2 small rounded-3 mb-3">
                                <i class="fas fa-info-circle me-1"></i> No hay saldo disponible para registrar gastos.
                            </div>
                        @endif

                        <button type="submit" class="btn btn-stellar-blue w-100 py-2 fw-bold" {{ $saldo <= 0 ? 'disabled' : '' }}>
                            GUARDAR GASTO
                        </button>
                    </form>
                </div>
            </div>
        </div>

        <!-- Tabla -->
        <div class="col-lg-7">
            <div class="card border-0 shadow-sm rounded-4 h-100 overflow-hidden">
                <div class="card-header bg-white py-3 border-bottom d-flex justify-content-between align-items-center">
                    <h5 class="mb-0 fw-bold text-dark"><i class="fas fa-history me-2"></i> Egresos de {{ now()->translatedFormat('F') }}</h5>
                </div>
                <div class="card-body p-0">
                    <table class="table table-hover mb-0 align-middle">
                        <thead class="bg-light">
                            <tr>
                                <th class="ps-4 py-3 uppercase-tracking">Fecha</th>
                                <th class="py-3 uppercase-tracking">Concepto</th>
                                <th class="text-end pe-4 py-3 uppercase-tracking">Monto</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($ultimosEgresos as $eg)
                            <tr>
                                <td class="ps-4 small text-muted">{{ \Carbon\Carbon::parse($eg->fecha_egreso)->format('d/m/y') }}</td>
                                <td class="fw-bold text-dark">{{ $eg->descripcion }}</td>
                                <td class="text-end pe-4 text-danger fw-bold">Bs. {{ number_format($eg->monto, 2) }}</td>
                            </tr>
                            @empty
                            <tr>
                                <td colspan="3" class="text-center py-4 text-muted small">Sin egresos registrados en este mes.</td>
                            </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection