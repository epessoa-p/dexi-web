@php $s = $supplier; @endphp
<div class="container-fluid" style="max-width: 900px;">
    <div class="page-header">
        <h1 class="mb-0">{{ $s ? 'Editar proveedor' : 'Nuevo proveedor' }}</h1>
        <a href="{{ $s ? route('suppliers.show', $s) : route('suppliers.index') }}" class="btn btn-outline-secondary"><i class="bi bi-arrow-left"></i> Volver</a>
    </div>

    <form action="{{ $action }}" method="POST" class="card border-0 shadow-sm">
        @csrf
        @if($method !== 'POST') @method($method) @endif
        @if(request('return') || old('return'))<input type="hidden" name="return" value="{{ request('return', old('return')) }}">@endif
        <div class="card-body p-4">
            @if($errors->any())
                <div class="alert alert-danger">@foreach($errors->all() as $error)<div>{{ $error }}</div>@endforeach</div>
            @endif
            @include('admin.suppliers._fields', ['fromOld' => $errors->any()])
            <div class="d-flex gap-2 mt-3">
                <button class="btn btn-primary" type="submit"><i class="bi bi-check-lg"></i> Guardar</button>
                <a href="{{ $s ? route('suppliers.show', $s) : route('suppliers.index') }}" class="btn btn-light border">Cancelar</a>
            </div>
        </div>
    </form>
</div>
