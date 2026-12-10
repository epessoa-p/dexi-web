{{--
    Campos de un proveedor (página o modal). $supplier (null = nuevo),
    $fromOld (true = mostrar lo que se envió, tras un error), $p (prefijo de ids).
--}}
@php
    $s = $supplier ?? null;
    $p ??= 'supplier';
    $val = fn (string $f, $d = null) => $fromOld ? old($f, $d) : ($s?->{$f} ?? $d);
    $bad = fn (string $f) => $fromOld && $errors->has($f) ? 'is-invalid' : '';
    $active = $fromOld ? (bool) old('active') : (bool) ($s?->active ?? true);
@endphp
<div class="row g-3">
    <div class="col-md-8">
        <label class="form-label" for="{{ $p }}-name">Nombre o razón social <span class="text-danger">*</span></label>
        <input type="text" id="{{ $p }}-name" name="name" class="form-control {{ $bad('name') }}" value="{{ $val('name') }}" maxlength="160" required>
    </div>
    <div class="col-md-4">
        <label class="form-label" for="{{ $p }}-tax">NIT / RUC</label>
        <input type="text" id="{{ $p }}-tax" name="tax_id" class="form-control {{ $bad('tax_id') }}" value="{{ $val('tax_id') }}" maxlength="32">
    </div>
    <div class="col-md-4">
        <label class="form-label" for="{{ $p }}-contact">Persona de contacto</label>
        <input type="text" id="{{ $p }}-contact" name="contact_name" class="form-control" value="{{ $val('contact_name') }}" maxlength="120">
    </div>
    <div class="col-md-4">
        <label class="form-label" for="{{ $p }}-phone">Teléfono</label>
        <input type="text" id="{{ $p }}-phone" name="phone" class="form-control" value="{{ $val('phone') }}" maxlength="30">
    </div>
    <div class="col-md-4">
        <label class="form-label" for="{{ $p }}-email">Correo</label>
        <input type="email" id="{{ $p }}-email" name="email" class="form-control {{ $bad('email') }}" value="{{ $val('email') }}">
    </div>
    <div class="col-12">
        <label class="form-label" for="{{ $p }}-address">Dirección</label>
        <input type="text" id="{{ $p }}-address" name="address" class="form-control" value="{{ $val('address') }}" maxlength="255">
    </div>
    <div class="col-12">
        <label class="form-label" for="{{ $p }}-notes">Observaciones</label>
        <textarea id="{{ $p }}-notes" name="notes" rows="2" class="form-control" placeholder="Condiciones de pago, días de entrega…">{{ $val('notes') }}</textarea>
    </div>
    <div class="col-12">
        <div class="form-check form-switch">
            <input class="form-check-input" type="checkbox" id="{{ $p }}-active" name="active" value="1" @checked($active)>
            <label class="form-check-label" for="{{ $p }}-active">Activo</label>
        </div>
    </div>
</div>
