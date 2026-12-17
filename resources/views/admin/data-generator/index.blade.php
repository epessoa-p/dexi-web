@extends('layouts.app')

@section('title', 'Generar datos')

@section('page')
@php
    $oldTypes = old('types', []);
    $generated = session('generated');
@endphp
<div class="container-fluid" style="max-width: 1100px;">
    <div class="page-header"><div>
        <h1><i class="bi bi-database-add"></i> Generar datos</h1>
        <p class="page-subtitle">Datos de prueba para una clínica. Cada registro queda en su fecha y lo registra una persona de la clínica elegida al azar; en ventas, citas y laboratorio el profesional también sale al azar.</p>
    </div></div>

    @if($generated)
        <div class="card border-0 shadow-sm mb-4">
            <div class="card-header bg-white fw-semibold"><i class="bi bi-clipboard-check text-success"></i> Resultado en {{ $generated['company'] }}</div>
            <div class="table-responsive">
                <table class="table align-middle mb-0">
                    <thead class="table-light"><tr><th class="ps-3">Tipo</th><th class="text-center">Pedidos</th><th class="text-center">Creados</th><th class="pe-3">Avisos</th></tr></thead>
                    <tbody>
                        @foreach($generated['results'] as $row)
                            <tr>
                                <td class="ps-3 fw-semibold">{{ $row['label'] }}</td>
                                <td class="text-center">{{ $row['requested'] }}</td>
                                <td class="text-center"><span class="badge {{ $row['created'] === $row['requested'] ? 'bg-success' : ($row['created'] > 0 ? 'bg-warning text-dark' : 'bg-danger') }}">{{ $row['created'] }}</span></td>
                                <td class="pe-3"><small class="text-muted">{{ implode(' · ', array_slice($row['errors'], 0, 3)) ?: '—' }}</small></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    @endif

    <form method="POST" action="{{ route('data-generator.store') }}" id="generatorForm">
        @csrf
        <div class="card border-0 shadow-sm mb-3">
            <div class="card-body">
                <div class="row g-3">
                    <div class="col-md-6">
                        <label for="company_id" class="form-label">Clínica <span class="text-danger">*</span></label>
                        <select data-search id="company_id" name="company_id" class="form-select @error('company_id') is-invalid @enderror" required>
                            <option value="">Elige la clínica…</option>
                            @foreach($companies as $company)
                                <option value="{{ $company->id }}" @selected((string) old('company_id', request('company')) === (string) $company->id)>{{ $company->name }}{{ $company->ruc ? ' · ' . $company->ruc : '' }}</option>
                            @endforeach
                        </select>
                        @error('company_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-6 col-md-3">
                        <label for="from" class="form-label">Desde <span class="text-danger">*</span></label>
                        <input type="date" id="from" name="from" class="form-control @error('from') is-invalid @enderror" value="{{ old('from', now()->subDays(30)->toDateString()) }}" required>
                        @error('from')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-6 col-md-3">
                        <label for="to" class="form-label">Hasta <span class="text-danger">*</span></label>
                        <input type="date" id="to" name="to" class="form-control @error('to') is-invalid @enderror" value="{{ old('to', now()->toDateString()) }}" required>
                        @error('to')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                </div>
                <div class="d-flex flex-wrap gap-2 mt-3">
                    <span class="small text-muted align-self-center me-1">Rango rápido:</span>
                    @foreach([7 => 'Última semana', 30 => 'Último mes', 90 => 'Últimos 3 meses', 365 => 'Último año'] as $days => $label)
                        <button type="button" class="btn btn-sm btn-outline-secondary" data-range="{{ $days }}">{{ $label }}</button>
                    @endforeach
                </div>
            </div>
        </div>

        <div class="card border-0 shadow-sm mb-3">
            <div class="card-header bg-white d-flex align-items-center justify-content-between">
                <span class="fw-semibold">¿Qué generar?</span>
                <div class="form-check mb-0">
                    <input class="form-check-input" type="checkbox" id="checkAll">
                    <label class="form-check-label" for="checkAll">Marcar todo</label>
                </div>
            </div>
            <div class="card-body">
                @error('types')<div class="alert alert-danger py-2">{{ $message }}</div>@enderror
                <div class="row g-3">
                    @foreach($types as $key => [$label, $icon, $future])
                        <div class="col-md-6 col-lg-4">
                            <div class="border rounded-3 p-3 h-100 generator-type">
                                <div class="form-check">
                                    <input class="form-check-input type-check" type="checkbox" name="types[]" value="{{ $key }}" id="type_{{ $key }}" @checked(in_array($key, $oldTypes, true))>
                                    <label class="form-check-label fw-semibold" for="type_{{ $key }}"><i class="bi {{ $icon }} text-primary"></i> {{ $label }}</label>
                                </div>
                                <div class="input-group input-group-sm mt-2">
                                    <span class="input-group-text">Cantidad</span>
                                    <input type="number" min="1" max="{{ $max }}" name="quantity[{{ $key }}]" class="form-control @error('quantity.' . $key) is-invalid @enderror" value="{{ old('quantity.' . $key, 10) }}">
                                </div>
                                <small class="text-muted d-block mt-1">{{ $future ? 'Admite fechas futuras (quedan agendadas o confirmadas).' : 'Solo hasta hoy: las fechas futuras se ignoran.' }}</small>
                            </div>
                        </div>
                    @endforeach
                </div>
                <small class="text-muted d-block mt-3">
                    Máximo {{ $max }} por tipo. Si faltan pacientes se crean 10; si faltan proveedor, caja o cuenta, se crean. Las compras necesitan productos en el inventario.
                </small>
            </div>
        </div>

        <div class="alert alert-warning d-flex gap-2 align-items-start">
            <i class="bi bi-exclamation-triangle-fill mt-1"></i>
            <div>Los datos generados quedan como reales (ventas, caja, stock y cuentas) y no se pueden borrar en bloque. Úsalo en clínicas de prueba o de demostración.</div>
        </div>

        <div class="d-flex justify-content-end">
            <button type="submit" class="btn btn-primary" id="generateBtn"><i class="bi bi-magic"></i> Generar datos</button>
        </div>
    </form>
</div>
@endsection

@push('scripts')
<script>
(() => {
    const form = document.getElementById('generatorForm');
    const checks = [...form.querySelectorAll('.type-check')];
    const all = document.getElementById('checkAll');
    const sync = () => { all.checked = checks.every(c => c.checked); all.indeterminate = !all.checked && checks.some(c => c.checked); };
    all.addEventListener('change', () => { checks.forEach(c => c.checked = all.checked); sync(); });
    checks.forEach(c => c.addEventListener('change', sync));
    sync();

    const iso = d => new Date(d.getTime() - d.getTimezoneOffset() * 60000).toISOString().slice(0, 10);
    form.querySelectorAll('[data-range]').forEach(btn => btn.addEventListener('click', () => {
        const to = new Date(), from = new Date();
        from.setDate(to.getDate() - Number(btn.dataset.range));
        form.querySelector('#from').value = iso(from);
        form.querySelector('#to').value = iso(to);
    }));

    form.addEventListener('submit', e => {
        const company = form.querySelector('#company_id');
        const name = company.options[company.selectedIndex]?.text || '';
        if (!checks.some(c => c.checked)) { e.preventDefault(); window.dexiToast?.('Marca al menos un tipo de dato.', 'warning'); return; }
        if (!confirm(`¿Generar los datos en «${name}»? Quedan como registros reales de la clínica.`)) { e.preventDefault(); return; }
        const btn = document.getElementById('generateBtn');
        btn.disabled = true;
        btn.innerHTML = '<span class="spinner-border spinner-border-sm"></span> Generando…';
    });
})();
</script>
@endpush
