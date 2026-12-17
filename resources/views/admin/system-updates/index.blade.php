@extends('layouts.app')

@section('title', 'Novedades de Dexi')

@section('page')
@php
    // Campos del formulario (alta y edición comparten el mismo parcial en línea).
    $fields = function (?\App\Models\SystemUpdate $u, string $modal) use ($modules, $icons) {
        $fromOld = old('_modal') === $modal;
        $val = fn (string $field, $default = null) => $fromOld ? old($field, $default) : ($u?->{$field} ?? $default);
        return compact('u', 'modal', 'fromOld', 'val', 'modules', 'icons');
    };
@endphp
<div class="container-fluid" style="max-width: 1100px;">
    <div class="page-header">
        <div>
            <h1><i class="bi bi-megaphone"></i> Novedades de Dexi</h1>
            <p class="page-subtitle">Lo que publiques aquí aparece en la campana de todas las clínicas (o solo de las que tienen el módulo elegido). También pueden llegar por script SQL en cada actualización.</p>
        </div>
        <div class="page-actions">
            <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#newUpdate"><i class="bi bi-plus-lg"></i> Nueva novedad</button>
        </div>
    </div>

    <div class="card">
        <div class="table-responsive">
            <table class="table table-hover align-middle table-stack mb-0">
                <thead><tr><th class="ps-3">Novedad</th><th>Para</th><th>Estado</th><th class="text-end pe-3"></th></tr></thead>
                <tbody>
                    @forelse($updates as $update)
                        <tr>
                            <td class="ps-3 stack-full">
                                <div class="d-flex gap-2 align-items-start">
                                    <span class="bell-icon bell-icon-brand flex-shrink-0"><i class="bi {{ $update->icon }}"></i></span>
                                    <div class="min-w-0">
                                        <div class="fw-semibold">{{ $update->title }}</div>
                                        @if($update->body)<small class="text-muted d-block text-truncate" style="max-width: 520px">{{ $update->body }}</small>@endif
                                        <small class="text-muted"><code>{{ $update->slug }}</code>@if($update->author) · {{ $update->author->name }}@endif</small>
                                    </div>
                                </div>
                            </td>
                            <td class="small" data-label="Para">{{ $update->module ? ($modules[$update->module] ?? $update->module) : 'Todas las clínicas' }}</td>
                            <td data-label="Estado">
                                @if($update->isDraft())
                                    <span class="badge bg-secondary">Borrador</span>
                                @else
                                    <span class="badge bg-success-subtle text-success-emphasis">Publicada</span>
                                    <small class="text-muted d-block">{{ $update->published_at->format('d/m/Y H:i') }}</small>
                                @endif
                            </td>
                            <td class="text-end pe-3 text-nowrap">
                                <button type="button" class="btn btn-sm btn-light" title="Editar" data-bs-toggle="modal" data-bs-target="#editUpdate{{ $update->id }}"><i class="bi bi-pencil"></i></button>
                                <form action="{{ route('system-updates.destroy', $update) }}" method="POST" class="d-inline" onsubmit="return confirm('¿Eliminar esta novedad? Deja de verse en la campana.')">
                                    @csrf @method('DELETE')
                                    <button class="btn btn-sm btn-light text-danger" title="Eliminar"><i class="bi bi-trash"></i></button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="stack-full">
                            <div class="empty-state">
                                <div class="empty-icon"><i class="bi bi-megaphone"></i></div>
                                <h5 class="mb-1">Todavía no hay novedades</h5>
                                <p class="small mb-3">Cuéntales a las clínicas lo nuevo de Dexi.</p>
                                <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#newUpdate"><i class="bi bi-plus-lg"></i> Nueva novedad</button>
                            </div>
                        </td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    {{ $updates->links() }}

    <x-form-modal id="newUpdate" title="Nueva novedad" icon="bi-megaphone" :action="route('system-updates.store')" submit="Guardar" size="modal-lg">
        @include('admin.system-updates._fields', $fields(null, 'newUpdate'))
    </x-form-modal>
    @foreach($updates as $update)
        <x-form-modal :id="'editUpdate'.$update->id" title="Editar novedad" icon="bi-megaphone" :action="route('system-updates.update', $update)" method="PUT" submit="Guardar cambios" size="modal-lg">
            @include('admin.system-updates._fields', $fields($update, 'editUpdate'.$update->id))
        </x-form-modal>
    @endforeach
</div>
@endsection
