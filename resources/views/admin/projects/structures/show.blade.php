@extends('admin.layouts.master')

@section('title', 'تحرير هيكلية ' . $project->name)

@section('content')
<x-page-header :title="'تحرير هيكلية ' . $project->name" description="إدارة المسودة والعناصر والمراكز والاستيراد والنشر"
               :breadcrumb="[['label' => 'المشاريع', 'url' => route('admin.projects.index')], ['label' => $project->name, 'url' => route('admin.projects.overview', $project)], ['label' => 'الهيكلية']]">
    <a href="{{ route('admin.projects.overview', $project) }}" class="btn btn-outline-secondary btn-sm"><i class="bi bi-arrow-right me-1"></i>المشروع</a>
    @if ($version)
        <a href="{{ route('admin.projects.structure.show', [$project, 'version' => $version->id]) }}" class="btn btn-outline-secondary btn-sm"><i class="bi bi-diagram-3 me-1"></i>عرض المخطط</a>
        <a href="{{ route('admin.projects.structure.export', [$project, $version]) }}" class="btn btn-outline-primary btn-sm"><i class="bi bi-download me-1"></i>JSON</a>
        <a href="{{ route('admin.projects.structure.print', [$project, $version]) }}" target="_blank" class="btn btn-primary btn-sm"><i class="bi bi-file-earmark-pdf me-1"></i>PDF / طباعة</a>
    @endif
</x-page-header>

