@extends('admin.layouts.master')

@section('title', 'هيكلية ' . $project->name)

@section('content')
<x-page-header :title="'هيكلية ' . $project->name" description="عرض المخطط التنظيمي المعتمد أو المسودة المحددة"
               :breadcrumb="[['label' => 'هيكليات المشاريع', 'url' => route('admin.projects.structures.index')], ['label' => $project->name], ['label' => 'عرض الهيكلية']]">
    @if ($version)
        @if ($canManageStructure)
            <a href="{{ route('admin.projects.structure.edit', [$project, 'version' => $version->id]) }}" class="btn btn-outline-primary btn-sm"><i class="bi bi-pencil me-1"></i>تحرير</a>
        @endif
        <a href="{{ route('admin.projects.structure.print', [$project, $version]) }}" target="_blank" class="btn btn-primary btn-sm"><i class="bi bi-file-earmark-pdf me-1"></i>PDF / طباعة</a>
        <a href="{{ route('admin.projects.structure.export', [$project, $version]) }}" class="btn btn-outline-secondary btn-sm"><i class="bi bi-download me-1"></i>JSON</a>
    @endif
</x-page-header>

@if (!$structure || !$version)
    <div class="card"><div class="card-body text-center py-5">
        <i class="bi bi-diagram-3 fs-1 text-muted"></i>
        <h2 class="h5 mt-3">لا توجد هيكلية لهذا المشروع</h2>
        @if ($canManageStructure)
            <a href="{{ route('admin.projects.structure.edit', $project) }}" class="btn btn-primary mt-2">إنشاء أو استيراد هيكلية</a>
        @endif
    </div></div>
@else
    @php($hasDocumentLayout = $version->nodes->contains(fn ($node) => filled($node->display_column)))
    <div class="card mb-3"><div class="card-body py-2 d-flex flex-wrap justify-content-between align-items-center gap-2">
        <div><strong>{{ $structure->name }}</strong><div class="small text-muted">اختر إصداراً لعرضه دون تغيير النسخة المنشورة.</div></div>
        <select id="viewer-version-select" class="form-select form-select-sm viewer-version-select" aria-label="اختيار إصدار الهيكلية">
            @foreach ($structure->versions->filter(fn ($item) => $item->status === 'published' || $canManageStructure) as $item)
                <option value="{{ route('admin.projects.structure.show', [$project, 'version' => $item->id]) }}" @selected($item->id === $version->id)>
                    الإصدار {{ $item->version_number }} — {{ ['draft' => 'مسودة', 'published' => 'منشور', 'archived' => 'مؤرشف'][$item->status] ?? $item->status }}
                </option>
            @endforeach
        </select>
    </div></div>

    <section class="card structure-viewer-card"><div class="card-body">
        <div class="structure-chart-brand mb-3">
            <div><div class="structure-chart-brand__department">إدارة المشاريع</div><div class="structure-chart-brand__title">الهيكلية التنظيمية لمشروع {{ $project->name }}</div></div>
            <img src="{{ asset('branding/logo.png') }}" alt="شعار مؤسسة الرواد">
        </div>
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
            <div class="small text-muted">
                الإصدار {{ $version->version_number }} · {{ ['draft' => 'مسودة', 'published' => 'منشور', 'archived' => 'مؤرشف'][$version->status] ?? $version->status }}
                @if ($version->centers->isNotEmpty()) · {{ $version->centers->pluck('name')->join('، ') }} @endif
            </div>
            <div class="d-flex flex-wrap gap-2">
                <div class="input-group input-group-sm viewer-search"><span class="input-group-text"><i class="bi bi-search"></i></span><input id="chart-search" class="form-control" placeholder="ابحث عن منصب"></div>
                <div class="btn-group btn-group-sm" role="group" aria-label="أدوات المخطط">
                    <button class="btn btn-outline-secondary" type="button" id="chart-fit"><i class="bi bi-arrows-angle-contract me-1"></i>ملاءمة</button>
                    <button class="btn btn-outline-secondary" type="button" id="chart-zoom-out" title="تصغير"><i class="bi bi-dash-lg"></i></button>
                    <button class="btn btn-outline-secondary" type="button" id="chart-zoom-label" title="الحجم الأصلي">100%</button>
                    <button class="btn btn-outline-secondary" type="button" id="chart-zoom-in" title="تكبير"><i class="bi bi-plus-lg"></i></button>
                    <button class="btn btn-outline-secondary" type="button" id="chart-fullscreen" title="ملء الشاشة"><i class="bi bi-fullscreen"></i></button>
                </div>
            </div>
        </div>

        @if ($version->editor_type === 'canvas')
            <div class="structure-chart-viewport" id="structure-chart-viewport">
                <div class="structure-chart-canvas" id="structure-chart-canvas">
                    @include('admin.projects.structures._canvas_scene')
                </div>
            </div>
            <div class="text-muted text-center small mt-2" id="chart-scale-note"></div>
        @elseif ($version->rootNodes->isEmpty())
            <div class="text-muted text-center py-5">لا يحتوي هذا الإصدار على عناصر.</div>
        @else
            <div class="structure-chart-viewport" id="structure-chart-viewport">
                <div class="structure-chart-canvas" id="structure-chart-canvas">
                    @if ($hasDocumentLayout)
                        @include('admin.projects.structures._document_chart')
                    @else
                        @include('admin.projects.structures._chart', ['nodes' => $version->rootNodes])
                    @endif
                </div>
            </div>
            <div class="text-muted text-center small mt-2" id="chart-scale-note"></div>
        @endif
    </div></section>
