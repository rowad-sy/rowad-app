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
@if (session('warning'))<div class="alert alert-warning">{{ session('warning') }}</div>@endif
@if ($errors->any())
    <div class="alert alert-danger"><ul class="mb-0">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>
@endif

@if (!$structure)
    @if (!$canCreateStructure)
        <div class="alert alert-info mb-0">لا توجد هيكلية منشأة لهذا المشروع، وليست لديك صلاحية إضافة هيكلية.</div>
    @else
    <div class="card structure-create-wizard">
        <div class="card-body p-lg-4">
            <div class="structure-steps mb-4">
                <span class="is-active"><b>1</b> اختر البداية</span><span><b>2</b> أدخل المعلومات</span><span><b>3</b> حرّر وانشر</span>
            </div>
            <div class="mb-4">
                <h2 class="h4 mb-1">كيف تريد بدء الهيكلية؟</h2>
                <p class="text-muted mb-0">سيُنشئ النظام مسودة آمنة يمكنك مراجعتها قبل النشر.</p>
            </div>
            <div class="row g-3 mb-4">
                <div class="col-md-4">
                    <button type="button" class="structure-source-card is-active" data-structure-source="blank">
                        <i class="bi bi-diagram-3"></i><span><strong>البدء بهيكلية فارغة</strong><small>أنشئ العناصر يدوياً باستخدام المحرر المرئي.</small></span><i class="bi bi-check-circle-fill structure-source-card__check"></i>
                    </button>
                </div>
                <div class="col-md-4">
                    <button type="button" class="structure-source-card" data-structure-source="import">
                        <i class="bi bi-filetype-json"></i><span><strong>استيراد ملف JSON</strong><small>استخدم ملف هيكلية جاهزاً ثم راجعه قبل النشر.</small></span><i class="bi bi-check-circle-fill structure-source-card__check"></i>
                    </button>
                </div>
                <div class="col-md-4">
                    <button type="button" class="structure-source-card" data-structure-source="canvas">
                        <i class="bi bi-bounding-box-circles"></i><span><strong>المحرر الحر التجريبي</strong><small>ارسم صناديق ونصوصاً وعلاقات دون فرض عقد تنظيمية.</small></span><i class="bi bi-check-circle-fill structure-source-card__check"></i>
                    </button>
                </div>
            </div>

            <div data-structure-panel="blank">
                <form method="POST" action="{{ route('admin.projects.structure.blank', $project) }}" class="structure-create-form">
                    @csrf
                    <div class="row g-3"><div class="col-lg-7">
                        <label class="form-label" for="structure-name">اسم الهيكلية</label>
                        <input id="structure-name" name="name" class="form-control" value="هيكلية {{ $project->name }}" required maxlength="255">
                        <div class="form-text">يمكن تغيير الاسم لاحقاً ضمن إعدادات الهيكلية.</div>
                    </div><div class="col-lg-5">
                        @include('admin.projects.structures._centers', ['centerInputIdPrefix' => 'blank'])
                    </div></div>
                    <div class="d-flex justify-content-end mt-4"><button class="btn btn-primary" type="submit">إنشاء المسودة والانتقال للمحرر <i class="bi bi-arrow-left ms-1"></i></button></div>
                </form>
            </div>
            <div class="d-none" data-structure-panel="import">
                <form method="POST" action="{{ route('admin.projects.structure.import', $project) }}" enctype="multipart/form-data" class="structure-create-form">
                    @csrf
                    <div class="row g-3"><div class="col-lg-7">
                        <label class="form-label" for="structure-file">ملف الهيكلية</label>
                        <label class="structure-file-drop" for="structure-file"><i class="bi bi-cloud-arrow-up"></i><strong>اختر ملف JSON</strong><small id="structure-file-name">اضغط هنا لاختيار الملف</small></label>
                        <input id="structure-file" type="file" name="structure_file" accept="application/json,.json" class="visually-hidden" required>
                    </div><div class="col-lg-5">
                        @include('admin.projects.structures._centers', ['centerInputIdPrefix' => 'import'])
                    </div></div>
                    <div class="d-flex justify-content-end mt-4"><button class="btn btn-primary" type="submit">استيراد وإنشاء المسودة <i class="bi bi-arrow-left ms-1"></i></button></div>
                </form>
            </div>
            <div class="d-none" data-structure-panel="canvas">
                <form method="POST" action="{{ route('admin.projects.structure.canvas.create', $project) }}" class="structure-create-form">
                    @csrf
                    <div class="row g-3"><div class="col-lg-7">
                        <label class="form-label" for="canvas-structure-name">اسم الهيكلية</label>
                        <input id="canvas-structure-name" name="name" class="form-control" value="هيكلية {{ $project->name }}" required maxlength="255">
                        <div class="form-text">ينشئ إصداراً مستقلاً بالمحرر الحر ويمكن حذفه دون التأثير في الطريقة الحالية.</div>
                    </div><div class="col-lg-5">
                        @include('admin.projects.structures._centers', ['centerInputIdPrefix' => 'canvas'])
                    </div></div>
                    <div class="d-flex justify-content-end mt-4"><button class="btn btn-primary" type="submit">إنشاء التصميم الحر <i class="bi bi-arrow-left ms-1"></i></button></div>
                </form>
            </div>
        </div>
    </div>
    @endif