@if (session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
@if ($errors->any())
    <div class="alert alert-danger"><ul class="mb-0">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>
@endif

@if (!$structure)
    <div class="row g-3">
        <div class="col-lg-6">
            <div class="card h-100"><div class="card-body">
                <h2 class="h5">استيراد ملف JSON</h2>
                <p class="text-muted small">يرتبط الملف بهذا المشروع تلقائياً ويُنشأ كمسودة.</p>
                <form method="POST" action="{{ route('admin.projects.structure.import', $project) }}" enctype="multipart/form-data">
                    @csrf
                    <input type="file" name="structure_file" accept="application/json,.json" class="form-control mb-3" required>
                    @include('admin.projects.structures._centers', ['centerInputIdPrefix' => 'import'])
                    <button class="btn btn-primary" type="submit"><i class="bi bi-upload me-1"></i>استيراد ومعاينة</button>
                </form>
            </div></div>
        </div>
        <div class="col-lg-6">
            <div class="card h-100"><div class="card-body">
                <h2 class="h5">إنشاء هيكلية فارغة</h2>
                <form method="POST" action="{{ route('admin.projects.structure.blank', $project) }}">
                    @csrf
                    <label class="form-label" for="structure-name">اسم الهيكلية</label>
                    <input id="structure-name" name="name" class="form-control mb-3" value="هيكلية {{ $project->name }}" required maxlength="255">
                    @include('admin.projects.structures._centers', ['centerInputIdPrefix' => 'blank'])
                    <button class="btn btn-outline-primary" type="submit"><i class="bi bi-plus-lg me-1"></i>إنشاء مسودة</button>
                </form>
            </div></div>
        </div>
    </div>
@else
    <div class="d-flex flex-wrap gap-2 align-items-center mb-3">
        <strong>{{ $structure->name }}</strong>
        @foreach ($structure->versions as $item)
            <a href="{{ route('admin.projects.structure.edit', [$project, 'version' => $item->id]) }}"
               class="btn btn-sm {{ $version && $item->id === $version->id ? 'btn-primary' : 'btn-outline-secondary' }}">
                الإصدار {{ $item->version_number }} · {{ ['draft' => 'مسودة', 'published' => 'منشور', 'archived' => 'مؤرشف'][$item->status] ?? $item->status }}
            </a>
        @endforeach
    </div>

    @if ($version)
        <div class="row g-3">
            <div class="col-lg-8">
                <div class="card"><div class="card-body">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <h2 class="h5 mb-0">الهيكلية التنظيمية</h2>
                        <span class="badge {{ $version->status === 'published' ? 'text-bg-success' : ($version->status === 'draft' ? 'text-bg-warning' : 'text-bg-secondary') }}">
                            {{ ['draft' => 'مسودة', 'published' => 'منشور', 'archived' => 'مؤرشف'][$version->status] }}
                        </span>
                    </div>
                    @if ($version->rootNodes->isEmpty())
                        <div class="text-muted text-center py-5">لا تحتوي المسودة على عناصر بعد.</div>
                    @else
                        <ul class="nav nav-tabs structure-view-tabs mb-3" role="tablist">
                            @if ($version->status === 'draft')
                            <li class="nav-item" role="presentation">
                                <button class="nav-link active" data-bs-toggle="tab" data-bs-target="#structure-designer-pane" type="button" role="tab" aria-controls="structure-designer-pane" aria-selected="true">
                                    <i class="bi bi-arrows-move me-1"></i>المحرر المرئي
                                </button>
                            </li>
                            @endif
                            <li class="nav-item" role="presentation">
                                <button class="nav-link" data-bs-toggle="tab" data-bs-target="#structure-chart-pane" type="button" role="tab" aria-controls="structure-chart-pane" aria-selected="false">
                                    <i class="bi bi-diagram-3 me-1"></i>المخطط التنظيمي
                                </button>
                            </li>
                            <li class="nav-item" role="presentation">
                                <button class="nav-link {{ $version->status !== 'draft' ? 'active' : '' }}" data-bs-toggle="tab" data-bs-target="#structure-tree-pane" type="button" role="tab" aria-controls="structure-tree-pane" aria-selected="{{ $version->status !== 'draft' ? 'true' : 'false' }}">
                                    <i class="bi bi-list-nested me-1"></i>إدارة الهيكلية
                                </button>
                            </li>
                        </ul>

                        <div class="tab-content">
                            @if ($version->status === 'draft')
                            <div class="tab-pane fade show active" id="structure-designer-pane" role="tabpanel" tabindex="0">
                                @include('admin.projects.structures._designer')
                            </div>
                            @endif
                            <div class="tab-pane fade" id="structure-chart-pane" role="tabpanel" tabindex="0">
                                <div class="structure-chart-brand mb-3">
                                    <div>
                                        <div class="structure-chart-brand__department">إدارة المشاريع</div>
                                        <div class="structure-chart-brand__title">الهيكلية التنظيمية لمشروع {{ $project->name }}</div>
                                    </div>
                                    <img src="{{ asset('branding/logo.png') }}" alt="شعار مؤسسة الرواد">
                                </div>
                                <div class="structure-chart-toolbar d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                                    <div class="text-muted small">اسحب أفقياً لرؤية الفروع الممتدة.</div>
                                    <div class="btn-group btn-group-sm" role="group" aria-label="أدوات عرض المخطط">
                                        <button class="btn btn-outline-secondary" type="button" id="structure-zoom-out" title="تصغير"><i class="bi bi-dash-lg"></i></button>
                                        <button class="btn btn-outline-secondary" type="button" id="structure-zoom-reset">100%</button>
                                        <button class="btn btn-outline-secondary" type="button" id="structure-zoom-in" title="تكبير"><i class="bi bi-plus-lg"></i></button>
                                        <button class="btn btn-outline-secondary" type="button" onclick="window.print()" title="طباعة"><i class="bi bi-printer"></i></button>
                                    </div>
                                </div>
                                <div class="structure-chart-viewport" id="structure-chart-viewport">
                                    <div class="structure-chart-canvas" id="structure-chart-canvas">
                                        @include('admin.projects.structures._chart', ['nodes' => $version->rootNodes])
                                    </div>
                                </div>
                            </div>
                            <div class="tab-pane fade {{ $version->status !== 'draft' ? 'show active' : '' }}" id="structure-tree-pane" role="tabpanel" tabindex="0">
                                <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                                    <p class="text-muted small mb-0">اختر تعديل العنصر أو أضف عنصراً تابعاً له مباشرة.</p>
                                    <input id="structure-node-search" class="form-control form-control-sm structure-node-search" placeholder="بحث في العناصر...">
                                </div>
                                @include('admin.projects.structures._tree', ['nodes' => $version->rootNodes])
                            </div>
                        </div>
                    @endif
                </div></div>
            </div>
            <div class="col-lg-4">
                @if ($version->status === 'draft')
                    <div class="card mb-3 structure-editor-panel"><div class="card-body">
                        <h2 class="h5" id="node-form-title">إضافة عنصر</h2>
                        <form method="POST" action="{{ route('admin.projects.structure.nodes.save', [$project, $version]) }}" id="structure-node-form">
                            @csrf
                            <input type="hidden" name="node_id" id="node-id">
                            <label class="form-label" for="node-title">العنوان</label>
                            <input id="node-title" name="title" class="form-control mb-2" required maxlength="255">
                            <label class="form-label" for="node-type">النوع</label>
                            <select id="node-type" name="type" class="form-select mb-2">@foreach ($nodeTypes as $key => $label)<option value="{{ $key }}">{{ $label }}</option>@endforeach</select>
                            <label class="form-label" for="node-parent">العنصر الأب</label>
                            <select id="node-parent" name="parent_id" class="form-select mb-2"><option value="">عنصر رئيسي</option>@foreach ($version->nodes as $item)<option value="{{ $item->id }}">{{ $item->title }}</option>@endforeach</select>
                            <div class="row g-2 mb-2"><div class="col-6"><label class="form-label" for="node-count">العدد</label><input id="node-count" name="required_count" type="number" min="0" class="form-control"></div><div class="col-6"><label class="form-label" for="node-order">الترتيب</label><input id="node-order" name="sort_order" type="number" min="1" value="1" class="form-control" required></div></div>
                            <label class="form-label" for="node-external">الجهة الخارجية</label>
                            <input id="node-external" name="external_entity" class="form-control mb-2" maxlength="255">
                            <label class="form-label" for="node-notes">ملاحظات</label>
                            <textarea id="node-notes" name="notes" class="form-control mb-3" rows="2"></textarea>
                            <div class="d-flex gap-2"><button class="btn btn-primary" type="submit">حفظ</button><button class="btn btn-outline-secondary d-none" type="button" id="cancel-node-edit">إلغاء التعديل</button></div>
                        </form>
                    </div></div>

                    <div class="card mb-3"><div class="card-body">
                        <h2 class="h5">استيراد إصدار جديد</h2>
                        <p class="text-muted small">ينشئ ملف JSON مسودة جديدة مستقلة ولا يغيّر الإصدار المنشور.</p>
                        <form method="POST" action="{{ route('admin.projects.structure.import', $project) }}" enctype="multipart/form-data">
                            @csrf
                            <input type="file" name="structure_file" accept="application/json,.json" class="form-control form-control-sm mb-2" required>
                            @include('admin.projects.structures._centers', ['centerInputIdPrefix' => 'reimport-' . $version->id])
                            <button class="btn btn-outline-primary btn-sm" type="submit" onclick="return confirm('سيتم إنشاء مسودة جديدة من الملف. متابعة؟')"><i class="bi bi-upload me-1"></i>استيراد كمسودة جديدة</button>
                        </form>
                    </div></div>

                    <div class="card mb-3"><div class="card-body">
                        <h2 class="h5">المراكز</h2>
                        <form method="POST" action="{{ route('admin.projects.structure.centers.update', [$project, $version]) }}">@csrf @method('PUT')
                            @include('admin.projects.structures._centers', ['selectedCenters' => $version->centers->pluck('id')->all(), 'centerInputIdPrefix' => 'version-' . $version->id])
                            <button class="btn btn-outline-primary btn-sm" type="submit">حفظ المراكز</button>
                        </form>
                    </div></div>

                    <div class="card"><div class="card-body">
                        <h2 class="h5">نشر الإصدار</h2>
                        <form method="POST" action="{{ route('admin.projects.structure.publish', [$project, $version]) }}">@csrf
                            <label class="form-label" for="effective-from">تاريخ السريان</label>
                            <input id="effective-from" type="date" name="effective_from" value="{{ now()->toDateString() }}" class="form-control mb-3">
                            <button class="btn btn-success" type="submit" onclick="return confirm('سيصبح هذا الإصدار هو المنشور وسيؤرشف الإصدار المنشور السابق. متابعة؟')">نشر الهيكلية</button>
                        </form>
                    </div></div>
                @else
                    <div class="card mb-3"><div class="card-body"><h2 class="h5">المراكز</h2>@forelse ($version->centers as $center)<span class="badge text-bg-light border me-1 mb-1">{{ $center->name }}</span>@empty<p class="text-muted small mb-0">لم تحدد مراكز.</p>@endforelse</div></div>
                    <div class="card"><div class="card-body">
                        <h2 class="h5">تعديل هذا الإصدار</h2>
                        <p class="text-muted small">ينشئ النظام مسودة مستقلة ويحافظ على الإصدار الحالي دون تعديل.</p>
                        <form method="POST" action="{{ route('admin.projects.structure.clone', [$project, $version]) }}">@csrf
                            <button class="btn btn-outline-primary" type="submit"><i class="bi bi-copy me-1"></i>إنشاء مسودة منه</button>
                        </form>
                    </div></div>
                @endif
            </div>
        </div>
    @endif
@endif
@endsection

@push('styles')
<style>
.structure-chart-viewport {
    overflow: auto;
    min-height: 420px;
    padding: 2rem 1rem;
    border: 1px solid var(--bs-border-color);
    border-radius: .5rem;
    background: linear-gradient(135deg, rgba(var(--bs-primary-rgb), .025), rgba(var(--bs-secondary-rgb), .015));
}
.structure-node-search { width: min(100%, 280px); }
.structure-editor-panel { position: sticky; top: 1rem; }
.structure-chart-brand {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 1rem;
    padding: .7rem 1rem;
    border-top: 3px solid #ff8427;
    border-bottom: 2px solid #ff8427;
}
.structure-chart-brand img { width: auto; height: 48px; }
.structure-chart-brand__department { color: #d96a10; font-weight: 700; font-size: .85rem; }
.structure-chart-brand__title { color: #1f1f1f; font-weight: 800; font-size: 1.05rem; }
.structure-chart-canvas {
    width: max-content;
    min-width: 100%;
    transform-origin: top center;
    transition: zoom .15s ease;
}
.structure-chart-level {
    position: relative;
    display: flex;
    justify-content: center;
    gap: 1.25rem;
    margin: 0;
    padding: 2.5rem 0 0;
    list-style: none;
}
.structure-chart-canvas > .structure-chart-level { padding-top: 0; }
.structure-chart-branch {
    position: relative;
    display: flex;
    flex-direction: column;
    align-items: center;
    padding: 0 .4rem;
}
.structure-chart-branch::before,
.structure-chart-branch::after {
    content: '';
    position: absolute;
    top: -1.25rem;
    width: 50%;
    height: 1.25rem;
    border-top: 2px solid #c7ced8;
}
.structure-chart-branch::before { right: 50%; border-right: 2px solid #c7ced8; }
.structure-chart-branch::after { left: 50%; border-left: 2px solid #c7ced8; }
.structure-chart-branch:only-child::before,
.structure-chart-branch:only-child::after { display: none; }
.structure-chart-branch:first-child::before,
.structure-chart-branch:last-child::after { border-top-color: transparent; }
.structure-chart-branch > .structure-chart-level::before {
    content: '';
    position: absolute;
    top: 0;
    left: 50%;
    height: 1.25rem;
    border-left: 2px solid #c7ced8;
}
.structure-chart-node {
    position: relative;
    z-index: 1;
    width: 190px;
    min-height: 86px;
    padding: .8rem .9rem;
    border: 1.5px solid #e97132;
    border-radius: .85rem;
    background: var(--bs-body-bg);
    box-shadow: .18rem .22rem .32rem rgba(0, 0, 0, .16);
    text-align: center;
}
.structure-chart-node__title { font-weight: 700; line-height: 1.35; }
.structure-chart-node__meta { display: flex; justify-content: center; gap: .6rem; margin-top: .45rem; color: var(--bs-secondary-color); font-size: .78rem; }
.structure-chart-node__count { color: #e97132; font-weight: 800; font-size: .9rem; }
.structure-chart-node__external { margin-top: .4rem; font-size: .75rem; color: var(--bs-warning-text-emphasis); }
.structure-designer { --designer-accent:#f36b21; }
.structure-designer h3 { margin:0 0 .5rem; color:var(--bs-secondary-color); font-size:.8rem; font-weight:700; text-align:center; }
.structure-designer__leadership { width:min(100%,440px); margin:0 auto 1.25rem; }
.structure-designer__columns { display:grid; grid-template-columns:repeat(3,minmax(180px,1fr)); gap:1rem; direction:rtl; }
.structure-designer__unassigned { margin-top:1.25rem; }
.structure-dropzone { min-height:150px; display:flex; flex-direction:column; gap:.65rem; padding:.75rem; border:2px dashed #cbd1d8; border-radius:.75rem; background:rgba(var(--bs-secondary-rgb),.025); transition:.15s ease; }
.structure-dropzone.is-leadership { min-height:80px; }
.structure-dropzone.is-dragover { border-color:var(--designer-accent); background:rgba(243,107,33,.08); }
.structure-dropzone__empty { display:none; margin:auto; color:var(--bs-secondary-color); font-size:.78rem; text-align:center; pointer-events:none; }
.structure-dropzone:not(:has(.structure-designer-node)) .structure-dropzone__empty { display:block; }
.structure-designer-node { display:flex; align-items:center; gap:.45rem; min-height:54px; padding:.55rem .65rem; border:1px solid #ffad55; border-radius:.65rem; background:var(--bs-body-bg); box-shadow:1px 2px 4px rgba(0,0,0,.12); cursor:grab; }
.structure-designer-node.is-dragging { opacity:.4; }
.structure-designer-node__handle { color:var(--designer-accent); font-size:1.15rem; cursor:grab; }
.structure-designer-node strong,.structure-designer-node small { display:block; line-height:1.3; }
.structure-designer-node strong { font-size:.84rem; }
.structure-designer-node small { color:var(--bs-secondary-color); font-size:.7rem; }
.structure-designer-node__zone { width:86px; font-size:.68rem; }
@media (max-width: 767.98px) {
    .structure-chart-viewport { min-height: 340px; padding-inline: .5rem; }
    .structure-chart-node { width: 165px; }
    .structure-designer__columns { grid-template-columns:1fr; }
}
@media print {
    body * { visibility: hidden !important; }
    #structure-chart-pane, #structure-chart-pane * { visibility: visible !important; }
    #structure-chart-pane { position: absolute; inset: 0; width: 100%; background: #fff; }
    .structure-chart-toolbar, .structure-view-tabs { display: none !important; }
    .structure-chart-viewport { overflow: visible; border: 0; min-height: 0; }
    .structure-chart-canvas { zoom: .75 !important; }
}
</style>
@endpush

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const chart = document.getElementById('structure-chart-canvas');
    const resetZoom = document.getElementById('structure-zoom-reset');
    if (chart && resetZoom) {
        let zoom = 1;
        const applyZoom = () => {
            chart.style.zoom = zoom;
            resetZoom.textContent = Math.round(zoom * 100) + '%';
        };
        document.getElementById('structure-zoom-in').addEventListener('click', () => { zoom = Math.min(1.5, zoom + .1); applyZoom(); });
        document.getElementById('structure-zoom-out').addEventListener('click', () => { zoom = Math.max(.5, zoom - .1); applyZoom(); });
        resetZoom.addEventListener('click', () => { zoom = 1; applyZoom(); });
    }

    const designer = document.getElementById('structure-designer');
    if (designer) {
        const zones = [...designer.querySelectorAll('.structure-dropzone')];
        const cards = [...designer.querySelectorAll('.structure-designer-node')];
        let dragged = null;
        const syncSelectors = () => cards.forEach(card => {
            card.querySelector('.structure-designer-node__zone').value = card.closest('.structure-dropzone').dataset.zone;
        });
        const insertAtPointer = (zone, card, clientY) => {
            const siblings = [...zone.querySelectorAll('.structure-designer-node:not(.is-dragging)')];
            const next = siblings.find(item => clientY < item.getBoundingClientRect().top + item.offsetHeight / 2);
            zone.insertBefore(card, next || zone.querySelector('.structure-dropzone__empty'));
        };
        cards.forEach(card => {
            card.addEventListener('dragstart', event => {
                dragged = card;
                card.classList.add('is-dragging');
                event.dataTransfer.effectAllowed = 'move';
                event.dataTransfer.setData('text/plain', card.dataset.nodeId);
            });
            card.addEventListener('dragend', () => {
                card.classList.remove('is-dragging');
                zones.forEach(zone => zone.classList.remove('is-dragover'));
                dragged = null;
                syncSelectors();
            });
            card.querySelector('.structure-designer-node__zone').addEventListener('change', function () {
                const target = designer.querySelector(`[data-zone="${this.value}"]`);
                target.insertBefore(card, target.querySelector('.structure-dropzone__empty'));
                syncSelectors();
            });
        });
        zones.forEach(zone => {
            zone.addEventListener('dragover', event => {
                event.preventDefault();
                if (!dragged) return;
                zone.classList.add('is-dragover');
                insertAtPointer(zone, dragged, event.clientY);
            });
            zone.addEventListener('dragleave', event => {
                if (!zone.contains(event.relatedTarget)) zone.classList.remove('is-dragover');
            });
            zone.addEventListener('drop', event => {
                event.preventDefault();
                zone.classList.remove('is-dragover');
                if (dragged) insertAtPointer(zone, dragged, event.clientY);
                syncSelectors();
            });
        });
        syncSelectors();

        document.getElementById('save-structure-layout').addEventListener('click', async function () {
            const button = this;
            const status = document.getElementById('layout-save-status');
            const payload = {zones: {leadership: [], right: [], center: [], left: [], unassigned: []}};
            zones.forEach(zone => payload.zones[zone.dataset.zone] = [...zone.querySelectorAll('.structure-designer-node')].map(card => Number(card.dataset.nodeId)));
            button.disabled = true;
            status.className = 'small text-muted';
            status.textContent = 'جارٍ الحفظ...';
            try {
                const response = await fetch(designer.dataset.saveUrl, {
                    method: 'PUT',
                    headers: {'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content},
                    body: JSON.stringify(payload),
                });
                const result = await response.json();
                if (!response.ok) throw new Error(result.message || 'تعذر حفظ التوزيع.');
                status.className = 'small text-success';
                status.textContent = result.message;
            } catch (error) {
                status.className = 'small text-danger';
                status.textContent = error.message;
            } finally {
                button.disabled = false;
            }
        });
    }

    const form = document.getElementById('structure-node-form');
    if (!form) return;
    const fields = {id: 'node-id', parent_id: 'node-parent', type: 'node-type', title: 'node-title', required_count: 'node-count', sort_order: 'node-order', notes: 'node-notes', external_entity: 'node-external'};
    const cancel = document.getElementById('cancel-node-edit');
    document.querySelectorAll('.js-edit-structure-node').forEach(button => button.addEventListener('click', function () {
        const node = JSON.parse(this.dataset.node);
        Object.entries(fields).forEach(([key, elementId]) => { document.getElementById(elementId).value = node[key] ?? ''; });
        document.getElementById('node-form-title').textContent = 'تعديل العنصر';
        cancel.classList.remove('d-none');
        form.scrollIntoView({behavior: 'smooth', block: 'start'});
    }));
    document.querySelectorAll('.js-add-structure-child').forEach(button => button.addEventListener('click', function () {
        form.reset();
        document.getElementById('node-id').value = '';
        document.getElementById('node-parent').value = this.dataset.parentId;
        document.getElementById('node-order').value = '1';
        document.getElementById('node-form-title').textContent = 'إضافة عنصر تابع لـ ' + this.dataset.parentTitle;
        cancel.classList.remove('d-none');
        document.getElementById('node-title').focus();
        form.scrollIntoView({behavior: 'smooth', block: 'start'});
    }));
    const search = document.getElementById('structure-node-search');
    if (search) search.addEventListener('input', function () {
        const term = this.value.trim().toLocaleLowerCase('ar');
        const items = [...document.querySelectorAll('.structure-tree-item')];
        items.forEach(item => item.classList.toggle('d-none', term !== ''));
        if (term === '') return;
        items.filter(item => item.querySelector(':scope > div')?.textContent.toLocaleLowerCase('ar').includes(term)).forEach(item => {
            item.classList.remove('d-none');
            let parent = item.parentElement?.closest('.structure-tree-item');
            while (parent) { parent.classList.remove('d-none'); parent = parent.parentElement?.closest('.structure-tree-item'); }
        });
    });
    cancel.addEventListener('click', function () { form.reset(); document.getElementById('node-id').value = ''; document.getElementById('node-order').value = '1'; document.getElementById('node-form-title').textContent = 'إضافة عنصر'; cancel.classList.add('d-none'); });
});
</script>
@endpush
