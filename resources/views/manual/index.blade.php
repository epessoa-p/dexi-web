@extends('layouts.app')

@section('title', 'Manual de usuario')

@push('styles')
<style>
    .manual-layout { display: grid; grid-template-columns: 15rem minmax(0, 1fr); gap: 1.5rem; align-items: start; }
    .manual-toc { position: sticky; top: 1rem; display: flex; flex-direction: column; gap: .1rem; max-height: calc(100vh - 6rem); overflow-y: auto; }
    .manual-toc a { display: flex; align-items: center; gap: .55rem; padding: .35rem .55rem; border-radius: .5rem; color: var(--dx-text); text-decoration: none; font-size: .85rem; }
    .manual-toc a:hover { background: var(--dx-surface); }
    .manual-toc .toc-section { font-weight: 650; color: color-mix(in srgb, var(--sec) 82%, #0b1a1e); margin-top: .4rem; }
    .manual-toc .toc-section i { width: 1.4rem; height: 1.4rem; border-radius: .4rem; display: grid; place-items: center; background: var(--sec); color: #fff; font-size: .72rem; }
    .manual-toc .toc-topic { padding-left: 2.5rem; color: var(--dx-muted); }

    .manual-section + .manual-section { margin-top: 1.75rem; }
    .manual-section-title { display: flex; align-items: center; gap: .6rem; margin-bottom: .75rem; font-size: 1.05rem; font-weight: 700; color: color-mix(in srgb, var(--sec) 82%, #0b1a1e); }
    .manual-section-title i { width: 1.9rem; height: 1.9rem; border-radius: .55rem; display: grid; place-items: center; background: var(--sec); color: #fff; font-size: .9rem; }
    .manual-topic { background: var(--dx-surface); border: 1px solid var(--dx-border); border-top: 3px solid var(--sec); border-radius: var(--dx-radius); padding: 1.1rem 1.25rem; scroll-margin-top: 1rem; }
    .manual-topic + .manual-topic { margin-top: .85rem; }
    .manual-topic:target { box-shadow: 0 0 0 3px color-mix(in srgb, var(--sec) 30%, transparent); }
    .manual-topic h2 { font-size: 1.05rem; margin: 0; }
    .manual-topic .summary { color: var(--dx-muted); margin: .25rem 0 0; }
    .manual-cols { display: grid; grid-template-columns: minmax(0, 1.6fr) minmax(0, 1fr); gap: 1.25rem; margin-top: .9rem; }
    .manual-label { font-size: .7rem; font-weight: 700; letter-spacing: .07em; text-transform: uppercase; color: var(--dx-muted); margin-bottom: .35rem; }
    .manual-steps { margin: 0; padding-left: 1.2rem; display: flex; flex-direction: column; gap: .3rem; }
    .manual-steps li::marker { color: var(--sec); font-weight: 700; }
    .manual-tips { background: color-mix(in srgb, var(--sec) 7%, #fff); border-radius: var(--dx-radius-sm); padding: .8rem .95rem; }
    .manual-tips ul { margin: 0; padding-left: 1.05rem; display: flex; flex-direction: column; gap: .3rem; font-size: .9rem; }
    .manual-note { border: 1px dashed var(--dx-border-strong); border-radius: var(--dx-radius-sm); padding: .6rem .85rem; color: var(--dx-muted); font-size: .88rem; }

    @media (max-width: 991.98px) {
        .manual-layout { grid-template-columns: 1fr; }
        .manual-toc { display: none; }
        .manual-cols { grid-template-columns: 1fr; }
    }
</style>
@endpush

@section('page')
<div class="container-fluid" style="max-width: 1200px;">
    <div class="page-header">
        <div>
            <h1><i class="bi bi-book"></i> Manual de usuario</h1>
            <p class="page-subtitle">Cómo usar cada pantalla que tienes en tu menú, paso a paso.</p>
        </div>
        <div style="min-width: 16rem; flex: 0 1 22rem;">
            <label for="manualSearch" class="visually-hidden">Buscar en el manual</label>
            <div class="input-group">
                <span class="input-group-text"><i class="bi bi-search"></i></span>
                <input type="search" id="manualSearch" class="form-control" placeholder="Buscar: cobrar, receta, caja…" autocomplete="off">
            </div>
        </div>
    </div>

    @if($total < $all)
        <p class="manual-note mb-3"><i class="bi bi-person-check"></i> Este manual muestra solo lo que tu cargo puede usar ({{ $total }} {{ $total === 1 ? 'tema' : 'temas' }}). Si necesitas otra pantalla, pídesela al administrador de la clínica.</p>
    @endif

    <div class="manual-layout">
        <nav class="manual-toc" aria-label="Temas del manual">
            @foreach($sections as $section)
                <a href="#s-{{ $section['key'] }}" class="toc-section" style="--sec: {{ $section['color'] }}"><i class="bi {{ $section['icon'] }}"></i> {{ $section['label'] }}</a>
                @foreach($section['topics'] as $topic)
                    <a href="#{{ $topic['anchor'] }}" class="toc-topic" data-toc="{{ $topic['anchor'] }}">{{ $topic['title'] }}</a>
                @endforeach
            @endforeach
        </nav>

        <div>
            @foreach($sections as $section)
                <section class="manual-section" id="s-{{ $section['key'] }}" style="--sec: {{ $section['color'] }}" data-section>
                    <div class="manual-section-title"><i class="bi {{ $section['icon'] }}"></i> {{ $section['label'] }}</div>

                    @foreach($section['topics'] as $topic)
                        <article class="manual-topic" id="{{ $topic['anchor'] }}" data-topic>
                            <div class="d-flex flex-wrap align-items-start gap-2">
                                <div class="flex-grow-1" style="min-width: 0;">
                                    <h2>{{ $topic['title'] }}</h2>
                                    <p class="summary">{{ $topic['summary'] }}</p>
                                </div>
                                @if($topic['url'] !== route('manual.index'))
                                    <a href="{{ $topic['url'] }}" class="btn btn-sm btn-light"><i class="bi bi-box-arrow-up-right"></i> Abrir {{ $topic['menu'] }}</a>
                                @endif
                            </div>
                            <div class="manual-cols">
                                <div>
                                    <div class="manual-label">Paso a paso</div>
                                    <ol class="manual-steps">
                                        @foreach($topic['steps'] as $step)
                                            <li>{{ $step }}</li>
                                        @endforeach
                                    </ol>
                                </div>
                                @if($topic['tips'])
                                    <div class="manual-tips">
                                        <div class="manual-label">Fíjate en</div>
                                        <ul>
                                            @foreach($topic['tips'] as $tip)
                                                <li>{{ $tip }}</li>
                                            @endforeach
                                        </ul>
                                    </div>
                                @endif
                            </div>
                        </article>
                    @endforeach
                </section>
            @endforeach

            <div id="manualEmpty" class="text-center text-muted py-5" hidden>
                <i class="bi bi-search fs-3 d-block mb-2"></i>
                No hay temas con «<span id="manualTerm"></span>». Prueba con otra palabra.
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
(function () {
    const input = document.getElementById('manualSearch');
    const topics = Array.from(document.querySelectorAll('[data-topic]'));
    const sections = Array.from(document.querySelectorAll('[data-section]'));
    const empty = document.getElementById('manualEmpty');
    // Sin tildes ni mayúsculas, para que «credito» encuentre «crédito».
    const plain = (s) => s.normalize('NFD').replace(/[̀-ͯ]/g, '').toLowerCase();
    const texts = topics.map((t) => plain(t.textContent));

    input.addEventListener('input', () => {
        const words = plain(input.value.trim()).split(/\s+/).filter(Boolean);
        let shown = 0;
        topics.forEach((t, i) => {
            const match = words.every((w) => texts[i].includes(w));
            t.hidden = !match;
            document.querySelector('[data-toc="' + t.id + '"]').hidden = !match;
            if (match) shown++;
        });
        sections.forEach((s) => { s.hidden = !s.querySelector('[data-topic]:not([hidden])'); });
        empty.hidden = shown > 0;
        document.getElementById('manualTerm').textContent = input.value.trim();
    });
})();
</script>
@endpush
