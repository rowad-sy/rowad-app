@extends('admin.layouts.master')

@section('title', 'هيكلية ' . $project->name)

@section('content')
<x-page-header :title="'هيكلية ' . $project->name" description="إدارة الهيكلية التنظيمية وإصداراتها واستيرادها وتصديرها بصيغة JSON"
               :breadcrumb="[['label' => 'المشاريع', 'url' => route('admin.projects.index')], ['label' => $project->name, 'url' => route('admin.projects.overview', $project)], ['label' => 'الهيكلية']]">
    <a href="{{ route('admin.projects.overview', $project) }}" class="btn btn-outline-secondary btn-sm"><i class="bi bi-arrow-right me-1"></i>المشروع</a>
    @if ($version)
        <a href="{{ route('admin.projects.structure.export', [$project, $version]) }}" class="btn btn-outline-primary btn-sm"><i class="bi bi-download me-1"></i>JSON</a>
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
            <a href="{{ route('admin.projects.structure.show', [$project, 'version' => $item->id]) }}"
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
                        <h2 class="h5 mb-0">الشجرة التنظيمية</h2>
                        <span class="badge {{ $version->status === 'published' ? 'text-bg-success' : ($version->status === 'draft' ? 'text-bg-warning' : 'text-bg-secondary') }}">
                            {{ ['draft' => 'مسودة', 'published' => 'منشور', 'archived' => 'مؤرشف'][$version->status] }}
                        </span>
                    </div>
                    @if ($version->rootNodes->isEmpty())
                        <div class="text-muted text-center py-5">لا تحتوي المسودة على عناصر بعد.</div>
                    @else
                        @include('admin.projects.structures._tree', ['nodes' => $version->rootNodes])
                    @endif
                </div></div>
            </div>
            <div class="col-lg-4">
                @if ($version->status === 'draft')
                    <div class="card mb-3"><div class="card-body">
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

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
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
    cancel.addEventListener('click', function () { form.reset(); document.getElementById('node-id').value = ''; document.getElementById('node-order').value = '1'; document.getElementById('node-form-title').textContent = 'إضافة عنصر'; cancel.classList.add('d-none'); });
});
</script>
@endpush
