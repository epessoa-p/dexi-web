{{-- Campos de una novedad. Variables: $u (o null), $modal, $fromOld, $val, $modules, $icons. --}}
@php $err = fn (string $f) => $fromOld && $errors->has($f) ? 'is-invalid' : ''; @endphp
<div class="row g-3">
    <div class="col-12">
        <label class="form-label" for="{{ $modal }}-title">Título <span class="text-danger">*</span></label>
        <input type="text" name="title" id="{{ $modal }}-title" class="form-control {{ $err('title') }}" maxlength="160" required
               value="{{ $val('title') }}" placeholder="Ej.: Nuevo: manual de usuario">
    </div>
    <div class="col-12">
        <label class="form-label" for="{{ $modal }}-body">Detalle</label>
        <textarea name="body" id="{{ $modal }}-body" rows="4" class="form-control {{ $err('body') }}" maxlength="2000"
                  placeholder="Qué cambió, dónde encontrarlo y para qué sirve.">{{ $val('body') }}</textarea>
    </div>
    <div class="col-md-6">
        <label class="form-label" for="{{ $modal }}-icon">Ícono</label>
        <select name="icon" id="{{ $modal }}-icon" class="form-select {{ $err('icon') }}">
            @foreach($icons as $icon => $label)
                <option value="{{ $icon }}" @selected($val('icon', 'bi-stars') === $icon)>{{ $label }}</option>
            @endforeach
        </select>
    </div>
    <div class="col-md-6">
        <label class="form-label" for="{{ $modal }}-module">Para</label>
        <select name="module" id="{{ $modal }}-module" class="form-select {{ $err('module') }}">
            <option value="">Todas las clínicas</option>
            @foreach($modules as $key => $label)
                <option value="{{ $key }}" @selected($val('module') === $key)>Con el módulo «{{ $label }}»</option>
            @endforeach
        </select>
    </div>
    <div class="col-12">
        <div class="form-check form-switch">
            <input type="hidden" name="publish" value="0">
            <input class="form-check-input" type="checkbox" role="switch" name="publish" value="1" id="{{ $modal }}-publish"
                   @checked($fromOld ? old('publish') : ($u ? ! $u->isDraft() : true))>
            <label class="form-check-label" for="{{ $modal }}-publish">Publicar ahora <small class="text-muted">(sin marcar queda como borrador y no se ve en la campana)</small></label>
        </div>
    </div>
</div>
