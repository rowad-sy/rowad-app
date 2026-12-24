@extends('admin.layouts.master')

@section('title', 'إصدار شهادات')

@section('content')
<x-page-header title="إصدار شهادات" description="جهّز الشهادات وعاين أرقامها قبل تثبيتها"
               :breadcrumb="[['label' => 'الطلاب'], ['label' => 'الشهادات', 'url' => route('admin.students.certificates.index')], ['label' => 'إصدار']]" />

@if ($errors->any())
    <div class="alert alert-danger">
        <div class="fw-bold mb-1">تعذّر إصدار الشهادات:</div>
        <ul class="mb-0">
            @foreach ($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
@endif

<div class="row g-3">
    <div class="col-md-8">
        <div class="table-container">
            <div class="p-3 border-bottom"><h5 class="mb-0">الطلاب المحددون ({{ $students->count() }})</h5></div>
            <div class="table-responsive" style="max-height:400px;">
                <table class="table table-sm table-hover mb-0">
                    <thead class="table-light">
                        <tr><th>الكود</th><th>الاسم</th><th>المركز</th></tr>
                    </thead>
                    <tbody>
                        @foreach ($students as $student)
                            <tr>
                                <td><code>{{ $student->student_code }}</code></td>
                                <td>{{ $student->first_name_ar }} {{ $student->last_name_ar }}</td>
                                <td>{{ $student->center?->name ?? '—' }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="col-md-4">
        <form method="POST" action="{{ route('admin.students.certificates.generate') }}">
            @csrf
            @foreach ((array)$studentIds as $sid)
                <input type="hidden" name="student_ids[]" value="{{ $sid }}">
            @endforeach

            <div class="table-container">
                <div class="p-3 border-bottom"><h5 class="mb-0">إعدادات الإصدار</h5></div>
                <div class="p-3">
                    <div class="mb-3">
                        <label class="form-label d-block">نطاق الإصدار</label>
                        <div class="form-check"><input class="form-check-input" type="radio" name="scope" id="scopeStudents" value="students" {{ old('scope', $studentIds ? 'students' : 'center') === 'students' ? 'checked' : '' }}><label class="form-check-label" for="scopeStudents">الطلاب المحددون</label></div>
                        <div class="form-check"><input class="form-check-input" type="radio" name="scope" id="scopeCenter" value="center" {{ old('scope', $studentIds ? 'students' : 'center') === 'center' ? 'checked' : '' }}><label class="form-check-label" for="scopeCenter">كل التسجيلات المؤهلة في مركز</label></div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">المركز</label>
                        <select name="center_id" class="form-select"><option value="">اختر المركز</option>@foreach ($centers as $center)<option value="{{ $center->id }}" @selected(old('center_id') == $center->id)>{{ $center->name }}</option>@endforeach</select>
                        <div class="form-text">تُجمع كل دورات المركز المؤهلة ما لم تحدد مقررًا أو فترة.</div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">تصميم الشهادة <span class="text-danger">*</span></label>
                        <select name="design_id" id="designSelect" class="form-select" required>
                            <option value="">اختر تصميماً</option>
                            @foreach ($designs as $d)
                                @continue(($d->language ?? 'ar') === 'en')
                                <option value="{{ $d->id }}" data-engine="{{ $d->engine ?? 'legacy' }}" {{ ($design->id ?? '') == $d->id ? 'selected' : '' }}>
                                    {{ $d->name }} ({{ $d->year }}){{ ($d->engine ?? 'legacy') === 'unified' ? ' — موحّد' : '' }}
                                </option>
                            @endforeach
                        </select>
                        <div class="mt-2">
                            <div class="d-flex gap-1">
                                <a href="{{ route('admin.students.certificates.designer.create', ['student_ids' => $studentIds]) }}" class="btn btn-sm btn-outline-primary flex-fill"><i class="bi bi-plus-lg me-1"></i> تصميم قديم</a>
                                <a href="{{ route('admin.students.certificates.designer.create', ['student_ids' => $studentIds, 'engine' => 'unified']) }}" class="btn btn-sm btn-outline-success flex-fill"><i class="bi bi-filetype-html me-1"></i> قالب موحّد</a>
                            </div>
                        </div>
                    </div>

                    <div class="mb-3" id="legacyEnglishDesign">
                        <label class="form-label">التصميم الإنكليزي <span class="text-muted">(اختياري)</span></label>
                        <select name="english_design_id" class="form-select">
                            <option value="">إصدار عربي فقط</option>
                            @foreach ($designs as $d)
                                @continue(($d->language ?? 'ar') !== 'en')
                                <option value="{{ $d->id }}" @selected(old('english_design_id') == $d->id)>{{ $d->name }} ({{ $d->year }})</option>
                            @endforeach
                        </select>
                        <div class="form-text">تُنشأ نسخة إنكليزية فقط للطالب ذي الاسم الثلاثي الإنكليزي ومقرر ذي اسم إنكليزي.</div>
                    </div>

                    <div id="unifiedOptions" class="border rounded p-3 mb-3 bg-light" style="display:none;">
                        <div class="fw-bold mb-2">خيارات القالب الموحّد</div>
                        <label class="form-label d-block">لغات الإخراج</label>
                        <div class="d-flex gap-3 mb-3">
                            <div class="form-check"><input class="form-check-input" type="checkbox" name="output_languages[]" value="ar" id="langAr" @checked(in_array('ar', old('output_languages', ['ar', 'en']), true))><label class="form-check-label" for="langAr">العربية</label></div>
                            <div class="form-check"><input class="form-check-input" type="checkbox" name="output_languages[]" value="en" id="langEn" @checked(in_array('en', old('output_languages', ['ar', 'en']), true))><label class="form-check-label" for="langEn">الإنجليزية</label></div>
                        </div>
                        <div class="mb-2"><label class="form-label">اسم المشروع بالعربية</label><input type="text" name="project_name_ar" class="form-control" value="{{ old('project_name_ar') }}" placeholder="يُقترح تلقائيًا من المقرر أو الفترة"></div>
                        <div class="mb-2"><label class="form-label">Project name in English</label><input type="text" name="project_name_en" class="form-control" value="{{ old('project_name_en') }}" placeholder="Optional override"></div>
                        <div class="form-check mb-3"><input type="checkbox" name="hide_project" value="1" class="form-check-input" id="hideProject"><label class="form-check-label" for="hideProject">إخفاء سطر المشروع</label></div>
                        <div class="mb-2"><label class="form-label">نص تاريخ الدورة بالعربية</label><input type="text" name="course_dates_ar" class="form-control" value="{{ old('course_dates_ar') }}" placeholder="مثال: من تاريخ 2026-09-15 إلى تاريخ 2026-12-16"></div>
                        <div class="mb-2"><label class="form-label">Course dates in English</label><input type="text" name="course_dates_en" class="form-control" value="{{ old('course_dates_en') }}" placeholder="Example: From 2026-09-15 to 2026-12-16"></div>
                        <div class="form-check"><input type="checkbox" name="hide_course_dates" value="1" class="form-check-input" id="hideDates"><label class="form-check-label" for="hideDates">إخفاء سطر تاريخ الدورة</label></div>
                        <div class="form-text mt-2">إذا تركت المشروع أو التاريخ فارغًا، يحاول النظام اقتراحه من بيانات المقرر والفترة.</div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">المقرر (اختياري)</label>
                        <select name="course_id" class="form-select">
                            <option value="">بدون</option>
                            @foreach ($courses as $c)
                                <option value="{{ $c->id }}" {{ ($courseId ?? '') == $c->id ? 'selected' : '' }}>{{ $c->name_ar }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">الفترة (اختياري)</label>
                        <select name="period_id" class="form-select">
                            <option value="">بدون</option>
                            @foreach ($periods as $p)
                                <option value="{{ $p->id }}">{{ $p->name_ar }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">مجموعة التوقيعات</label>
                        <select name="signatory_set_id" class="form-select">
                            <option value="">تلقائي (حسب مجموعة تسجيل كل طالب، ثم المقرر والفترة والمركز)</option>
                            @foreach ($signatorySets as $set)
                                <option value="{{ $set->id }}">
                                    {{ $set->name }}
                                    @if ($set->course) — {{ $set->course->name_ar }} @endif
                                    @if ($set->center) — {{ $set->center->name }} @endif
                                </option>
                            @endforeach
                        </select>
                        <div class="form-text">
                            <a href="{{ route('admin.students.certificates.signatory-sets.index') }}" target="_blank">
                                <i class="bi bi-person-sign me-1"></i> إدارة مجموعات التوقيع والموقعين
                            </a>
                        </div>
                    </div>

                    <button type="submit" class="btn btn-primary btn-lg w-100">
                        <i class="bi bi-eye me-1"></i> معاينة الشهادات والأرقام
                    </button>
                    <div class="form-text mt-2">المعاينة لا تنشئ شهادات ولا تحجز أرقامًا.</div>
                </div>
            </div>
        </form>
    </div>
</div>
@endsection

@push('scripts')
<script>
function toggleCertificateEngineOptions() {
    const option = document.getElementById('designSelect').selectedOptions[0];
    const unified = option && option.dataset.engine === 'unified';
    document.getElementById('unifiedOptions').style.display = unified ? 'block' : 'none';
    document.getElementById('legacyEnglishDesign').style.display = unified ? 'none' : 'block';
}
document.getElementById('designSelect').addEventListener('change', toggleCertificateEngineOptions);
toggleCertificateEngineOptions();
</script>
@endpush
