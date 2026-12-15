@extends('admin.layouts.master')

@section('title', 'هيكليات المشاريع')

@section('content')
<x-page-header title="هيكليات المشاريع" description="عرض حالة الهيكليات التنظيمية لجميع المشاريع والوصول إلى العرض والتحرير والاستيراد"
               :breadcrumb="[['label' => 'المشاريع'], ['label' => 'هيكليات المشاريع']]" />

<div class="row g-2 mb-3 structure-summary">
    @foreach ([
        ['key' => '', 'label' => 'كل المشاريع', 'value' => $summary['total'], 'icon' => 'bi-folder2-open', 'class' => 'primary'],
        ['key' => 'published', 'label' => 'هيكلية منشورة', 'value' => $summary['published'], 'icon' => 'bi-patch-check', 'class' => 'success'],
        ['key' => 'draft', 'label' => 'مسودات قيد العمل', 'value' => $summary['draft'], 'icon' => 'bi-pencil-square', 'class' => 'warning'],
        ['key' => 'without', 'label' => 'دون هيكلية', 'value' => $summary['without'], 'icon' => 'bi-diagram-3', 'class' => 'secondary'],
    ] as $stat)
        <div class="col-6 col-xl-3">
            <a href="{{ route('admin.projects.structures.index', array_filter(['structure' => $stat['key']])) }}" class="card h-100 text-decoration-none structure-stat {{ request('structure', '') === $stat['key'] ? 'is-active' : '' }}">
                <div class="card-body d-flex align-items-center gap-3 py-3">
                    <span class="structure-stat__icon text-bg-{{ $stat['class'] }}"><i class="bi {{ $stat['icon'] }}"></i></span>
                    <span><strong class="d-block fs-4 lh-1">{{ $stat['value'] }}</strong><small class="text-muted">{{ $stat['label'] }}</small></span>
                </div>
            </a>
        </div>
    @endforeach
</div>

<div class="card mb-3 structure-filter-card"><div class="card-body">
    <form method="GET" class="row g-2 align-items-end">
        <div class="col-md-6">
            <label class="form-label" for="structure-search">بحث عن مشروع</label>
            <input id="structure-search" name="search" value="{{ request('search') }}" class="form-control" placeholder="اسم المشروع">
        </div>
        <div class="col-md-3">
            <label class="form-label" for="structure-filter">حالة الهيكلية</label>
            <select id="structure-filter" name="structure" class="form-select">
                <option value="">الكل</option>
                <option value="with" @selected(request('structure') === 'with')>لديها هيكلية</option>
                <option value="published" @selected(request('structure') === 'published')>لديها إصدار منشور</option>
                <option value="draft" @selected(request('structure') === 'draft')>لديها مسودة</option>
                <option value="without" @selected(request('structure') === 'without')>دون هيكلية</option>
            </select>
        </div>
        <div class="col-md-3 d-flex gap-2">
            <button class="btn btn-primary flex-grow-1" type="submit"><i class="bi bi-search me-1"></i>تصفية</button>
            <a class="btn btn-outline-secondary" href="{{ route('admin.projects.structures.index') }}">إعادة</a>
        </div>
    </form>
</div></div>

