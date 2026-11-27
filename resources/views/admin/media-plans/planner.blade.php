@extends('admin.layouts.master')

@section('title', 'إنشاء خطة من التقويم — تجريبي')

@section('content')
<x-page-header title="إنشاء خطة من التقويم"
               description="ميزة تجريبية: اسحب على الفترة الزمنية لإضافة فعالية إلى حزمة مسودة. يتحدث التقويم تلقائياً كل 30 ثانية."
               :breadcrumb="[['label' => 'الخطة الإعلامية', 'url' => route('admin.media-plans.index')], ['label' => 'إنشاء من التقويم']]">
    <a href="{{ route('admin.media-plans.calendar') }}" class="btn btn-outline-primary">التقويم الشهري</a>
</x-page-header>

<div class="row g-3">
    <div class="col-lg-9">
        <div class="table-container p-3">
            <div class="row g-2 mb-3">
                <div class="col-md-6">
                    <label class="form-label small" for="planner-center-filter">عرض مركز</label>
                    <select id="planner-center-filter" class="form-select form-select-sm">
                        <option value="">جميع المراكز</option>
                        @foreach ($centers as $center)
                            <option value="{{ $center->id }}">{{ $center->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-6">
                    <label class="form-label small" for="planner-project-filter">عرض مشروع</label>
                    <select id="planner-project-filter" class="form-select form-select-sm">
                        <option value="">جميع المشاريع</option>
                        @foreach ($projects as $project)
                            <option value="{{ $project->id }}">{{ $project->name }}</option>
                        @endforeach
                    </select>
                </div>
            </div>
            <div id="media-plan-planner-calendar"
                 data-feed-url="{{ route('admin.media-plans.calendar.feed') }}"
                 data-default-project="{{ $defaultProjectId ?? '' }}"
                 data-store-url="{{ route('admin.media-plans.planner.events.store') }}"
                 data-move-url-template="{{ route('admin.media-plans.planner.events.move', ['event' => '__EVENT__']) }}"
                 data-submit-url-template="{{ route('admin.media-plans.planner.submit', ['plan' => '__PLAN__']) }}"></div>
        </div>
    </div>
    <div class="col-lg-3">
        <div class="table-container p-3 sticky-lg-top" style="top:1rem">
            <h5 class="mb-2"><i class="bi bi-collection me-1"></i> الحزمة قيد الإعداد</h5>
            <label class="form-label small" for="planner-draft-select">استكمال مسودة محفوظة</label>
            <select id="planner-draft-select" class="form-select form-select-sm mb-3">
                <option value="">إنشاء حزمة جديدة من التقويم</option>
                @foreach ($drafts as $draft)
                    <option value="{{ $draft->id }}" data-project="{{ $draft->project_id }}" data-count="{{ $draft->events_count }}">
                        #{{ $draft->id }} — {{ $draft->month_date->locale('ar')->translatedFormat('F Y') }} ({{ $draft->events_count }})
                    </option>
                @endforeach
            </select>
            <div id="planner-active-draft" class="alert alert-secondary small d-none mb-3"></div>
            <p class="small text-muted">تُحفظ كل فعالية تضيفها مباشرة ضمن مسودة الحزمة. يمكنك العودة إليها لاحقًا ثم إحالة الحزمة كاملة مرة واحدة.</p>
            <a id="planner-save-draft" class="btn btn-outline-primary w-100 mb-2 d-none" href="#">
                <i class="bi bi-save me-1"></i> حفظ كمسودة والعودة للحزمة
            </a>
            <button id="planner-submit" class="btn btn-primary w-100" disabled>
                <i class="bi bi-send me-1"></i> إحالة الحزمة للاعتماد
            </button>
            <div id="planner-feedback" class="mt-2" aria-live="polite"></div>
            <hr>
            <div class="small text-muted">
                <div><span class="badge bg-secondary">مسودة</span> غير محالة</div>
                <div class="mt-1"><span class="badge bg-danger">تعارض</span> تداخل زمني في المركز</div>
                <div class="mt-2">يمكن سحب الفعالية غير المعتمدة لتغيير موعدها. لا يمكن تعديل الحزمة بعد اعتمادها.</div>
            </div>
        </div>
    </div>
</div>

<div class="modal fade" id="planner-event-modal" tabindex="-1" aria-labelledby="planner-event-modal-title" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-scrollable">
        <div class="modal-content">
            <form id="planner-event-form">
                <div class="modal-header">
                    <h5 class="modal-title" id="planner-event-modal-title">إضافة فعالية إلى الحزمة</h5>
                    <button type="button" class="btn-close ms-0" data-bs-dismiss="modal" aria-label="إغلاق"></button>
                </div>
                <div class="modal-body">
                    <div id="planner-modal-error" class="alert alert-danger d-none"></div>
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label">اسم الفعالية <span class="text-danger">*</span></label>
                            <input name="event_name" class="form-control" maxlength="255" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">المشروع <span class="text-danger">*</span></label>
                            <select name="project_id" id="planner-event-project" class="form-select" required>
                                <option value="">اختر المشروع</option>
                                @foreach ($projects as $project)
                                    <option value="{{ $project->id }}" @selected((int) $defaultProjectId === (int) $project->id)>{{ $project->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">المركز <span class="text-danger">*</span></label>
                            <select name="center_id" id="planner-event-center" class="form-select" required>
                                <option value="">اختر المركز</option>
                                @foreach ($centers as $center)
                                    <option value="{{ $center->id }}" @selected((int) $defaultCenterId === (int) $center->id)>{{ $center->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">الموقع</label>
                            <input name="location" class="form-control" maxlength="255">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">التاريخ</label>
                            <input name="event_date" id="planner-event-date" type="date" class="form-control" required>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">من الساعة</label>
                            <input name="event_time" id="planner-event-start" type="time" class="form-control" required>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">إلى الساعة</label>
                            <input name="event_end_time" id="planner-event-end" type="time" class="form-control" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">نوع التغطية</label>
                            <input name="coverage_type" class="form-control" maxlength="255" placeholder="تصوير، تقرير، مقابلة…">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">ملاحظات</label>
                            <input name="notes" class="form-control" maxlength="2000">
                        </div>
                        <div class="col-12">
                            <label class="form-label">ملاحظات عامة للحزمة</label>
                            <textarea name="note" class="form-control" rows="2" maxlength="2000"></textarea>
                        </div>
                    </div>
                    <div id="planner-conflict-warning" class="alert alert-warning small mt-3 d-none mb-0">
                        قد يتداخل الموعد مع فعالية أخرى في المركز. يمكنك إضافته كمسودة ومراجعة التعارض في التقويم.
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">إلغاء</button>
                    <button type="submit" class="btn btn-primary"><i class="bi bi-save me-1"></i> إضافة إلى المسودة</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
