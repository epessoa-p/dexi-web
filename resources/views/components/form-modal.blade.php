{{--
    Formulario corto en un modal, en lugar de una página aparte.

    <x-form-modal id="newCaja" title="Nueva caja" :action="route('cajas.store')">
        …campos…
    </x-form-modal>

    Si el envío falla (validación), el controlador vuelve a la misma página y el
    modal se abre solo con lo escrito y los errores (campo oculto `_modal` +
    data-reopen, que maneja public/js/dexi-select.js). En los campos, use
    `$errors` y `old()` solo cuando `old('_modal')` sea este id.
--}}
@props(['id', 'title', 'action', 'method' => 'POST', 'submit' => 'Guardar', 'icon' => null, 'size' => null])
@php $reopen = $errors->any() && old('_modal') === $id; @endphp
<div class="modal fade" id="{{ $id }}" tabindex="-1" aria-labelledby="{{ $id }}-title" aria-hidden="true" @if($reopen) data-reopen @endif>
    <div class="modal-dialog modal-dialog-centered {{ $size }}">
        <form class="modal-content" method="POST" action="{{ $action }}">
            @csrf
            @if(strtoupper($method) !== 'POST') @method($method) @endif
            <input type="hidden" name="_modal" value="{{ $id }}">
            <div class="modal-header">
                <h5 class="modal-title" id="{{ $id }}-title">@if($icon)<i class="bi {{ $icon }}"></i> @endif{{ $title }}</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>
            <div class="modal-body">
                @if($reopen)
                    <div class="alert alert-danger py-2 small d-flex gap-2" role="alert">
                        <i class="bi bi-exclamation-triangle-fill mt-1"></i>
                        <div>@foreach($errors->all() as $error)<div>{{ $error }}</div>@endforeach</div>
                    </div>
                @endif
                {{ $slot }}
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light border" data-bs-dismiss="modal">Cancelar</button>
                <button type="submit" class="btn btn-primary"><i class="bi bi-check-lg"></i> {{ $submit }}</button>
            </div>
        </form>
    </div>
</div>