@else
    <div class="card mb-3 structure-editor-heading"><div class="card-body py-3 d-flex flex-wrap justify-content-between align-items-center gap-3">
        <div><div class="text-muted small">{{ $project->name }}</div><strong>{{ $structure->name }}</strong></div>
        <div class="d-flex align-items-center gap-2">
            @if ($canCreateStructure)
                <form method="POST" action="{{ route('admin.projects.structure.canvas.create', $project) }}" onsubmit="return confirm('سيتم إنشاء إصدار تجريبي جديد بالمحرر الحر. متابعة؟')">@csrf<input type="hidden" name="name" value="{{ $structure->name }}"><button class="btn btn-outline-primary btn-sm" type="submit"><i class="bi bi-bounding-box-circles me-1"></i>إصدار حر جديد</button></form>
            @endif
            <label class="small text-muted mb-0" for="structure-version-select">الإصدار</label>
            <select id="structure-version-select" class="form-select form-select-sm structure-version-select">
                @foreach ($structure->versions as $item)
                    <option value="{{ route('admin.projects.structure.edit', [$project, 'version' => $item->id]) }}" @selected($version && $item->id === $version->id)>
                        الإصدار {{ $item->version_number }} — {{ ['draft' => 'مسودة', 'published' => 'منشور', 'archived' => 'مؤرشف'][$item->status] ?? $item->status }}
                    </option>
                @endforeach
            </select>
        </div>
    </div></div>

    @if ($version)
        <div class="row g-3">
            <div class="{{ $version->status === 'draft' && $canEditStructure ? 'col-12' : 'col-lg-8' }}">
                <div class="card"><div class="card-body">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <h2 class="h5 mb-0">الهيكلية التنظيمية</h2>
                        <span class="badge {{ $version->status === 'published' ? 'text-bg-success' : ($version->status === 'draft' ? 'text-bg-warning' : 'text-bg-secondary') }}">
                            {{ ['draft' => 'مسودة', 'published' => 'منشور', 'archived' => 'مؤرشف'][$version->status] }}
                        </span>
                    </div>
                    @if ($version->rootNodes->isEmpty() && !($version->status === 'draft' && $canEditStructure))
                        <div class="text-muted text-center py-5">لا تحتوي المسودة على عناصر بعد.</div>
                    @else
                        <ul class="nav nav-tabs structure-view-tabs mb-3" role="tablist">
                            @if ($version->status === 'draft' && $canEditStructure)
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
                                <button class="nav-link {{ $version->status !== 'draft' || !$canEditStructure ? 'active' : '' }}" data-bs-toggle="tab" data-bs-target="#structure-tree-pane" type="button" role="tab" aria-controls="structure-tree-pane" aria-selected="{{ $version->status !== 'draft' || !$canEditStructure ? 'true' : 'false' }}">
                                    <i class="bi bi-list-nested me-1"></i>إدارة الهيكلية
                                </button>
                            </li>
                        </ul>

                        <div class="tab-content">
                            @if ($version->status === 'draft' && $canEditStructure)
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
                            <div class="tab-pane fade {{ $version->status !== 'draft' || !$canEditStructure ? 'show active' : '' }}" id="structure-tree-pane" role="tabpanel" tabindex="0">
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
            <div class="{{ $version->status === 'draft' && $canEditStructure ? 'col-12' : 'col-lg-4' }}">
                @if ($version->status === 'draft')
                    @if ($canCreateStructure)
                    <div class="card mb-3"><div class="card-body">
                        <h2 class="h5">استيراد إصدار جديد</h2>
                        <p class="text-muted small">يدعم ملفات الهيكلية المنظمة وملفات Canvas؛ وينشئ مسودة جديدة مستقلة دون تغيير الإصدار المنشور.</p>
                        <form method="POST" action="{{ route('admin.projects.structure.import', $project) }}" enctype="multipart/form-data">
                            @csrf
                            <input type="file" name="structure_file" accept="application/json,.json" class="form-control form-control-sm mb-2" required>
                            @include('admin.projects.structures._centers', ['centerInputIdPrefix' => 'reimport-' . $version->id])
                            <button class="btn btn-outline-primary btn-sm" type="submit" onclick="return confirm('سيتم إنشاء مسودة جديدة من الملف. متابعة؟')"><i class="bi bi-upload me-1"></i>استيراد كمسودة جديدة</button>
                        </form>
                    </div></div>
                    @endif

                    @if ($canEditStructure)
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
                    @endif
                @else
                    <div class="card mb-3"><div class="card-body"><h2 class="h5">المراكز</h2>@forelse ($version->centers as $center)<span class="badge text-bg-light border me-1 mb-1">{{ $center->name }}</span>@empty<p class="text-muted small mb-0">لم تحدد مراكز.</p>@endforelse</div></div>
                    @if ($canCreateStructure)
                    <div class="card"><div class="card-body">
                        <h2 class="h5">تعديل هذا الإصدار</h2>
                        <p class="text-muted small">ينشئ النظام مسودة مستقلة ويحافظ على الإصدار الحالي دون تعديل.</p>
                        <form method="POST" action="{{ route('admin.projects.structure.clone', [$project, $version]) }}">@csrf
                            <button class="btn btn-outline-primary" type="submit"><i class="bi bi-copy me-1"></i>إنشاء مسودة منه</button>
                        </form>
                    </div></div>
                    @endif
                @endif

                @if ($canDeleteStructure)
                    <details class="card border-danger mt-3 structure-danger-zone"><summary class="card-header text-danger fw-semibold"><i class="bi bi-exclamation-triangle me-1"></i>منطقة الحذف</summary><div class="card-body">
                        <h2 class="h5 text-danger">خيارات الحذف</h2>
                        @if ($version->status !== 'published')
                            <p class="text-muted small">يمكن حذف هذا الإصدار فقط مع جميع عناصره، دون التأثير في بقية الإصدارات.</p>
                            <form method="POST" action="{{ route('admin.projects.structure.versions.destroy', [$project, $version]) }}" class="mb-3">
                                @csrf @method('DELETE')
                                <button class="btn btn-outline-danger btn-sm" type="submit" onclick="return confirm('سيتم حذف الإصدار {{ $version->version_number }} وجميع عناصره نهائياً. متابعة؟')">
                                    <i class="bi bi-trash me-1"></i>حذف الإصدار {{ $version->version_number }}
                                </button>
                            </form>
                        @else
                            <div class="alert alert-warning small py-2">الإصدار المنشور لا يُحذف منفرداً. يمكن نشر بديل أولاً، أو حذف الهيكلية كاملة أدناه.</div>
                        @endif

                        <hr>
                        <p class="text-danger small">حذف الهيكلية كاملة يحذف كل الإصدارات والعناصر والمراكز المرتبطة بها، بما فيها الإصدار المنشور.</p>
                        <form method="POST" action="{{ route('admin.projects.structure.destroy', $project) }}">
                            @csrf @method('DELETE')
                            <label class="form-label small" for="structure-delete-name">اكتب اسم الهيكلية للتأكيد: <strong>{{ $structure->name }}</strong></label>
                            <input id="structure-delete-name" name="structure_name" class="form-control form-control-sm mb-2" required autocomplete="off">
                            <button class="btn btn-danger btn-sm" type="submit" onclick="return confirm('تحذير: سيتم حذف الهيكلية كاملة بجميع إصداراتها ولن يمكن التراجع. متابعة؟')">
                                <i class="bi bi-trash3 me-1"></i>حذف الهيكلية كاملة
                            </button>
                        </form>
                    </div></details>
                @endif
            </div>
        </div>
    @endif
