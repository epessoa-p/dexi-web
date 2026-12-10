<div class="container-fluid" style="max-width: 800px;">
    <div class="page-header">
        <div>
            <h1 class="mb-1">{{ $branch ? 'Editar consultorio' : 'Nuevo consultorio' }}</h1>
            <p class="text-muted mb-0">Configura la información operativa del consultorio o sede.</p>
        </div>
        <a href="{{ route('branches.index') }}" class="btn btn-outline-secondary"><i class="bi bi-arrow-left"></i> Volver</a>
    </div>
    @if($errors->any())
        <div class="alert alert-danger">@foreach($errors->all() as $error)<div>{{ $error }}</div>@endforeach</div>
    @endif
    <div class="card border-0 shadow-sm">
        <div class="card-body p-4">
            <form action="{{ $action }}" method="POST">
                @csrf
                @if($method !== 'POST') @method($method) @endif
                @include('admin.branches._fields', ['fromOld' => $errors->any()])
                <div class="d-flex gap-2 mt-3"><button class="btn btn-primary" type="submit">Guardar</button><a href="{{ route('branches.index') }}" class="btn btn-light border">Cancelar</a></div>
            </form>
        </div>
    </div>
</div>
