@extends('admin.layouts.master')

@section('title', 'هيكليات المشاريع')

@section('content')
<x-page-header title="هيكليات المشاريع" description="عرض حالة الهيكليات التنظيمية لجميع المشاريع والوصول إلى العرض والتحرير والاستيراد"
               :breadcrumb="[['label' => 'المشاريع'], ['label' => 'هيكليات المشاريع']]" />

<div class="card mb-3"><div class="card-body">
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
            $published = $versions->firstWhere('status', 'published');
            $draft = $versions->firstWhere('status', 'draft');
            $displayVersion = $draft ?? $published ?? $versions->first();
        @endphp
        <div class="col-xl-4 col-md-6">
            <article class="card h-100 structure-project-card">
                <div class="card-body d-flex flex-column">
                    <div class="d-flex justify-content-between gap-2 mb-2">
                        <div>
                            <div class="text-muted small">{{ $item->path?->name ?? 'دون مسار' }}</div>
                            <h2 class="h5 mb-0">{{ $item->name }}</h2>
                        </div>
                        @if ($item->structure)
                            <span class="badge text-bg-success align-self-start">موجودة</span>
                        @else
                            <span class="badge text-bg-secondary align-self-start">غير منشأة</span>
                        @endif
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

                    <div class="d-flex flex-wrap gap-2 mt-auto">
                        @if ($item->structure && $displayVersion)
                            <a class="btn btn-sm btn-primary" href="{{ route('admin.projects.structure.show', [$item, 'version' => $displayVersion->id]) }}"><i class="bi bi-diagram-3 me-1"></i>عرض</a>
                        @endif
                        @if (\App\Helpers\PermissionHelper::can(auth()->user(), \App\Models\Admin\Project::class, 'edit', $item->id, null, $item->id))
                            <a class="btn btn-sm btn-outline-primary" href="{{ route('admin.projects.structure.edit', [$item, 'version' => $draft?->id]) }}"><i class="bi bi-pencil me-1"></i>{{ $item->structure ? 'تحرير / استيراد' : 'إنشاء / استيراد' }}</a>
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
</style>
@endpush