@endif
@endsection

@push('styles')
<style>
.structure-steps { display:grid; grid-template-columns:repeat(3,1fr); gap:.5rem; }
.structure-steps span { position:relative; display:flex; align-items:center; gap:.5rem; color:var(--bs-secondary-color); font-size:.82rem; }
.structure-steps span:not(:last-child)::after { content:''; height:2px; flex:1; background:var(--bs-border-color); }
.structure-steps b { width:28px; height:28px; display:grid; place-items:center; border-radius:50%; background:var(--bs-secondary-bg); }
.structure-steps .is-active { color:var(--bs-primary); font-weight:700; }
.structure-steps .is-active b { background:var(--bs-primary); color:#fff; }
.structure-source-card { width:100%; min-height:108px; display:flex; align-items:center; gap:1rem; padding:1rem; border:2px solid var(--bs-border-color); border-radius:.85rem; background:var(--bs-body-bg); color:inherit; text-align:start; transition:.15s ease; }
.structure-source-card:hover,.structure-source-card.is-active { border-color:var(--bs-primary); background:rgba(var(--bs-primary-rgb),.035); }
.structure-source-card > i:first-child { width:48px; height:48px; display:grid; place-items:center; flex:0 0 auto; border-radius:.75rem; background:rgba(var(--bs-primary-rgb),.1); color:var(--bs-primary); font-size:1.35rem; }
.structure-source-card span { flex:1; }
.structure-source-card strong,.structure-source-card small { display:block; }
.structure-source-card small { margin-top:.25rem; color:var(--bs-secondary-color); }
.structure-source-card__check { color:var(--bs-primary); opacity:0; }
.structure-source-card.is-active .structure-source-card__check { opacity:1; }
.structure-create-form { padding:1.25rem; border:1px solid var(--bs-border-color); border-radius:.85rem; background:rgba(var(--bs-secondary-rgb),.02); }
.structure-file-drop { min-height:125px; display:flex; flex-direction:column; align-items:center; justify-content:center; gap:.35rem; padding:1rem; border:2px dashed var(--bs-border-color); border-radius:.75rem; cursor:pointer; text-align:center; }
.structure-file-drop:hover { border-color:var(--bs-primary); background:rgba(var(--bs-primary-rgb),.035); }
.structure-file-drop > i { color:var(--bs-primary); font-size:1.75rem; }
.structure-file-drop small { color:var(--bs-secondary-color); }
.structure-version-select { width:min(270px,60vw); }
.structure-editor-heading { border-right:4px solid var(--bs-primary); }
.structure-danger-zone > summary { cursor:pointer; list-style:none; }
.structure-danger-zone > summary::-webkit-details-marker { display:none; }
.structure-danger-zone > summary::after { content:'+'; float:left; font-size:1.2rem; }
.structure-danger-zone[open] > summary::after { content:'−'; }
.structure-chart-viewport {
    overflow: auto;
    min-height: 420px;
    padding: 2rem 1rem;
    border: 1px solid var(--bs-border-color);
    border-radius: .5rem;
    background: linear-gradient(135deg, rgba(var(--bs-primary-rgb), .025), rgba(var(--bs-secondary-rgb), .015));
}
.structure-node-search { width: min(100%, 280px); }
.structure-editor-panel { position: sticky; top: 1rem; border-top:3px solid var(--bs-primary); }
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
.structure-designer { --designer-accent:#f36b21; --designer-secondary:#176985; --card-spacing:10px; font-family:Tajawal,sans-serif; }
.structure-designer h3 { margin:0 0 .65rem; color:var(--bs-emphasis-color); font-size:.82rem; font-weight:800; }
.structure-designer__toolbar { display:flex; flex-wrap:wrap; justify-content:space-between; align-items:center; gap:.75rem; margin-bottom:1rem; padding:.75rem 1rem; border:1px solid var(--bs-border-color); border-radius:.75rem; background:var(--bs-tertiary-bg); }
.structure-designer__workspace { display:grid; grid-template-columns:200px minmax(520px,1fr) 280px; gap:1rem; align-items:start; }
.structure-designer__settings,.structure-designer__inspector { position:sticky; top:1rem; max-height:calc(100vh - 2rem); overflow-y:auto; padding:.85rem; border:1px solid var(--bs-border-color); border-radius:.75rem; background:var(--bs-body-bg); }
.structure-designer__stage { min-width:0; padding:1rem; overflow:auto; border-radius:.75rem; background:#e6e9ed; }
.structure-artboard { position:relative; width:min(100%,760px); min-height:980px; margin:auto; padding:20px 24px 64px; overflow:hidden; background:#fff; box-shadow:0 5px 24px rgba(15,23,42,.16); color:#181818; }
.structure-artboard__project { position:relative; z-index:2; height:42px; display:flex; align-items:center; justify-content:center; margin:0 18px 14px; background:var(--designer-secondary); color:#fff; font-weight:800; }
.structure-artboard__leadership { position:relative; z-index:2; width:72%; margin:0 auto 1rem; }
.structure-artboard__columns { position:relative; z-index:2; display:grid; grid-template-columns:repeat(3,minmax(0,1fr)); gap:34px; direction:rtl; }
.structure-artboard__columns[data-layout="center-wide"] { grid-template-columns:1fr 1.35fr 1fr; }
.structure-artboard__columns[data-layout="sides-wide"] { grid-template-columns:1.2fr .8fr 1.2fr; }
.structure-artboard__footer { position:absolute; z-index:2; right:40px; bottom:18px; left:40px; padding:7px 12px; background:var(--designer-accent); color:#fff; font-size:12px; text-align:center; }
.structure-relations-layer { position:absolute; z-index:1; inset:0; width:100%; height:100%; overflow:visible; pointer-events:none; }
.structure-relation-line { fill:none; stroke:color-mix(in srgb,var(--designer-accent),#6b7280 35%); stroke-width:1.6; stroke-linecap:round; stroke-linejoin:round; opacity:.72; transition:opacity .15s,stroke-width .15s,stroke .15s; }
.structure-relation-line.is-related { stroke:var(--designer-accent); stroke-width:3; opacity:1; }
.structure-relation-line.is-dimmed { opacity:.15; }
.structure-designer.relations-hidden .structure-relations-layer { display:none; }
.structure-zone-label { display:block; margin-bottom:.35rem; color:#94a3b8; font-size:.65rem; text-align:center; }
.structure-dropzone { min-height:150px; display:flex; flex-direction:column; align-items:center; gap:var(--card-spacing); padding:.4rem; border:1px dashed transparent; border-radius:.65rem; transition:.15s ease; }
.structure-dropzone.is-leadership { min-height:80px; }
.structure-dropzone.is-dragover { border-color:var(--designer-accent); background:rgba(243,107,33,.08); }
.structure-dropzone__empty { display:none; margin:auto; color:var(--bs-secondary-color); font-size:.78rem; text-align:center; pointer-events:none; }
.structure-dropzone:not(:has(.structure-designer-node)) .structure-dropzone__empty { display:block; }
.structure-designer-node { position:relative; z-index:2; width:var(--node-width); display:flex; align-items:center; gap:.35rem; min-height:40px; padding:.45rem .55rem; border:1px solid var(--node-border); border-radius:var(--node-radius); background:var(--node-bg); color:var(--node-text); box-shadow:1px 2px 4px rgba(0,0,0,.16); cursor:grab; font-size:var(--node-size); font-weight:var(--node-weight); }
.structure-designer-node.is-dragging { opacity:.4; }
.structure-drag-ghost { position:fixed; z-index:1080; max-width:240px; padding:.45rem .7rem; border:1px solid var(--bs-primary); border-radius:.55rem; background:var(--bs-body-bg); box-shadow:0 10px 28px rgba(15,23,42,.22); pointer-events:none; opacity:.92; transform:translate(12px,12px); }
.structure-drop-indicator { position:fixed; z-index:1079; height:3px; border-radius:3px; background:var(--designer-accent,#f36b21); box-shadow:0 0 0 2px rgba(243,107,33,.14); pointer-events:none; }
body.is-structure-dragging { user-select:none; cursor:grabbing; }
.structure-designer-node.is-selected { border-color:var(--bs-primary); outline:3px solid rgba(var(--bs-primary-rgb),.14); }
.structure-designer-node:focus-visible { outline:3px solid rgba(var(--bs-primary-rgb),.25); }
.structure-designer-node__handle { padding:.3rem .1rem; color:var(--designer-accent); font-size:1.15rem; cursor:grab; touch-action:none; }
.structure-designer-node strong,.structure-designer-node small { display:block; line-height:1.3; }
.structure-designer-node strong { font-size:inherit; font-weight:inherit; }
.structure-designer-node small { color:color-mix(in srgb,var(--node-text),transparent 35%); font-size:.65em; }
.structure-designer-node__zone { width:66px; padding-inline:.25rem; font-size:.6rem; }
.structure-designer-node__add { padding:.1rem; color:var(--bs-primary); }
.structure-palette { min-height:100px; padding:.35rem; border-color:var(--bs-border-color); background:var(--bs-tertiary-bg); }
.structure-palette .structure-designer-node { --node-width:100% !important; }
.structure-node-editor .form-label { margin-bottom:.2rem; }
.structure-node-editor h3 { font-size:.9rem; }
@media (max-width: 767.98px) {
    .structure-steps span { font-size:0; }
    .structure-steps span b { font-size:.82rem; }
    .structure-chart-viewport { min-height: 340px; padding-inline: .5rem; }
    .structure-chart-node { width: 165px; }
    .structure-designer__workspace { grid-template-columns:1fr; }
    .structure-designer__settings,.structure-designer__inspector { position:static; }
    .structure-designer__stage { padding:.5rem; }
    .structure-artboard { min-width:650px; }
}
@media (min-width:768px) and (max-width:1199.98px){.structure-designer__workspace{grid-template-columns:170px minmax(520px,1fr)}.structure-designer__inspector{grid-column:1/-1;position:static;max-height:none;overflow:visible}.structure-node-editor form{display:grid;grid-template-columns:repeat(2,1fr);gap:.35rem .75rem}.structure-node-editor form>label,.structure-node-editor form>input,.structure-node-editor form>select,.structure-node-editor form>textarea,.structure-node-editor form>div{grid-column:auto}.structure-node-editor form>input[type=hidden]{display:none}.structure-inspector-fields{display:grid!important;grid-template-columns:repeat(4,1fr);gap:.75rem}.structure-inspector-fields h3,.structure-inspector-fields #style-node-title,.structure-inspector-fields hr,.structure-inspector-fields p,.structure-inspector-fields button{grid-column:1/-1}}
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
    const sourceButtons = [...document.querySelectorAll('[data-structure-source]')];
    const sourcePanels = [...document.querySelectorAll('[data-structure-panel]')];
    sourceButtons.forEach(button => button.addEventListener('click', function () {
        sourceButtons.forEach(item => item.classList.toggle('is-active', item === this));
        sourcePanels.forEach(panel => panel.classList.toggle('d-none', panel.dataset.structurePanel !== this.dataset.structureSource));
    }));
    const structureFile = document.getElementById('structure-file');
    if (structureFile) structureFile.addEventListener('change', function () {
        document.getElementById('structure-file-name').textContent = this.files[0]?.name || 'اضغط هنا لاختيار الملف';
    });
    const versionSelect = document.getElementById('structure-version-select');
    if (versionSelect) versionSelect.addEventListener('change', function () { window.location.href = this.value; });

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

    let saveLayoutChanges = async () => true;
    let hasUnsavedLayout = () => false;
    const designer = document.getElementById('structure-designer');
    if (designer) {
        const zones = [...designer.querySelectorAll('.structure-dropzone')];
        const cards = [...designer.querySelectorAll('.structure-designer-node')];
        let pointerDrag = null;
        let saveTimer = null;
        let layoutDirty = false;
        let saving = false;
        let historyIndex = 0;
        const history = [];
        const status = document.getElementById('layout-save-status');
        const saveButton = document.getElementById('save-structure-layout');
        const undoButton = document.getElementById('structure-layout-undo');
        const redoButton = document.getElementById('structure-layout-redo');
        const defaultDesign = {primary_color:'#f36b21',secondary_color:'#176985',font_family:'Tajawal',column_layout:'equal',card_spacing:10};
        const defaultNodeStyle = {background_color:'#ffffff',text_color:'#181818',border_color:'#ffad55',font_size:13,font_weight:500,border_radius:8,width_percent:100};
        let designConfig = {...defaultDesign, ...JSON.parse(designer.dataset.design || '{}')};
        let selectedStyleCard = null;
        const artboard = document.getElementById('structure-artboard');
        const relationsLayer = document.getElementById('structure-relations-layer');
        let relationFrame = null;
        const highlightRelations = nodeId => {
            if (!relationsLayer) return;
            relationsLayer.querySelectorAll('.structure-relation-line').forEach(line => {
                const related = nodeId && (line.dataset.parentId === String(nodeId) || line.dataset.childId === String(nodeId));
                line.classList.toggle('is-related', Boolean(related));
                line.classList.toggle('is-dimmed', Boolean(nodeId) && !related);
            });
        };
        const drawRelationships = () => {
            relationFrame = null;
            if (!artboard || !relationsLayer) return;
            const boardRect = artboard.getBoundingClientRect();
            relationsLayer.setAttribute('viewBox', `0 0 ${boardRect.width} ${boardRect.height}`);
            relationsLayer.replaceChildren();
            cards.filter(card => artboard.contains(card)).forEach(child => {
                const node = JSON.parse(child.dataset.node || '{}');
                const parentId = Number(child.dataset.parentId || node.parent_id || 0);
                if (!parentId) return;
                const parent = cards.find(card => Number(card.dataset.nodeId) === parentId && artboard.contains(card));
                if (!parent) return;
                const parentRect = parent.getBoundingClientRect();
                const childRect = child.getBoundingClientRect();
                const startX = parentRect.left - boardRect.left + parentRect.width / 2;
                const startY = parentRect.bottom - boardRect.top;
                const endX = childRect.left - boardRect.left + childRect.width / 2;
                const endY = childRect.top - boardRect.top;
                const path = document.createElementNS('http://www.w3.org/2000/svg', 'path');
                const clearance = 12;
                let d;
                if (endY > startY + clearance * 2) {
                    const midY = startY + (endY - startY) / 2;
                    d = `M ${startX} ${startY} L ${startX} ${midY} L ${endX} ${midY} L ${endX} ${endY}`;
                } else {
                    const direction = endX >= startX ? 1 : -1;
                    const sideX = Math.max(8, Math.min(boardRect.width - 8, startX + direction * Math.max(24, Math.abs(endX - startX) / 2)));
                    d = `M ${startX} ${startY} L ${startX} ${startY + clearance} L ${sideX} ${startY + clearance} L ${sideX} ${endY - clearance} L ${endX} ${endY - clearance} L ${endX} ${endY}`;
                }
                path.setAttribute('d', d);
                path.setAttribute('class', 'structure-relation-line');
                path.dataset.parentId = parent.dataset.nodeId;
                path.dataset.childId = child.dataset.nodeId;
                relationsLayer.appendChild(path);
            });
            highlightRelations(selectedStyleCard?.dataset.nodeId || null);
        };
        const requestRelationshipDraw = () => { if (relationFrame) cancelAnimationFrame(relationFrame); relationFrame = requestAnimationFrame(drawRelationships); };
        const readZones = () => Object.fromEntries(zones.map(zone => [zone.dataset.zone, [...zone.querySelectorAll('.structure-designer-node')].map(card => Number(card.dataset.nodeId))]));
        const readStyles = () => Object.fromEntries(cards.map(card => [card.dataset.nodeId, {...defaultNodeStyle, ...JSON.parse(card.dataset.style || '{}')} ]));
        const getState = () => ({zones:readZones(),design_config:{...designConfig},node_styles:readStyles()});
        const stateKey = state => JSON.stringify(state);
        const syncSelectors = () => cards.forEach(card => {
            card.querySelector('.structure-designer-node__zone').value = card.closest('.structure-dropzone').dataset.zone;
        });
        const updateHistoryButtons = () => { undoButton.disabled = historyIndex <= 0; redoButton.disabled = historyIndex >= history.length - 1; };
        const applyNodeStyle = (card, style) => {
            card.dataset.style = JSON.stringify(style);
            const map = {background_color:'--node-bg',text_color:'--node-text',border_color:'--node-border',font_size:'--node-size',font_weight:'--node-weight',border_radius:'--node-radius',width_percent:'--node-width'};
            Object.entries(map).forEach(([key, variable]) => card.style.setProperty(variable, style[key] + (['font_size','border_radius'].includes(key) ? 'px' : key === 'width_percent' ? '%' : '')));
        };
        const applyDesign = config => {
            designConfig = {...defaultDesign,...config};
            designer.style.setProperty('--designer-accent',designConfig.primary_color);
            designer.style.setProperty('--designer-secondary',designConfig.secondary_color);
            designer.style.setProperty('--card-spacing',designConfig.card_spacing + 'px');
            designer.style.fontFamily = `'${designConfig.font_family}', sans-serif`;
            designer.querySelector('.structure-artboard__columns').dataset.layout = designConfig.column_layout;
            designer.querySelectorAll('.js-design-setting').forEach(input => { input.value = designConfig[input.dataset.setting]; });
            document.getElementById('design-spacing-value').textContent = designConfig.card_spacing;
        };
        const applyState = state => {
            Object.entries(state.zones).forEach(([zoneName, ids]) => {
                const zone = designer.querySelector(`[data-zone="${zoneName}"]`);
                ids.forEach(id => {
                    const card = designer.querySelector(`[data-node-id="${id}"]`);
                    if (card) zone.insertBefore(card, zone.querySelector('.structure-dropzone__empty'));
                });
            });
            applyDesign(state.design_config);
            Object.entries(state.node_styles).forEach(([id, style]) => { const card = designer.querySelector(`[data-node-id="${id}"]`); if (card) applyNodeStyle(card, style); });
            syncSelectors();
            requestRelationshipDraw();
        };
        const rememberState = () => {
            const state = getState();
            if (stateKey(history[historyIndex]) === stateKey(state)) return false;
            history.splice(historyIndex + 1);
            history.push(state);
            historyIndex = history.length - 1;
            updateHistoryButtons();
            return true;
        };
        const markLayoutDirty = () => {
            layoutDirty = true;
            status.className = 'small text-warning';
            status.innerHTML = '<i class="bi bi-cloud-arrow-up me-1"></i>تغييرات غير محفوظة';
            clearTimeout(saveTimer);
            saveTimer = setTimeout(() => saveLayoutChanges(), 800);
        };
        const insertionTarget = (zone, card, clientY) => {
            const siblings = [...zone.querySelectorAll('.structure-designer-node:not(.is-dragging)')];
            return siblings.find(item => clientY < item.getBoundingClientRect().top + item.offsetHeight / 2) || null;
        };
        const insertAtPointer = (zone, card, clientY) => {
            const next = insertionTarget(zone, card, clientY);
            zone.insertBefore(card, next || zone.querySelector('.structure-dropzone__empty'));
            requestRelationshipDraw();
        };
        const dragIndicator = document.createElement('div');
        dragIndicator.className = 'structure-drop-indicator d-none';
        document.body.appendChild(dragIndicator);
        const clearDropFeedback = () => {
            zones.forEach(zone => zone.classList.remove('is-dragover'));
            dragIndicator.classList.add('d-none');
        };
        const updateDropFeedback = (zone, card, clientY) => {
            clearDropFeedback();
            if (!zone) return;
            zone.classList.add('is-dragover');
            const next = insertionTarget(zone, card, clientY);
            const reference = next?.getBoundingClientRect();
            const zoneRect = zone.getBoundingClientRect();
            const top = reference ? reference.top - 3 : Math.min(zoneRect.bottom - 5, Math.max(zoneRect.top + 5, clientY));
            dragIndicator.style.left = `${zoneRect.left + 6}px`;
            dragIndicator.style.top = `${top}px`;
            dragIndicator.style.width = `${Math.max(20, zoneRect.width - 12)}px`;
            dragIndicator.classList.remove('d-none');
        };
        const autoScroll = clientY => {
            const edge = 70;
            const speed = 16;
            const stage = designer.querySelector('.structure-designer__stage');
            const rect = stage.getBoundingClientRect();
            if (clientY < rect.top + edge) stage.scrollTop -= speed;
            else if (clientY > rect.bottom - edge) stage.scrollTop += speed;
            if (clientY < edge) window.scrollBy(0, -speed);
            else if (clientY > window.innerHeight - edge) window.scrollBy(0, speed);
        };
        const finishPointerDrag = (event, cancelled = false) => {
            if (!pointerDrag || event.pointerId !== pointerDrag.pointerId) return;
            const drag = pointerDrag;
            pointerDrag = null;
            drag.handle.releasePointerCapture?.(event.pointerId);
            drag.card.classList.remove('is-dragging');
            drag.ghost?.remove();
            document.body.classList.remove('is-structure-dragging');
            clearDropFeedback();
            if (drag.started && !cancelled) {
                const target = document.elementFromPoint(event.clientX, event.clientY)?.closest('.structure-dropzone');
                if (target && designer.contains(target)) insertAtPointer(target, drag.card, event.clientY);
                syncSelectors();
                if (stateKey(drag.startState) !== stateKey(getState()) && rememberState()) markLayoutDirty();
                drag.card.dataset.justDragged = '1';
                setTimeout(() => delete drag.card.dataset.justDragged, 0);
            }
        };
        cards.forEach(card => {
            const handle = card.querySelector('.structure-designer-node__handle');
            handle.addEventListener('pointerdown', event => {
                if (event.button !== 0 || !event.isPrimary) return;
                handle.setPointerCapture?.(event.pointerId);
                pointerDrag = {card, handle, pointerId:event.pointerId, startX:event.clientX, startY:event.clientY, started:false, startState:getState(), ghost:null};
                event.preventDefault();
            });
            handle.addEventListener('pointermove', event => {
                if (!pointerDrag || event.pointerId !== pointerDrag.pointerId) return;
                const distance = Math.hypot(event.clientX - pointerDrag.startX, event.clientY - pointerDrag.startY);
                if (!pointerDrag.started && distance < 6) return;
                if (!pointerDrag.started) {
                    pointerDrag.started = true;
                    card.classList.add('is-dragging');
                    document.body.classList.add('is-structure-dragging');
                    pointerDrag.ghost = document.createElement('div');
                    pointerDrag.ghost.className = 'structure-drag-ghost';
                    pointerDrag.ghost.textContent = JSON.parse(card.dataset.node || '{}').title || 'عنصر';
                    document.body.appendChild(pointerDrag.ghost);
                }
                pointerDrag.ghost.style.left = `${event.clientX}px`;
                pointerDrag.ghost.style.top = `${event.clientY}px`;
                pointerDrag.ghost.style.setProperty('--designer-accent', designConfig.primary_color);
                const target = document.elementFromPoint(event.clientX, event.clientY)?.closest('.structure-dropzone');
                updateDropFeedback(target && designer.contains(target) ? target : null, card, event.clientY);
                autoScroll(event.clientY);
            });
            handle.addEventListener('pointerup', event => finishPointerDrag(event));
            handle.addEventListener('pointercancel', event => finishPointerDrag(event, true));
            card.querySelector('.structure-designer-node__zone').addEventListener('change', function () {
                const before = stateKey(getState());
                const target = designer.querySelector(`[data-zone="${this.value}"]`);
                target.insertBefore(card, target.querySelector('.structure-dropzone__empty'));
                syncSelectors();
                if (before !== stateKey(getState()) && rememberState()) markLayoutDirty();
            });
        });
        const showStyleInspector = card => {
            selectedStyleCard = card;
            const style = {...defaultNodeStyle,...JSON.parse(card.dataset.style || '{}')};
            document.querySelector('.structure-inspector-empty').classList.add('d-none');
            document.querySelector('.structure-inspector-fields').classList.remove('d-none');
            document.getElementById('style-node-title').textContent = JSON.parse(card.dataset.node).title;
            document.querySelectorAll('.js-node-style').forEach(input => { input.value = style[input.dataset.style]; });
            highlightRelations(card.dataset.nodeId);
        };
        cards.forEach(card => card.addEventListener('click', event => { if (card.dataset.justDragged || event.target.closest('select,button')) return; showStyleInspector(card); }));
        document.querySelectorAll('.js-node-style').forEach(input => input.addEventListener('input', function () {
            if (!selectedStyleCard) return;
            const style = {...defaultNodeStyle,...JSON.parse(selectedStyleCard.dataset.style || '{}')};
            style[this.dataset.style] = ['font_size','font_weight','border_radius','width_percent'].includes(this.dataset.style) ? Number(this.value) : this.value;
            applyNodeStyle(selectedStyleCard, style);
            requestRelationshipDraw();
            rememberState(); markLayoutDirty();
        }));
        document.querySelectorAll('.js-design-setting').forEach(input => input.addEventListener('input', function () {
            designConfig[this.dataset.setting] = this.dataset.setting === 'card_spacing' ? Number(this.value) : this.value;
            applyDesign(designConfig); rememberState(); markLayoutDirty();
        }));
        document.getElementById('reset-design-theme').addEventListener('click', () => { applyDesign(defaultDesign); rememberState(); markLayoutDirty(); });
        document.getElementById('reset-node-style').addEventListener('click', () => { if (!selectedStyleCard) return; applyNodeStyle(selectedStyleCard, defaultNodeStyle); showStyleInspector(selectedStyleCard); rememberState(); markLayoutDirty(); });
        document.getElementById('toggle-structure-relations').addEventListener('click', function () {
            const hidden = designer.classList.toggle('relations-hidden');
            this.classList.toggle('active', !hidden);
            this.setAttribute('aria-pressed', hidden ? 'false' : 'true');
        });
        designer.addEventListener('structure:clear-selection', () => {
            selectedStyleCard = null;
            highlightRelations(null);
            document.querySelector('.structure-inspector-empty').classList.remove('d-none');
            document.querySelector('.structure-inspector-fields').classList.add('d-none');
        });
        applyDesign(designConfig);
        syncSelectors();
        requestRelationshipDraw();
        if ('ResizeObserver' in window) new ResizeObserver(requestRelationshipDraw).observe(artboard);
        window.addEventListener('resize', requestRelationshipDraw);
        history.push(getState());
        updateHistoryButtons();

        saveLayoutChanges = async () => {
            if (!layoutDirty || saving) return !layoutDirty;
            clearTimeout(saveTimer);
            saving = true;
            const snapshot = getState();
            const payload = {...snapshot, version_updated_at: designer.dataset.versionUpdatedAt};
            const sentState = stateKey(snapshot);
            saveButton.disabled = true;
            status.className = 'small text-muted';
            status.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span>جارٍ الحفظ...';
            try {
                const response = await fetch(designer.dataset.saveUrl, {
                    method: 'PUT',
                    headers: {'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content},
                    body: JSON.stringify(payload),
                });
                const result = await response.json();
                if (!response.ok) throw new Error(result.message || 'تعذر حفظ التوزيع.');
                designer.dataset.versionUpdatedAt = result.version_updated_at;
                const versionInput = document.getElementById('node-version-updated-at');
                if (versionInput) versionInput.value = result.version_updated_at;
                layoutDirty = sentState !== stateKey(getState());
                status.className = layoutDirty ? 'small text-warning' : 'small text-success';
                status.innerHTML = layoutDirty ? '<i class="bi bi-cloud-arrow-up me-1"></i>تغييرات جديدة بانتظار الحفظ' : '<i class="bi bi-cloud-check me-1"></i>تم الحفظ تلقائياً';
                if (layoutDirty) saveTimer = setTimeout(() => saveLayoutChanges(), 300);
                return true;
            } catch (error) {
                status.className = 'small text-danger';
                status.textContent = error.message;
                return false;
            } finally {
                saving = false;
                saveButton.disabled = false;
            }
        };
        hasUnsavedLayout = () => layoutDirty;
        saveButton.addEventListener('click', saveLayoutChanges);
        undoButton.addEventListener('click', () => { if (historyIndex <= 0) return; historyIndex--; applyState(history[historyIndex]); updateHistoryButtons(); markLayoutDirty(); });
        redoButton.addEventListener('click', () => { if (historyIndex >= history.length - 1) return; historyIndex++; applyState(history[historyIndex]); updateHistoryButtons(); markLayoutDirty(); });
    }

    const form = document.getElementById('structure-node-form');
    if (!form) return;
    const fields = {id: 'node-id', parent_id: 'node-parent', type: 'node-type', title: 'node-title', required_count: 'node-count', sort_order: 'node-order', notes: 'node-notes', external_entity: 'node-external'};
    const cancel = document.getElementById('cancel-node-edit');
    const newNodeButton = document.getElementById('new-structure-node');
    const formHint = document.getElementById('node-form-hint');
    const nodeStatus = document.getElementById('node-save-status');
    let nodeDirty = false;
    const resetNodeForm = (focus = false) => {
        form.reset();
        document.getElementById('node-id').value = '';
        document.getElementById('node-order').value = '1';
        document.getElementById('node-form-title').textContent = 'عنصر جديد';
        formHint.textContent = 'أدخل البيانات ثم احفظ العنصر';
        document.querySelectorAll('.structure-designer-node').forEach(card => card.classList.remove('is-selected'));
        designer?.dispatchEvent(new CustomEvent('structure:clear-selection'));
        cancel.classList.add('d-none');
        nodeStatus.className = 'badge text-bg-light border';
        nodeStatus.textContent = 'جاهز';
        nodeDirty = false;
        if (focus) document.getElementById('node-title').focus();
    };
    const loadNode = node => {
        Object.entries(fields).forEach(([key, elementId]) => { document.getElementById(elementId).value = node[key] ?? ''; });
        document.getElementById('node-form-title').textContent = 'خصائص: ' + node.title;
        formHint.textContent = 'عدّل البيانات ثم اضغط حفظ';
        cancel.classList.remove('d-none');
        document.querySelectorAll('.structure-designer-node').forEach(card => card.classList.toggle('is-selected', Number(card.dataset.nodeId) === Number(node.id)));
        nodeDirty = false;
    };
    document.querySelectorAll('.js-edit-structure-node').forEach(button => button.addEventListener('click', function () { loadNode(JSON.parse(this.dataset.node)); }));
    document.querySelectorAll('.js-select-designer-node').forEach(card => {
        card.addEventListener('click', event => { if (event.target.closest('select,button')) return; loadNode(JSON.parse(card.dataset.node)); });
        card.addEventListener('keydown', event => { if (event.key === 'Enter' || event.key === ' ') { event.preventDefault(); loadNode(JSON.parse(card.dataset.node)); } });
    });
    document.querySelectorAll('.js-add-structure-child').forEach(button => button.addEventListener('click', function (event) {
        event.stopPropagation();
        form.reset();
        document.getElementById('node-id').value = '';
        document.getElementById('node-parent').value = this.dataset.parentId;
        document.getElementById('node-order').value = '1';
        document.getElementById('node-form-title').textContent = 'إضافة عنصر تابع لـ ' + this.dataset.parentTitle;
        formHint.textContent = 'سيظهر العنصر الجديد بعد حفظه';
        cancel.classList.remove('d-none');
        document.getElementById('node-title').focus();
    }));
    newNodeButton.addEventListener('click', () => resetNodeForm(true));
    form.addEventListener('input', () => { nodeDirty = true; nodeStatus.className = 'badge text-bg-warning'; nodeStatus.textContent = 'غير محفوظ'; });
    form.addEventListener('submit', async function (event) {
        event.preventDefault();
        if (hasUnsavedLayout() && !await saveLayoutChanges()) return;
        const editingId = document.getElementById('node-id').value;
        nodeStatus.className = 'badge text-bg-light border';
        nodeStatus.textContent = 'جارٍ الحفظ';
        try {
            const response = await fetch(form.action, {method:'POST', headers:{'Accept':'application/json','X-CSRF-TOKEN':document.querySelector('meta[name="csrf-token"]').content}, body:new FormData(form)});
            const result = await response.json();
            if (!response.ok) throw new Error(result.message || Object.values(result.errors || {}).flat()[0] || 'تعذر حفظ العنصر.');
            nodeDirty = false;
            nodeStatus.className = 'badge text-bg-success';
            nodeStatus.textContent = 'تم الحفظ';
            document.getElementById('node-version-updated-at').value = result.version_updated_at;
            if (designer) designer.dataset.versionUpdatedAt = result.version_updated_at;
            if (!editingId) { window.location.reload(); return; }
            const card = document.querySelector(`.structure-designer-node[data-node-id="${result.node.id}"]`);
            if (card) {
                card.dataset.node = JSON.stringify(result.node);
                card.dataset.parentId = result.node.parent_id || '';
                card.querySelector('strong').textContent = result.node.title;
                card.querySelector('small').textContent = document.getElementById('node-type').selectedOptions[0].text + (result.node.required_count !== null ? ' · العدد ' + result.node.required_count : '');
                card.setAttribute('aria-label', 'تعديل ' + result.node.title);
                if (card.classList.contains('is-selected')) document.getElementById('style-node-title').textContent = result.node.title;
                if (designer) requestAnimationFrame(() => window.dispatchEvent(new Event('resize')));
            }
            document.getElementById('node-form-title').textContent = 'خصائص: ' + result.node.title;
        } catch (error) {
            nodeStatus.className = 'badge text-bg-danger';
            nodeStatus.textContent = 'فشل الحفظ';
            formHint.textContent = error.message;
        }
    });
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
    cancel.addEventListener('click', () => resetNodeForm());
    window.addEventListener('beforeunload', event => { if (!nodeDirty && !hasUnsavedLayout()) return; event.preventDefault(); event.returnValue = ''; });
});
</script>
@endpush
