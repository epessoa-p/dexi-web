{{--
    Campos de una caja (página o modal). $caja (null = nueva), $branches,
    $fromOld (true = mostrar lo que se envió, tras un error), $p (prefijo de ids).
--}}
@php
    $p ??= 'caja';
    $val = fn (string $f, $d = null) => $fromOld ? old($f, $d) : ($caja?->{$f} ?? $d);
    $bad = fn (string $f) => $fromOld && $errors->has($f) ? 'is-invalid' : '';
    $active = $fromOld ? (bool) old('active') : (bool) ($caja?->active ?? true);
@endphp
<div class="row g-3">
    <div class="col-md-8">
        <label class="form-label" for="{{ $p }}-name">Nombre <span class="text-danger">*</span></label>
        <input type="text" id="{{ $p }}-name" name="name" class="form-control {{ $bad('name') }}" value="{{ $val('name') }}" required maxlength="255" placeholder="Ej: Caja Principal">
    </div>
    <div class="col-md-4">
        <label class="form-label" for="{{ $p }}-code">Código</label>
        <input type="text" id="{{ $p }}-code" name="code" class="form-control {{ $bad('code') }}" value="{{ $val('code') }}" placeholder="Ej: CX-01">
    </div>
    <div class="col-12">
        <label class="form-label" for="{{ $p }}-branch">Consultorio</label>
        <select id="{{ $p }}-branch" name="branch_id" class="form-select {{ $bad('branch_id') }}">
            <option value="">Sin consultorio asignado</option>
            @foreach($branches as $branch)
                <option value="{{ $branch->id }}" @selected((string) $val('branch_id') === (string) $branch->id)>{{ $branch->name }}</option>
            @endforeach
        </select>
    </div>
    <div class="col-12">
        <label class="form-label" for="{{ $p }}-description">Descripción</label>
        <textarea id="{{ $p }}-description" name="description" rows="2" class="form-control" placeholder="Descripción opcional de la caja…">{{ $val('description') }}</textarea>
    </div>
    <div class="col-12">
        <div class="form-check form-switch">
            <input class="form-check-input" type="checkbox" id="{{ $p }}-active" name="active" value="1" @checked($active)>
            <label class="form-check-label" for="{{ $p }}-active">Caja activa</label>
        </div>
    </div>
</div>
