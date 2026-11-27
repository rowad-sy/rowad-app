@extends('admin.layouts.master')

@section('title', 'التقويم الشهري للخطة الإعلامية')

@section('content')
<x-page-header title="التقويم الشهري للخطة الإعلامية"
               description="عرض فعاليات جميع المراكز والمشاريع، مع تحديث تلقائي كل 30 ثانية. يشير اللون الأحمر إلى تداخل المواعيد."
               :breadcrumb="[['label' => 'الخطة الإعلامية', 'url' => route('admin.media-plans.index')], ['label' => 'التقويم الشهري']]">
    <a href="{{ route('admin.media-plans.index') }}" class="btn btn-outline-secondary">قائمة الخطط</a>
</x-page-header>

<div class="table-container p-3">
    <div class="row g-2 mb-3">
        <div class="col-md-4">
            <label class="form-label small" for="media-calendar-center">المركز</label>
            <select id="media-calendar-center" class="form-select form-select-sm">
                <option value="">جميع المراكز</option>
                @foreach (\App\Models\Admin\Center::orderBy('name')->get() as $center)
                    <option value="{{ $center->id }}">{{ $center->name }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-md-4">
            <label class="form-label small" for="media-calendar-project">المشروع</label>
            <select id="media-calendar-project" class="form-select form-select-sm">
                <option value="">جميع المشاريع</option>
                @foreach (\App\Models\Admin\Project::ordered()->get() as $project)
                    <option value="{{ $project->id }}">{{ $project->name }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-md-4">
            <label class="form-label small" for="media-calendar-status">الحالة</label>
            <select id="media-calendar-status" class="form-select form-select-sm">
                <option value="">جميع الحالات</option>
                @foreach (\App\Models\Admin\MediaPlan::STATUSES as $key => $label)
                    <option value="{{ $key }}">{{ $label }}</option>
                @endforeach
            </select>
        </div>
    </div>
    <div id="media-plan-calendar" data-feed-url="{{ route('admin.media-plans.calendar.feed') }}"></div>
    <div class="d-flex gap-3 flex-wrap small text-muted mt-3">
        <span><i class="bi bi-circle-fill text-danger me-1"></i> يوجد تداخل في الموعد</span>
        <span><i class="bi bi-circle-fill text-secondary me-1"></i> مسودة</span>
        <span><i class="bi bi-circle-fill text-primary me-1"></i> خطة محالة أو معتمدة</span>
    </div>
</div>
@endsection
