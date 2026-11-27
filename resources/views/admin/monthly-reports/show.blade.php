@extends('admin.layouts.master')

@section('title', 'عرض تقرير')

@section('content')
@php
    $isCreator = auth()->id() === (int) $report->created_by;
    $badge = [
        'draft' => 'secondary',
        'under_review' => 'warning text-dark',
        'approved' => 'success',
        'rejected' => 'danger',
    ][$report->status] ?? 'secondary';
    $typeLabels = ['fields' => 'حقول', 'paragraph' => 'فقرة', 'table' => 'جدول', 'list' => 'قائمة'];
@endphp

@php $tone = ['success' => 'success', 'warning' => 'warning', 'danger' => 'danger', 'info' => 'info', 'primary' => 'brand'][$badge] ?? 'neutral'; @endphp
@php $sectionSpacing = $report->data['section_spacing'] ?? 'normal'; @endphp
@push('styles')
<style>
    .monthly-report-sections[data-section-spacing="compact"] .report-section-card { margin-bottom: .5rem !important; }
    .monthly-report-sections[data-section-spacing="normal"] .report-section-card { margin-bottom: 1rem !important; }
    .monthly-report-sections[data-section-spacing="spacious"] .report-section-card { margin-bottom: 1.5rem !important; }
</style>
@endpush
<x-page-header :title="$report->title ?: $report->template->title_ar"
               :breadcrumb="[['label' => 'التقارير الشهرية', 'url' => route('admin.monthly-reports.index')], ['label' => 'عرض']]">
    <x-slot:meta><div class="mt-2"><x-status-badge :tone="$tone">{{ $report::STATUSES[$report->status] }}</x-status-badge></div></x-slot:meta>
</x-page-header>

<div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
    <div>
        <span class="text-muted small">من قالب:</span>
        <strong>{{ $report->template->title_ar }}</strong>
        <x-status-badge>V{{ $report->template_version }}</x-status-badge>
    </div>
    <div class="d-flex gap-2">
        @canPermission('App\Models\Admin\MonthlyReports\MonthlyReport', 'view')
        <a href="{{ route('admin.monthly-reports.print', $report) }}" target="_blank" class="btn btn-outline-dark">
            <i class="bi bi-printer"></i> طباعة A4
        </a>
        @endcanPermission
        @canPermission('App\Models\Admin\MonthlyReports\MonthlyReport', 'create')
        <form method="POST" action="{{ route('admin.monthly-reports.duplicate', $report) }}"
              onsubmit="return confirm('إنشاء نسخة جديدة من هذا التقرير بكل محتواه لتعديلها؟')">
            @csrf
            <button class="btn btn-outline-primary"><i class="bi bi-files"></i> نسخة جديدة</button>
        </form>
        @endcanPermission
        @canPermission('App\Models\Admin\MonthlyReports\MonthlyReport', 'edit')
        @if (in_array($report->status, ['draft', 'rejected'], true))
        <a href="{{ route('admin.monthly-reports.edit', $report) }}" class="btn btn-primary">
            <i class="bi bi-pencil"></i> تعبئة/تعديل
        </a>
        @endif
        @if ($report->status === 'approved' && \App\Support\ProjectsManagerAccess::canManageRecord(auth()->user(), \App\Models\Admin\MonthlyReports\MonthlyReport::class, $report))
        <form method="POST" action="{{ route('admin.monthly-reports.reopen-approved', $report) }}"
              onsubmit="return confirm('إعادة فتح التقرير المعتمد للتعديل؟ ستُلغى حالة الاعتماد الحالية مع الاحتفاظ بسجل الاعتماد السابق.')">
            @csrf
            <button class="btn btn-outline-warning"><i class="bi bi-unlock"></i> فتح التعديل — إدارة المشاريع</button>
        </form>
        @endif
        @if ($report->status === 'draft' && \App\Support\ProjectManagerProjectAccess::canCreateForProject(auth()->user(), \App\Models\Admin\MonthlyReports\MonthlyReport::class, $report->project_id ? (int) $report->project_id : null))
        <form method="POST" action="{{ route('admin.monthly-reports.submit', $report) }}"
              onsubmit="return confirm('إرسال التقرير مباشرة إلى دور مدير المشاريع؟ ستُقفل كل الأقسام.')">
            @csrf
            @error('role_assignment') <div class="text-danger small mb-1">{{ $message }}</div> @enderror
            <button class="btn btn-success text-nowrap"><i class="bi bi-send"></i> إحالة إلى مدير المشاريع</button>
        </form>
        @endif
        @if ($report->status === 'rejected' && $isCreator)
        <form method="POST" action="{{ route('admin.monthly-reports.reopen', $report) }}">
            @csrf
            <button class="btn btn-outline-warning"><i class="bi bi-unlock"></i> إعادة فتح للتعديل</button>
        </form>
        @endif
        @endcanPermission
        @canPermission('App\Models\Admin\MonthlyReports\MonthlyReport', 'delete')
        @if (auth()->user()->type === 'super-admin' || in_array($report->status, ['draft', 'rejected'], true))
        <form method="POST" action="{{ route('admin.monthly-reports.destroy', $report) }}"
              onsubmit="return confirm('هل أنت متأكد من حذف هذا التقرير نهائياً؟')">
            @csrf @method('DELETE')
            <button class="btn btn-outline-danger" aria-label="حذف" title="حذف التقرير"><i class="bi bi-trash" aria-hidden="true"></i> حذف التقرير</button>
        </form>
        @endif
        @endcanPermission
    </div>