@endif
@endsection

@push('styles')
<style>
.structure-viewer-card .card-body { padding: clamp(.75rem, 2vw, 1.5rem); }
.viewer-version-select { width:min(300px,100%); }
.viewer-search { width:210px; }
.structure-viewer-card:fullscreen { overflow:auto; background:var(--bs-body-bg); padding:1rem; }
.structure-viewer-card:fullscreen .structure-chart-viewport { min-height:calc(100vh - 180px); }
.structure-chart-node.is-search-match,.document-structure-chart__node.is-search-match,.document-structure-chart__top-node.is-search-match,.canvas-scene__element.is-search-match { outline:3px solid #ffc107; outline-offset:3px; }
.structure-chart-brand { display:flex; align-items:center; justify-content:space-between; gap:1rem; padding:.7rem 1rem; border-top:3px solid #ff8427; border-bottom:2px solid #ff8427; }
.structure-chart-brand img { height:48px; width:auto; }
.structure-chart-brand__department { color:#d96a10; font-weight:700; font-size:.85rem; }
.structure-chart-brand__title { font-weight:800; font-size:1.05rem; }
.structure-chart-viewport { overflow:hidden; min-height:420px; padding:2rem 1rem; border:1px solid var(--bs-border-color); border-radius:.5rem; background:linear-gradient(135deg,rgba(var(--bs-primary-rgb),.025),rgba(var(--bs-secondary-rgb),.015)); }
.structure-chart-canvas { width:max-content; transform-origin:top center; }
.structure-chart-level { position:relative; display:flex; justify-content:center; gap:1.25rem; margin:0; padding:2.5rem 0 0; list-style:none; }
.structure-chart-canvas > .structure-chart-level { padding-top:0; }
.structure-chart-branch { position:relative; display:flex; flex-direction:column; align-items:center; padding:0 .4rem; }
.structure-chart-branch::before,.structure-chart-branch::after { content:''; position:absolute; top:-1.25rem; width:50%; height:1.25rem; border-top:2px solid #c7ced8; }
.structure-chart-branch::before { right:50%; border-right:2px solid #c7ced8; }
.structure-chart-branch::after { left:50%; border-left:2px solid #c7ced8; }
.structure-chart-branch:only-child::before,.structure-chart-branch:only-child::after { display:none; }
.structure-chart-branch:first-child::before,.structure-chart-branch:last-child::after { border-top-color:transparent; }
.structure-chart-branch > .structure-chart-level::before { content:''; position:absolute; top:0; left:50%; height:1.25rem; border-left:2px solid #c7ced8; }
.structure-chart-node { position:relative; z-index:1; width:180px; min-height:76px; padding:.65rem .8rem; border:1.5px solid #e97132; border-radius:.85rem; background:var(--bs-body-bg); box-shadow:.18rem .22rem .32rem rgba(0,0,0,.14); text-align:center; }
.structure-chart-node__title { font-weight:700; line-height:1.3; }
.structure-chart-node__meta { display:flex; justify-content:center; gap:.5rem; margin-top:.35rem; color:var(--bs-secondary-color); font-size:.74rem; }
.structure-chart-node__count { color:#e97132; font-weight:800; font-size:.85rem; }
.structure-chart-node__external { margin-top:.3rem; font-size:.72rem; color:var(--bs-warning-text-emphasis); }
.document-structure-chart { --document-orange:#f36b21; --document-blue:#176985; position:relative; direction:rtl; width:760px; min-height:980px; padding:10px 22px 58px; background:#fff; color:#181818; }
.document-structure-chart__relations { position:absolute; z-index:1; inset:0; width:100%; height:100%; overflow:visible; pointer-events:none; }
.document-structure-chart__relation-line { fill:none; stroke:var(--document-orange); stroke-width:1.35; stroke-linecap:round; stroke-linejoin:round; opacity:.72; }
.document-structure-chart__project,.document-structure-chart__leadership,.document-structure-chart__columns,.document-structure-chart__locations { position:relative; z-index:2; }
.document-structure-chart__project { height:42px; display:flex; align-items:center; justify-content:center; margin:0 18px 14px; background:var(--document-blue); color:#fff; font-weight:800; }
.document-structure-chart__leadership { display:flex; flex-direction:column; align-items:center; }
.document-structure-chart__top-node { position:relative; z-index:2; display:flex; align-items:center; justify-content:center; height:48px; margin-bottom:14px; border-radius:12px; box-shadow:2px 3px 5px rgba(0,0,0,.3); font-size:18px; font-weight:700; }
.document-structure-chart__top-node:not(:last-child)::after { content:''; position:absolute; top:100%; left:50%; width:1px; height:15px; background:var(--document-orange); }
.document-structure-chart__top-node.is-manager { width:72%; background:linear-gradient(#fa7a3e,var(--document-orange)); color:#fff; }
.document-structure-chart__top-node.is-manager:nth-child(2) { width:58%; }
.document-structure-chart__top-node.is-officer { width:47%; height:44px; justify-content:space-between; padding:0 26px; border:1px solid #ffb568; background:#fff; font-size:16px; }
.document-structure-chart__top-node.is-officer b { color:var(--document-orange); font-size:14px; }
.document-structure-chart__columns { position:relative; display:grid; grid-template-columns:repeat(3,1fr); direction:rtl; gap:64px; margin-top:10px; padding-top:15px; }
.document-structure-chart__columns[data-layout="center-wide"] { grid-template-columns:1fr 1.35fr 1fr; }
.document-structure-chart__columns[data-layout="sides-wide"] { grid-template-columns:1.2fr .8fr 1.2fr; }
.document-structure-chart__columns::before { content:''; position:absolute; top:-25px; right:11%; left:11%; height:40px; border-top:1px solid var(--document-orange); border-right:1px solid var(--document-orange); border-left:1px solid var(--document-orange); }
.document-structure-chart__column { position:relative; z-index:1; display:flex; flex-direction:column; align-items:center; gap:var(--document-gap,12px); direction:rtl; }
.document-structure-chart__column::before { content:''; position:absolute; top:-15px; right:50%; height:15px; border-right:1px solid var(--document-orange); }
.document-structure-chart__node { width:100%; min-height:38px; display:flex; align-items:center; justify-content:space-between; gap:8px; padding:5px 12px; border:1px solid #ffad55; border-radius:8px; background:#fff; box-shadow:2px 3px 5px rgba(0,0,0,.24); font-size:13px; line-height:1.25; }
.document-structure-chart__node b { color:var(--document-orange); font-size:12px; font-weight:500; white-space:nowrap; }
.document-structure-chart__note { padding:3px 10px; color:#176985; font-size:11px; line-height:1.8; text-align:right; }
.document-structure-chart__locations { position:absolute; right:40px; bottom:14px; left:40px; padding:7px 12px; background:#ef6c2d; color:#fff; font-size:12px; text-align:center; }
.document-structure-chart__top-node::after,.document-structure-chart__columns::before,.document-structure-chart__column::before { display:none !important; }
@media(max-width:767.98px){.structure-chart-brand img{height:38px}.structure-chart-viewport{min-height:320px;padding:1rem .25rem}.structure-chart-node{width:155px}}
</style>
@endpush

@push('scripts')
<script>
@include('admin.projects.structures._document_relations_script')
document.addEventListener('DOMContentLoaded', function () {
    const versionSelect = document.getElementById('viewer-version-select');
    if (versionSelect) versionSelect.addEventListener('change', function () { window.location.href = this.value; });
    const viewport = document.getElementById('structure-chart-viewport');
    const chart = document.getElementById('structure-chart-canvas');
    if (!viewport || !chart) return;
    const label = document.getElementById('chart-zoom-label');
    const note = document.getElementById('chart-scale-note');
    let zoom = 1;
    const apply = () => {
        chart.style.zoom = zoom;
        label.textContent = Math.round(zoom * 100) + '%';
        viewport.style.overflow = zoom > 1 || chart.scrollWidth * zoom > viewport.clientWidth ? 'auto' : 'hidden';
        viewport.style.height = Math.max(320, Math.ceil(chart.scrollHeight * zoom) + 70) + 'px';
        note.textContent = zoom < .55 ? 'تم تصغير المخطط كثيراً ليتسع. استخدم التكبير أو افتح نسخة الطباعة المقسمة عند توفرها.' : '';
        requestAnimationFrame(() => drawDocumentStructureRelations());
    };
    const fit = () => {
        chart.style.zoom = 1;
        zoom = Math.min(1, Math.max(.2, (viewport.clientWidth - 32) / chart.scrollWidth));
        apply();
    };
    document.getElementById('chart-fit').addEventListener('click', fit);
    document.getElementById('chart-zoom-in').addEventListener('click', () => { zoom = Math.min(1.5, zoom + .1); apply(); });
    document.getElementById('chart-zoom-out').addEventListener('click', () => { zoom = Math.max(.2, zoom - .1); apply(); });
    label.addEventListener('click', () => { zoom = 1; apply(); });
    const search = document.getElementById('chart-search');
    search.addEventListener('input', function () {
        const term = this.value.trim().toLocaleLowerCase('ar');
        const nodes = [...chart.querySelectorAll('.structure-chart-node,.document-structure-chart__node,.document-structure-chart__top-node,.canvas-scene__element')];
        nodes.forEach(node => node.classList.toggle('is-search-match', term !== '' && node.textContent.toLocaleLowerCase('ar').includes(term)));
        const first = nodes.find(node => node.classList.contains('is-search-match'));
        if (first) first.scrollIntoView({behavior:'smooth',block:'center',inline:'center'});
    });
    document.getElementById('chart-fullscreen').addEventListener('click', async () => {
        const card = document.querySelector('.structure-viewer-card');
        if (document.fullscreenElement) await document.exitFullscreen(); else await card.requestFullscreen();
        setTimeout(fit, 100);
    });
    window.addEventListener('resize', fit);
    requestAnimationFrame(fit);
    window.addEventListener('load', () => drawDocumentStructureRelations());
});
</script>
@endpush