<div class="row g-3">
    @forelse ($projects as $item)
        @php
            $versions = $item->structure?->versions ?? collect();
            $canCreateStructure = \App\Helpers\PermissionHelper::can(auth()->user(), \App\Models\Admin\ProjectStructure::class, 'create', null, null, $item->id);
            $canEditStructure = \App\Helpers\PermissionHelper::can(auth()->user(), \App\Models\Admin\ProjectStructure::class, 'edit', null, null, $item->id);
            $canDeleteStructure = \App\Helpers\PermissionHelper::can(auth()->user(), \App\Models\Admin\ProjectStructure::class, 'delete', null, null, $item->id);
            $canManageStructure = $canCreateStructure || $canEditStructure || $canDeleteStructure;
            $published = $versions->firstWhere('status', 'published');
            $draft = $canManageStructure ? $versions->firstWhere('status', 'draft') : null;
            $displayVersion = $canManageStructure ? ($draft ?? $published ?? $versions->first()) : $published;
            $status = $draft ? 'draft' : ($published ? 'published' : ($item->structure ? 'empty' : 'without'));
        @endphp
        <div class="col-xl-4 col-md-6">
            <article class="card h-100 structure-project-card">
                <div class="card-body d-flex flex-column">
                    <div class="d-flex justify-content-between gap-2 mb-3">
                        <div>
                            <div class="text-muted small">{{ $item->path?->name ?? 'دون مسار' }}</div>
                            <h2 class="h5 mb-0">{{ $item->name }}</h2>
                        </div>
                        <span class="badge align-self-start {{ ['draft' => 'text-bg-warning', 'published' => 'text-bg-success', 'empty' => 'text-bg-light border', 'without' => 'text-bg-secondary'][$status] }}">
                            {{ ['draft' => 'مسودة قيد العمل', 'published' => 'منشورة', 'empty' => 'دون إصدار منشور', 'without' => 'غير منشأة'][$status] }}
                        </span>
                    </div>

                    @if ($item->structure)
                        <div class="small text-muted mb-3">
                            <div>{{ $item->structure->name }}</div>
                            <div class="mt-1">
                                @if ($published)<span class="badge text-bg-success">منشور v{{ $published->version_number }}</span>@endif
                                @if ($draft)<span class="badge text-bg-warning">مسودة v{{ $draft->version_number }}</span>@endif
                                <span class="badge text-bg-light border">{{ $displayVersion?->nodes?->count() ?? 0 }} عنصر</span>
                            </div>
                        </div>
                    @else
                        <p class="text-muted small mb-3">يمكن إنشاء هيكلية فارغة أو استيراد ملف JSON لهذا المشروع.</p>
                    @endif

                    <div class="d-flex gap-2 mt-auto">
                        @if ($draft && $canManageStructure)
                            <a class="btn btn-sm btn-primary flex-grow-1" href="{{ route('admin.projects.structure.edit', [$item, 'version' => $draft->id]) }}"><i class="bi bi-pencil-square me-1"></i>متابعة المسودة</a>
                        @elseif ($published)
                            <a class="btn btn-sm btn-primary flex-grow-1" href="{{ route('admin.projects.structure.show', [$item, 'version' => $published->id]) }}"><i class="bi bi-diagram-3 me-1"></i>عرض الهيكلية</a>
                        @elseif (!$item->structure && $canCreateStructure)
                            <a class="btn btn-sm btn-primary flex-grow-1" href="{{ route('admin.projects.structure.edit', $item) }}"><i class="bi bi-plus-lg me-1"></i>إنشاء هيكلية</a>
                        @endif
                        @if ($canManageStructure && $item->structure)
                            <a class="btn btn-sm btn-outline-secondary" title="إدارة الهيكلية والإصدارات" href="{{ route('admin.projects.structure.edit', [$item, 'version' => $displayVersion?->id]) }}"><i class="bi bi-gear"></i></a>
                        @endif
                    </div>
                </div>
            </article>
        </div>
    @empty
        <div class="col-12"><x-empty-state icon="bi-diagram-3" title="لا توجد مشاريع مطابقة" hint="غيّر معايير البحث أو أضف مشروعاً جديداً." /></div>
    @endforelse
</div>
@endsection

@push('styles')
<style>
.structure-project-card { transition: transform .15s ease, box-shadow .15s ease; }
.structure-project-card:hover { transform: translateY(-2px); box-shadow: 0 .5rem 1.2rem rgba(20,31,51,.08); }
.structure-stat { border-color:transparent; color:inherit; transition:.15s ease; }
.structure-stat:hover,.structure-stat.is-active { border-color:rgba(var(--bs-primary-rgb),.45); box-shadow:0 .25rem .8rem rgba(20,31,51,.07); }
.structure-stat__icon { width:42px; height:42px; display:grid; place-items:center; border-radius:.75rem; font-size:1.15rem; }
.structure-filter-card { position:sticky; top:.5rem; z-index:5; }
</style>
@endpush