</div>

<div class="row">
    <div class="col-lg-8">
        <div class="card mb-3">
            <div class="card-header bg-light">بيانات التقرير</div>
            <div class="card-body">
                <div class="row small">
                    <div class="col-md-4 mb-1"><span class="text-muted">المشروع:</span> <strong>{{ $report->project?->name ?? '—' }}</strong></div>
                    <div class="col-md-4 mb-1"><span class="text-muted">الفترة:</span> <strong>{{ $report->period ?? '—' }}</strong></div>
                    <div class="col-md-4 mb-1"><span class="text-muted">المنشئ:</span> <strong>{{ $report->creator?->name }}</strong></div>
                    <div class="col-md-4 mb-1"><span class="text-muted">الاعتماد:</span>
                        <strong>{{ $report->signed_at ? \Illuminate\Support\Carbon::parse($report->signed_at)->format('d/m/Y H:i') : '—' }}</strong>
                    </div>
                    <div class="col-md-4 mb-1"><span class="text-muted">المُحال إليه للمراجعة:</span> <strong>{{ $report->review_role_key === \App\Models\Admin\Group::ROLE_PROJECTS_MANAGER ? 'مدير المشاريع (حسب الدور)' : ($report->assignee?->name ?? '—') }}</strong></div>
                    <div class="col-md-4 mb-1"><span class="text-muted">آخر تحديث:</span> <strong>{{ $report->updated_at?->format('d/m/Y H:i') }}</strong></div>
                </div>
            </div>
        </div>

        <div class="monthly-report-sections" data-section-spacing="{{ $sectionSpacing }}">
        @foreach ($report->sections() as $section)
            @php
                $block = $report->blocks->firstWhere('block_key', $section['key'] ?? null);
                $filled = $block && $report->isBlockComplete($block);
            @endphp
            <div class="card mb-3 report-section-card">
                <div class="card-header bg-light d-flex justify-content-between align-items-center flex-wrap gap-2">
                    <span class="fw-bold">{{ $section['title'] ?? $section['key'] }}</span>
                    <span>
                        <span class="badge bg-light text-dark border">{{ $typeLabels[$section['type']] ?? $section['type'] }}</span>
                        @if (!empty($section['assignee_role']))
                            <x-status-badge tone="info">يُعبأ بواسطة: {{ $section['assignee_role'] }}</x-status-badge>
                        @endif
                        @if ($filled)
                            <span class="badge bg-success-subtle text-success">معبأ</span>
                        @else
                            <span class="badge bg-danger-subtle text-danger">ناقص</span>
                        @endif
                        @if ($block?->locked)
                            <x-status-badge tone="warning"><i class="bi bi-lock"></i> مقفول</x-status-badge>
                        @endif
                    </span>
                </div>
                <div class="card-body">
                    @include('admin.project-docs.partials.block-view', ['section' => $section, 'block' => $block, 'document' => $report])
                    @if ($block?->updated_by)
                        <div class="small text-muted mt-2">
                            <i class="bi bi-person"></i> آخر تحديث: {{ $block->updater?->name ?? '—' }} · {{ $block->updated_at?->format('d/m/Y H:i') }}
                        </div>
                    @endif
                </div>
            </div>
        @endforeach
        </div>
    </div>

    <div class="col-lg-4">
        @canPermission('App\Models\Admin\MonthlyReports\MonthlyReport', 'edit')
        @php
            $isReviewer = $report->assigned_to !== null && (int) $report->assigned_to === (int) auth()->id();
            $isProjectsManagerReviewer = $report->review_role_key === \App\Models\Admin\Group::ROLE_PROJECTS_MANAGER
                && \App\Support\ProjectsManagerAccess::canManageRecord(auth()->user(), \App\Models\Admin\MonthlyReports\MonthlyReport::class, $report);
            $canReview = $isReviewer || $isProjectsManagerReviewer;
            $showComment = $report->status !== 'under_review' || $canReview;
            $canReassign = $report->review_role_key !== \App\Models\Admin\Group::ROLE_PROJECTS_MANAGER
                && ($isReviewer || auth()->user()->type === 'super-admin');
        @endphp
        @if ($report->status === 'under_review')
            @if ($canReview)
            <div class="card mb-3">
                <div class="card-header bg-light fw-bold">الاعتماد / الرفض</div>
                <div class="card-body">
                    <form method="POST" action="{{ route('admin.monthly-reports.signoff', $report) }}">
                        @csrf
                        <div class="alert alert-light border small py-2 mb-3">
                            اختر القرار المناسب. سيُسجَّل اسمك وملاحظتك في سجل الاعتمادات.
                        </div>
                        <label for="reportDecisionNote" class="form-label small fw-semibold">ملاحظة القرار <span class="text-muted">(اختيارية)</span></label>
                        <textarea id="reportDecisionNote" name="note" rows="3" class="form-control mb-3" placeholder="اكتب ملاحظة الاعتماد أو سبب الرفض..."></textarea>
                        @error('action') <div class="text-danger small mb-2">{{ $message }}</div> @enderror
                        <div class="d-grid gap-2">
                            <button type="submit" name="action" value="approve" class="btn btn-success btn-lg"
                                    onclick="return confirm('اعتماد التقرير نهائياً؟')">
                                <i class="bi bi-check-circle-fill me-1"></i> اعتماد التقرير نهائياً
                            </button>
                            <button type="submit" name="action" value="reject" class="btn btn-danger"
                                    onclick="return confirm('رفض التقرير وإعادته لمدير المشروع؟')">
                                <i class="bi bi-x-circle me-1"></i> رفض التقرير
                            </button>
                        </div>
                    </form>
                </div>
            </div>
            @else
            <div class="card mb-3">
                <div class="card-header bg-light fw-bold">حالة المراجعة</div>
                <div class="card-body">
                    @if ($report->review_role_key === \App\Models\Admin\Group::ROLE_PROJECTS_MANAGER)
                        <div class="alert alert-info py-2 mb-0 small">
                            <i class="bi bi-people"></i> بانتظار مراجعة دور <strong>مدير المشاريع</strong> — يمكن لأحد أعضائه المخولين ضمن نطاق المشروع اتخاذ القرار.
                        </div>
                    @elseif ($report->assigned_to)
                        <div class="alert alert-info py-2 mb-0 small">
                            <i class="bi bi-person-check"></i> بانتظار مراجعة <strong>{{ $report->assignee?->name }}</strong> — الاعتماد والتعليق منصوصان له وحده.
                        </div>
                    @else
                        <div class="alert alert-warning py-2 mb-0 small">
                            <i class="bi bi-exclamation-triangle"></i> تقرير أُرسل قبل نظام الإحالة — <strong>غير مُحال إليه</strong>، ولا يمكن اعتماده حتى يُحال.
                        </div>
                    @endif
                </div>
            </div>
            @endif

            @if ($canReassign)
            <div class="card mb-3">
                <div class="card-header bg-light fw-bold"><i class="bi bi-arrow-repeat"></i> إعادة الإحالة</div>
                <div class="card-body">
                    <form method="POST" action="{{ route('admin.monthly-reports.reassign', $report) }}" class="d-flex gap-2">
                        @csrf
                        <select name="reviewer_id" class="form-select form-select-sm" required aria-label="المراجع الجديد">
                            <option value="">اختر المراجع...</option>
                            @foreach ($reviewers as $u)
                                <option value="{{ $u->id }}" {{ old('reviewer_id') == $u->id ? 'selected' : '' }}>{{ $u->name }}</option>
                            @endforeach
                        </select>
                        <button class="btn btn-outline-primary btn-sm text-nowrap">إحالة</button>
                    </form>
                </div>
            </div>
            @endif
        @endif

        @if ($showComment)
        <div class="card mb-3">
            <div class="card-header bg-light fw-bold">إضافة ملاحظة (تعليق)</div>
            <div class="card-body">
                <form method="POST" action="{{ route('admin.monthly-reports.signoff', $report) }}">
                    @csrf
                    <input type="hidden" name="action" value="comment">
                    <textarea name="note" rows="2" class="form-control mb-2" placeholder="ملاحظتك..."></textarea>
                    <button class="btn btn-outline-secondary w-100">إضافة</button>
                </form>
            </div>
        </div>
        @endif
        @endcanPermission

        <div class="card mb-3">
            <div class="card-header bg-light fw-bold"><i class="bi bi-pen"></i> سجل الاعتمادات</div>
            <div class="card-body p-0">
                @forelse ($report->signoffs as $signoff)
                    <div class="border-bottom p-3">
                        <div class="d-flex justify-content-between">
                            <strong>{{ $signoff->user?->name ?? '—' }}</strong>
                            @php $actionBadge = [
                                'approve' => 'success', 'reject' => 'danger', 'comment' => 'secondary',
                            ][$signoff->action] ?? 'secondary'; @endphp
                            <span class="badge bg-{{ $actionBadge }}">
                                {{ ['approve' => 'اعتماد', 'reject' => 'رفض', 'comment' => 'تعليق'][$signoff->action] }}
                            </span>
                        </div>
                        <div class="small text-muted">
                            {{ $signoff->role_label ?? 'بدون مسمى' }} · {{ $signoff->created_at?->format('d/m/Y H:i') }}
                        </div>
                        @if ($signoff->note) <div class="small mt-1">{{ $signoff->note }}</div> @endif
                    </div>
                @empty
                    <div class="p-3 text-muted">لا اعتمادات بعد</div>
                @endforelse
            </div>
        </div>

        <div class="card mb-3">
            <div class="card-header bg-light fw-bold"><i class="bi bi-clock-history"></i> الشريط الزمني</div>
            <div class="card-body p-0">
                @forelse ($report->workflowActions->sortByDesc('id') as $action)
                    <div class="border-bottom p-3">
                        <div class="d-flex justify-content-between">
                            <span class="badge bg-light border text-dark">{{ $action->action }}</span>
                            <span class="small text-muted">{{ $action->created_at?->format('d/m/Y H:i') }}</span>
                        </div>
                        <div class="small mt-1">
                            @if ($action->from_user)
                                <i class="bi bi-person"></i> {{ $action->from_user->name }}
                            @endif
                            @if ($action->to_user)
                                → <i class="bi bi-person"></i> {{ $action->to_user->name }}
                            @endif
                        </div>
                        @if ($action->note) <div class="small text-muted mt-1">{{ $action->note }}</div> @endif
                    </div>
                @empty
                    <div class="p-3 text-muted">لا إجراءات مسجلة</div>
                @endforelse
            </div>
        </div>
    </div>
</div>
@endsection
