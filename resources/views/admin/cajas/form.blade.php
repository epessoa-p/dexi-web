<div class="container-fluid" style="max-width: 700px;">
    <div class="page-header">
        <div>
            <h1 class="mb-1">{{ $caja ? 'Editar caja' : 'Nueva caja' }}</h1>
            <p class="text-muted mb-0">{{ $caja ? 'Modifica los datos de la caja.' : 'Registra una nueva caja en la clínica.' }}</p>
        </div>
        <a href="{{ route('cajas.index') }}" class="btn btn-outline-secondary"><i class="bi bi-arrow-left"></i> Volver</a>
    </div>

    @if($errors->any())
        <div class="alert alert-danger alert-dismissible fade show d-flex gap-2 align-items-start" role="alert">
            <i class="bi bi-exclamation-triangle-fill mt-1 flex-shrink-0"></i>
            <div>
                <strong>Por favor corrige los siguientes errores:</strong>
                <ul class="mb-0 mt-1 ps-3">
                    @foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach
                </ul>
            </div>
            <button type="button" class="btn-close ms-auto" data-bs-dismiss="alert"></button>
        </div>
    @endif

    <form action="{{ $action }}" method="POST">
        @csrf
        @if($method !== 'POST') @method($method) @endif

        <div class="card border-0 shadow-sm mb-4">
            <div class="card-body p-4">
                <h6 class="fw-bold mb-3"><i class="bi bi-safe"></i> Datos de la caja</h6>
                @include('admin.cajas._fields', ['fromOld' => $errors->any()])
            </div>
        </div>

        <div class="d-flex gap-2">
            <button class="btn btn-primary px-4" type="submit">
                <i class="bi bi-save"></i> {{ $caja ? 'Guardar cambios' : 'Crear caja' }}
            </button>
            <a href="{{ route('cajas.index') }}" class="btn btn-light border">Cancelar</a>
        </div>
    </form>
</div>
