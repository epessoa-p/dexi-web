{{--
    Campos de un consultorio (página o modal). $branch (null = nuevo), $companies,
    $fromOld (true = mostrar lo que se envió, tras un error), $p (prefijo de ids).
--}}
@php
    $p ??= 'branch';
    $val = fn (string $f, $d = null) => $fromOld ? old($f, $d) : ($branch?->{$f} ?? $d);
    $bad = fn (string $f) => $fromOld && $errors->has($f) ? 'is-invalid' : '';
    $active = $fromOld ? (bool) old('active') : (bool) ($branch?->active ?? true);
@endphp
<div class="row g-3">
    @if($companies->count() > 1)
        <div class="col-12">
            <label class="form-label" for="{{ $p }}-company">Clínica</label>
            <select data-search id="{{ $p }}-company" name="company_id" class="form-select {{ $bad('company_id') }}">
                @foreach($companies as $company)
                    <option value="{{ $company->id }}" @selected((string) $val('company_id') === (string) $company->id)>{{ $company->name }}</option>
                @endforeach
            </select>
        </div>
    @endif
    <div class="col-md-8">
        <label class="form-label" for="{{ $p }}-name">Nombre <span class="text-danger">*</span></label>
        <input type="text" id="{{ $p }}-name" name="name" class="form-control {{ $bad('name') }}" value="{{ $val('name') }}" required>
    </div>
    <div class="col-md-4">
        <label class="form-label" for="{{ $p }}-code">Código</label>
        <input type="text" id="{{ $p }}-code" name="code" class="form-control {{ $bad('code') }}" value="{{ $val('code') }}">
    </div>
    <div class="col-md-6">
        <label class="form-label" for="{{ $p }}-phone">Teléfono</label>
        <input type="text" id="{{ $p }}-phone" name="phone" class="form-control {{ $bad('phone') }}" value="{{ $val('phone') }}">
    </div>
    <div class="col-md-6">
        <label class="form-label" for="{{ $p }}-email">Correo</label>
        <input type="email" id="{{ $p }}-email" name="email" class="form-control {{ $bad('email') }}" value="{{ $val('email') }}">
    </div>
    <div class="col-12">
        <label class="form-label" for="{{ $p }}-manager">Encargado</label>
        <input type="text" id="{{ $p }}-manager" name="manager_name" class="form-control {{ $bad('manager_name') }}" value="{{ $val('manager_name') }}">
    </div>
    <div class="col-12">
        <label class="form-label" for="{{ $p }}-address">Dirección</label>
        <input type="text" id="{{ $p }}-address" name="address" class="form-control {{ $bad('address') }}" value="{{ $val('address') }}">
    </div>
    <div class="col-12">
        <div class="form-check form-switch">
            <input class="form-check-input" type="checkbox" id="{{ $p }}-active" name="active" value="1" @checked($active)>
            <label class="form-check-label" for="{{ $p }}-active">Activo</label>
        </div>
    </div>
</div>
