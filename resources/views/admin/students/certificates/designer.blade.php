@extends('admin.layouts.master')

@section('title', isset($design) ? 'تعديل التصميم' : 'مصمم الشهادة')

@push('styles')
<style>
@font-face { font-family: 'Tajawal Local'; src: url('/fonts/Tajawal-Regular.ttf') format('truetype'); font-weight: 400; font-style: normal; }
@font-face { font-family: 'Tajawal Local'; src: url('/fonts/Tajawal-Medium.ttf') format('truetype'); font-weight: 500; font-style: normal; }
@font-face { font-family: 'Tajawal Local'; src: url('/fonts/Tajawal-Bold.ttf') format('truetype'); font-weight: 700; font-style: normal; }

.designer-layout { display: flex; gap: 1rem; height: calc(100vh - 200px); min-height: 500px; }
.designer-sidebar { width: 200px; flex-shrink: 0; display: flex; flex-direction: column; gap: 0.5rem; overflow-y: auto; }
.designer-sidebar .field-btn { padding: 0.5rem; border: 1px dashed #94a3b8; border-radius: 8px; cursor: grab; text-align: center; font-size: 0.8rem; background: #f8fafc; transition: all 0.15s; }
.designer-sidebar .field-btn:hover { border-color: #0d6efd; background: #eef2ff; }
.designer-sidebar .field-btn:active { cursor: grabbing; }
.designer-canvas-wrap { flex: 1; display: flex; align-items: flex-start; justify-content: center; background: #e2e8f0; border-radius: 12px; padding: 1.5rem; overflow: auto; }
.designer-canvas {
    width: 100%; max-width: 800px;
    aspect-ratio: 297 / 210;
    background: #fff;
    box-shadow: 0 4px 24px rgba(0,0,0,0.12);
    position: relative;
    border-radius: 4px;
    overflow: hidden;
}
.unified-certificate-bg { position:absolute; inset:0; width:100%; height:100%; z-index:0; pointer-events:none; }

.designer-canvas .canvas-field,
.designer-canvas .canvas-sig {
    position: absolute;
    cursor: move;
    border: 2px dashed transparent;
    user-select: none;
}
.designer-canvas .canvas-field {
    display: flex;
    align-items: center;
    justify-content: center;
    padding: 2px;
    font-family: 'Tajawal', sans-serif;
    min-width: 20px;
    min-height: 16px;
    z-index: 2;
}
.designer-canvas .canvas-field.field-logo { padding: 0; }
.designer-canvas .canvas-field.field-logo img { width: 100%; height: 100%; object-fit: contain; pointer-events: none; }
.designer-canvas .canvas-sig {
    z-index: 3;
}
.designer-canvas .canvas-sig img {
    width: 100%; height: 100%; object-fit: contain; pointer-events: none;
}

.designer-canvas .canvas-field:hover,
.designer-canvas .canvas-sig:hover { border-color: #94a3b8; }
.designer-canvas .canvas-field.selected { border-color: #0d6efd; background: rgba(13,110,253,0.06); }
.designer-canvas .canvas-sig.selected { border-color: #198754; background: rgba(25,135,84,0.06); }

.designer-canvas .resize-handle {
    position: absolute;
    width: 10px; height: 10px;
    background: #0d6efd;
    border: 2px solid #fff;
    border-radius: 2px;
    display: none;
}
.designer-canvas .canvas-sig.selected .resize-handle { background: #198754; }
.designer-canvas .canvas-field.selected .resize-handle,
.designer-canvas .canvas-sig.selected .resize-handle { display: block; }

.resize-handle.se { bottom: -5px; right: -5px; cursor: se-resize; }
.resize-handle.sw { bottom: -5px; left: -5px; cursor: sw-resize; }
.resize-handle.ne { top: -5px; right: -5px; cursor: ne-resize; }
.resize-handle.nw { top: -5px; left: -5px; cursor: nw-resize; }

.designer-props { width: 260px; flex-shrink: 0; }
.designer-props .prop-group { margin-bottom: 0.75rem; }
.designer-props .prop-group label { font-size: 0.75rem; color: #64748b; display: block; margin-bottom: 2px; }
.designer-props .prop-group input,
.designer-props .prop-group select { width: 100%; padding: 4px 8px; font-size: 0.8rem; border: 1px solid #cbd5e1; border-radius: 6px; }
.designer-props .prop-group input[type="color"] { height: 32px; padding: 2px; }
</style>
@endpush

@section('content')
<div class="page-header d-flex justify-content-between align-items-center">
    <div>
        <h4>{{ isset($design) ? 'تعديل التصميم: ' . $design->name : 'مصمم الشهادة' }}</h4>
        <p>اسحب الحقول والتوقيعات وأفلتها على الشهادة</p>
    </div>
    <div class="d-flex gap-2">
        <button type="button" class="btn btn-success" onclick="saveDesign()">
            <i class="bi bi-check-lg me-1"></i> حفظ التصميم
        </button>
        <a href="{{ route('admin.students.certificates.designs') }}" class="btn btn-outline-secondary">إلغاء</a>
    </div>
</div>

<form id="designForm" method="POST" enctype="multipart/form-data"
      action="{{ isset($design) ? route('admin.students.certificates.designs.update', $design) : route('admin.students.certificates.designs.store') }}">
    @csrf
    @if (isset($design)) @method('PUT') @endif

    <input type="hidden" name="fields_config" id="fieldsConfig">
    <input type="hidden" name="signatures_config" id="signaturesConfig">
    <input type="hidden" name="engine" value="{{ $design->engine ?? $engine ?? 'legacy' }}">
    @foreach ((array)($studentIds ?? []) as $sid)
        <input type="hidden" name="student_ids[]" value="{{ $sid }}">
    @endforeach
    <input type="hidden" name="course_id" value="{{ $courseId ?? '' }}">

    <div class="row g-2 mb-3">
        <div class="col-md-4"><label class="form-label">نوع التصميم</label><input class="form-control" value="{{ ($design->engine ?? $engine ?? 'legacy') === 'unified' ? 'قالب موحّد HTML/SVG' : 'تصميم بصورة خلفية' }}" readonly></div>
        @if (($design->engine ?? $engine ?? 'legacy') === 'unified')
            <input type="hidden" name="language" value="bi">
        @else
            <div class="col-md-4"><label class="form-label">لغة التصميم</label><select name="language" class="form-select" required><option value="ar" @selected(old('language', $design->language ?? 'ar') === 'ar')>العربية</option><option value="en" @selected(old('language', $design->language ?? 'ar') === 'en')>English</option></select></div>
        @endif
    </div>

    <div class="designer-layout">
        {{-- Sidebar --}}
        <div class="designer-sidebar">
            <div class="p-2 border-bottom"><strong>الحقول</strong></div>
            @foreach ([
                ['type' => 'student_name', 'icon' => 'bi-person', 'label' => 'اسم الطالب'],
                ['type' => 'student_code', 'icon' => 'bi-upc-scan', 'label' => 'كود الطالب'],
                ['type' => 'course_name', 'icon' => 'bi-book', 'label' => 'اسم المقرر'],
                ['type' => 'project_name', 'icon' => 'bi-diagram-3', 'label' => 'اسم المشروع'],
                ['type' => 'course_dates', 'icon' => 'bi-calendar-range', 'label' => 'تاريخا الدورة'],
                ['type' => 'center_sentence', 'icon' => 'bi-geo-alt', 'label' => 'عبارة المركز'],
                ['type' => 'period_name', 'icon' => 'bi-calendar-range', 'label' => 'الفترة'],
                ['type' => 'center_name', 'icon' => 'bi-geo-alt', 'label' => 'اسم المركز'],
                ['type' => 'certificate_number', 'icon' => 'bi-hash', 'label' => 'رقم الشهادة'],
                ['type' => 'issue_date', 'icon' => 'bi-calendar', 'label' => 'تاريخ الإصدار'],
                ['type' => 'instructor_name', 'icon' => 'bi-person-video3', 'label' => 'اسم المدرب'],
                ['type' => 'center_manager_name', 'icon' => 'bi-building', 'label' => 'اسم مدير المكتب'],
                ['type' => 'project_manager_name', 'icon' => 'bi-kanban', 'label' => 'اسم مدير المشروع'],
                ['type' => 'evaluation', 'icon' => 'bi-patch-check', 'label' => 'التقييم'],
                ['type' => 'course_hours', 'icon' => 'bi-clock', 'label' => 'ساعات الدورة'],
                ['type' => 'logo', 'icon' => 'bi-image', 'label' => 'الشعار'],
                ['type' => 'barcode', 'icon' => 'bi-upc-scan', 'label' => 'باركود'],
                ['type' => 'text', 'icon' => 'bi-font', 'label' => 'نص حر'],
            ] as $ft)
                <div class="field-btn" data-type="{{ $ft['type'] }}" onclick="addField('{{ $ft['type'] }}')">
                    <i class="bi {{ $ft['icon'] }} d-block fs-5"></i>
                    <span>{{ $ft['label'] }}</span>
                </div>
            @endforeach

            @if (($design->engine ?? $engine ?? 'legacy') !== 'unified')
            <hr>
            <div class="p-2 border-bottom"><strong>الخلفية</strong></div>
            <div class="mb-2">
                <input type="file" name="template_image" accept="image/jpeg,image/png" class="form-control form-control-sm"
                       onchange="previewBackground(event)">
            </div>
            @if (isset($design) && $design->template_image)
                <div class="small text-muted">موجود: {{ basename($design->template_image) }}</div>
                <label class="small">
                    <input type="checkbox" name="remove_template" value="1"> إزالة الخلفية
                </label>
            @endif
            @else
                <div class="alert alert-info py-2 small">الخلفية والشعار ثابتان في القالب الموحّد. يمكنك تحريك الحقول وحذف الحقول الاختيارية.</div>
            @endif

            <hr>
            <div class="p-2 border-bottom"><strong>الخط</strong></div>
            <div class="mb-2">
                <select id="fontFamilySelect" class="form-select form-select-sm" onchange="updateFontFamily(this.value)">
                    <option value="">Tajawal (افتراضي)</option>
                    <option value="Tajawal Local">Tajawal (محلي)</option>
                    <option value="Arial">Arial</option>
                    <option value="Times New Roman">Times New Roman</option>
                </select>
            </div>

            <hr>
            <div class="p-2 border-bottom"><strong>التوقيعات</strong></div>
            <div class="mb-2">
                <button type="button" class="btn btn-sm btn-outline-primary w-100" onclick="addSignature()">
                    <i class="bi bi-plus-lg me-1"></i> توقيع ثابت (صورة)
                </button>
            </div>
            <div class="small text-muted mb-1">ديناميكية (من مجموعة التوقيع):</div>
            <div class="mb-1">
                <button type="button" class="btn btn-sm btn-outline-success w-100 mb-1" onclick="addDynamicSignature('instructor')">
                    <i class="bi bi-person-video3 me-1"></i> توقيع المدرب
                </button>
                <button type="button" class="btn btn-sm btn-outline-success w-100 mb-1" onclick="addDynamicSignature('center_manager')">
                    <i class="bi bi-building me-1"></i> توقيع مدير المكتب
                </button>
                <button type="button" class="btn btn-sm btn-outline-success w-100" onclick="addDynamicSignature('project_manager')">
                    <i class="bi bi-kanban me-1"></i> توقيع مدير المشروع
                </button>
            </div>
            <div id="signaturesList"></div>
        </div>

        {{-- Canvas --}}
        <div class="designer-canvas-wrap">
            <div class="designer-canvas" id="canvas" onclick="deselectAll(event)">
                @if (($design->engine ?? $engine ?? 'legacy') === 'unified')
                    @include('admin.students.certificates.partials.unified-background')
                @endif
                @if (isset($design) && $design->template_image)
                    <img src="{{ asset('storage/' . $design->template_image) }}" style="position:absolute;top:0;left:0;width:100%;height:100%;object-fit:fill;pointer-events:none;z-index:1;">
                @endif
            </div>
        </div>

        {{-- Properties panel --}}
        <div class="designer-props" id="propsPanel">
            <div class="p-2 border-bottom"><strong>الخصائص</strong></div>
            <div class="p-2" id="propsContent">
                <p class="text-muted small">اختر حقلاً أو توقيعاً لعرض خصائصه</p>
            </div>
            <div class="p-2 border-top mt-auto">
                <button type="button" class="btn btn-danger btn-sm w-100" onclick="deleteSelected()" id="deleteFieldBtn" style="display:none;">
                    <i class="bi bi-trash me-1"></i> حذف
                </button>
            </div>
        </div>
    </div>

    {{-- Design info --}}
    <div class="row g-2 mt-3 p-3 bg-light rounded">
        <div class="col-md-4">
            <label class="form-label small">اسم التصميم <span class="text-danger">*</span></label>
            <input type="text" name="name" class="form-control" value="{{ old('name', $design->name ?? '') }}" required>
        </div>
        <div class="col-md-3">
            <label class="form-label small">المقرر المرتبط</label>
            <select name="course_id" class="form-select">
                <option value="">عام</option>
                @foreach ($courses as $c)
                    <option value="{{ $c->id }}" {{ old('course_id', $design->course_id ?? $courseId ?? '') == $c->id ? 'selected' : '' }}>{{ $c->name_ar }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-md-3">
            <label class="form-label small">السنة <span class="text-danger">*</span></label>
            <input type="number" name="year" class="form-control" value="{{ old('year', $design->year ?? date('Y')) }}" min="2000" max="2100" required>
        </div>
        <div class="col-md-2">
            <label class="form-label small">الخط</label>
            <select name="font_family" class="form-select">
                <option value="">Tajawal (افتراضي)</option>
                <option value="Tajawal Local">Tajawal (محلي)</option>
                <option value="Arial">Arial</option>
                <option value="Times New Roman">Times New Roman</option>
            </select>
        </div>
    </div>
</form>
@endsection

@push('scripts')
<script>
/*STATE*/
let fields = [];
let signatures = [];
let selectedType = null;
let selectedId = null;
let nextId = 1;
let nextSigId = 1;
let dragTarget = null;
let dragType = null;
let dragOffsetX = 0, dragOffsetY = 0;
let resizeTarget = null;
let resizeType = null;
let resizeHandle = null;
let resizeStartX, resizeStartY, resizeStartW, resizeStartH;
const CANVAS_W_MM = 297;
const CANVAS_H_MM = 210;
const DYNAMIC_SIG_LABELS = { instructor: 'توقيع المدرب', center_manager: 'توقيع مدير المكتب', project_manager: 'توقيع مدير المشروع' };

/*LOAD*/
@if (isset($design) && $design->fields_config)
    fields = @json($design->fields_config);
    nextId = fields.reduce((max, f) => Math.max(max, (f.id || 0) + 1), 1);
@elseif (!empty($defaultFields))
    fields = @json($defaultFields);
    nextId = fields.reduce((max, f) => Math.max(max, (f.id || 0) + 1), 1);
@endif
@if (isset($design) && $design->signatures_config)
    signatures = @json($design->signatures_config);
    nextSigId = signatures.reduce((max, s) => Math.max(max, (s.id || 0) + 1), 1);
@elseif (!empty($defaultSignatures))
    signatures = @json($defaultSignatures);
    nextSigId = signatures.reduce((max, s) => Math.max(max, (s.id || 0) + 1), 1);
@endif
document.addEventListener('DOMContentLoaded', () => { renderFields(); renderSignatures(); renderSignaturesList(); });

/*SELECT*/
function selectItem(type, id) {
    selectedType = type;
    selectedId = id;
    document.querySelectorAll('.canvas-field').forEach(el => el.classList.toggle('selected', type === 'field' && parseInt(el.dataset.fieldId) === id));
    document.querySelectorAll('.canvas-sig').forEach(el => el.classList.toggle('selected', type === 'sig' && parseInt(el.dataset.sigId) === id));
    showProps(type, id);
    document.getElementById('deleteFieldBtn').style.display = id ? 'block' : 'none';
}
function deselectAll(e) { if (e.target === e.currentTarget) selectItem(null, null); }
function deleteSelected() {
    if (!selectedId) return;
    if (selectedType === 'field') {
        if (!confirm('حذف هذا الحقل؟')) return;
        fields = fields.filter(f => f.id !== selectedId);
    } else if (selectedType === 'sig') {
        if (!confirm('حذف هذا التوقيع؟')) return;
        signatures = signatures.filter(s => s.id !== selectedId);
        renderSignaturesList();
    }
    selectItem(null, null);
    renderFields();
    renderSignatures();
}

/*FIELDS*/
function addField(type) {
    const isSquare = type === 'barcode';
    const isLogo = type === 'logo';
    const field = {
        id: nextId++, type: type, label: type === 'text' ? 'نص' : '', label_ar: type === 'text' ? 'نص' : '', label_en: type === 'text' ? 'Text' : '',
        x_mm: 20 + (fields.length * 5) % 100, y_mm: 20 + (fields.length * 8) % 150,
        width_mm: isSquare ? 30 : (isLogo ? 39 : 50), height_mm: isSquare ? 30 : (isLogo ? 24 : 10),
        font_size: isSquare || isLogo ? 10 : 18, font_weight: isSquare || isLogo ? 400 : 700,
        color: '#000000', align: 'center',
    };
    fields.push(field);
    renderFields();
    selectItem('field', field.id);
}

function renderFields() {
    const canvas = document.getElementById('canvas');
    const rect = canvas.getBoundingClientRect();
    const pxX = rect.width / CANVAS_W_MM, pxY = rect.height / CANVAS_H_MM;
    canvas.querySelectorAll('.canvas-field').forEach(el => el.remove());
    fields.forEach(f => {
        const el = document.createElement('div');
        el.className = 'canvas-field' + (f.type === 'logo' ? ' field-logo' : '') + (selectedType === 'field' && selectedId === f.id ? ' selected' : '');
        el.dataset.fieldId = f.id;
        el.style.top = (f.y_mm * pxY) + 'px';
        el.style.left = (f.x_mm * pxX) + 'px';
        el.style.width = (f.width_mm * pxX) + 'px';
        el.style.height = (f.height_mm * pxY) + 'px';
        el.style.fontSize = f.font_size + 'pt';
        el.style.fontWeight = f.font_weight;
        el.style.color = f.color;
        el.style.justifyContent = f.align === 'right' ? 'flex-end' : (f.align === 'left' ? 'flex-start' : 'center');
        const content = document.createElement('span');
        if (f.type === 'text') { content.textContent = f.label_ar || f.label || 'نص'; }
        else if (f.type === 'logo') { content.innerHTML = '<img src="{{ asset('branding/logo.png') }}" alt="الشعار">'; }
        else if (f.type === 'barcode') { content.innerHTML = '<span style="opacity:0.6;font-size:8pt;">||||||||||||||||</span>'; }
        else {
            const labels = { student_name: 'اسم الطالب', student_code: 'STU00000', course_name: 'اسم المقرر', project_name: 'اسم المشروع', course_dates: 'من تاريخ ... إلى تاريخ ...', center_sentence: 'في مركز المؤسسة في مدينة ...', period_name: 'اسم الفترة', center_name: 'اسم المركز', certificate_number: '2026-00001', issue_date: '2026-01-01', instructor_name: 'اسم المدرب', center_manager_name: 'اسم مدير المكتب', project_manager_name: 'اسم مدير المشروع', evaluation: 'التقدير: جيد', course_hours: 'عدد الساعات: 60', logo: 'الشعار' };
            content.textContent = labels[f.type] || f.type;
        }
        el.appendChild(content);
        addResizeHandles(el);
        el.addEventListener('mousedown', function(e) { onItemMouseDown(e, 'field', f.id); });
        el.addEventListener('touchstart', function(e) { onItemTouchStart(e, 'field', f.id); }, {passive: false});
        canvas.appendChild(el);
    });
}

/*SIGNATURES*/
function renderSignatures() {
    const canvas = document.getElementById('canvas');
    const rect = canvas.getBoundingClientRect();
    const pxX = rect.width / CANVAS_W_MM, pxY = rect.height / CANVAS_H_MM;
    canvas.querySelectorAll('.canvas-sig').forEach(el => el.remove());
    signatures.forEach(s => {
        const src = s.dynamic ? '' : (s._preview || (s.image_path ? '{{ asset("storage") }}/' + s.image_path : ''));
        if (!src) {
            const ph = document.createElement('div');
            ph.className = 'canvas-sig' + (selectedType === 'sig' && selectedId === s.id ? ' selected' : '');
            ph.dataset.sigId = s.id;
            ph.style.top = (s.y_mm * pxY) + 'px';
            ph.style.left = (s.x_mm * pxX) + 'px';
            ph.style.width = (s.width_mm * pxX) + 'px';
            ph.style.height = (s.height_mm * pxY) + 'px';
            ph.style.display = 'flex';
            ph.style.alignItems = 'center';
            ph.style.justifyContent = 'center';
            ph.style.background = 'rgba(25,135,84,0.08)';
            ph.style.borderStyle = 'dashed';
            ph.innerHTML = '<span style="font-size:10px;color:#198754;">' + (s.dynamic ? DYNAMIC_SIG_LABELS[s.dynamic] : 'توقيع') + '</span>';
            addResizeHandles(ph);
            ph.addEventListener('mousedown', function(e) { onItemMouseDown(e, 'sig', s.id); });
            ph.addEventListener('touchstart', function(e) { onItemTouchStart(e, 'sig', s.id); }, {passive: false});
            canvas.appendChild(ph);
            return;
        }
        const el = document.createElement('div');
        el.className = 'canvas-sig' + (selectedType === 'sig' && selectedId === s.id ? ' selected' : '');
        el.dataset.sigId = s.id;
        el.style.top = (s.y_mm * pxY) + 'px';
        el.style.left = (s.x_mm * pxX) + 'px';
        el.style.width = (s.width_mm * pxX) + 'px';
        el.style.height = (s.height_mm * pxY) + 'px';
        const img = document.createElement('img');
        img.src = src;
        el.appendChild(img);
        addResizeHandles(el);
        el.addEventListener('mousedown', function(e) { onItemMouseDown(e, 'sig', s.id); });
        el.addEventListener('touchstart', function(e) { onItemTouchStart(e, 'sig', s.id); }, {passive: false});
        canvas.appendChild(el);
    });
}

function addResizeHandles(el) {
    ['se','sw','ne','nw'].forEach(h => {
        const handle = document.createElement('div');
        handle.className = 'resize-handle ' + h;
        el.appendChild(handle);
    });
}

/*SIDEBAR SIGNATURES LIST*/
function addSignature() {
    signatures.push({ id: nextSigId++, image_path: '', x_mm: 50, y_mm: 160, width_mm: 40, height_mm: 20 });
    renderSignaturesList();
    renderSignatures();
    selectItem('sig', signatures[signatures.length - 1].id);
}
function addDynamicSignature(role) {
    if (signatures.some(s => s.dynamic === role)) { alert('تمت إضافة هذا التوقيع الديناميكي مسبقاً'); return; }
    signatures.push({ id: nextSigId++, dynamic: role, x_mm: 50, y_mm: 160, width_mm: 40, height_mm: 20 });
    renderSignaturesList();
    renderSignatures();
    selectItem('sig', signatures[signatures.length - 1].id);
}
function removeSignature(id) {
    if (!confirm('حذف هذا التوقيع؟')) return;
    signatures = signatures.filter(s => s.id !== id);
    if (selectedType === 'sig' && selectedId === id) selectItem(null, null);
    renderSignaturesList();
    renderSignatures();
}
function renderSignaturesList() {
    const list = document.getElementById('signaturesList');
    if (!list) return;
    list.innerHTML = signatures.map((s, i) => {
        if (s.dynamic) {
            return '<div class="border rounded p-2 mb-2 bg-light" style="cursor:pointer;" onclick="selectItem(\'sig\',' + s.id + ')">' +
                '<div class="d-flex justify-content-between align-items-center">' +
                '<small class="fw-medium text-success">' + DYNAMIC_SIG_LABELS[s.dynamic] + '</small>' +
                '<button type="button" class="btn btn-sm btn-outline-danger py-0" onclick="event.stopPropagation();removeSignature(' + s.id + ')"><i class="bi bi-x"></i></button>' +
                '</div><div class="small text-muted">صورة التوقيع تُجلب تلقائياً من مجموعة التوقيع عند الطباعة</div></div>';
        }
        const hasImg = s._preview || s.image_path;
        const imgSrc = s._preview || (s.image_path ? '{{ asset("storage") }}/' + s.image_path : '');
        return '<div class="border rounded p-2 mb-2 bg-light" style="cursor:pointer;" onclick="selectItem(\'sig\',' + s.id + ')">' +
            '<div class="d-flex justify-content-between align-items-center mb-1">' +
            '<small class="fw-medium">توقيع ' + (i + 1) + '</small>' +
            '<button type="button" class="btn btn-sm btn-outline-danger py-0" onclick="event.stopPropagation();removeSignature(' + s.id + ')"><i class="bi bi-x"></i></button>' +
            '</div>' +
            (hasImg
                ? '<div class="text-center mb-1"><img src="' + imgSrc + '" style="max-height:40px;max-width:100%;object-fit:contain;border:1px solid #dee2e6;border-radius:4px;padding:2px;background:#fff;"></div>'
                : '<div class="text-center text-muted small py-2"><i class="bi bi-image me-1"></i>اختر صورة التوقيع</div>') +
            '<input type="file" id="sigFile_' + s.id + '" name="signature_image_' + i + '" accept="image/png,image/jpeg" class="form-control form-control-sm" onchange="onSigFileChange(' + s.id + ', this)">' +
            '</div>';
    }).join('');
}
function onSigFileChange(sigId, input) {
    const file = input.files[0];
    if (!file) return;
    const sig = signatures.find(s => s.id === sigId);
    if (!sig) return;
    sig._file = file;
    const reader = new FileReader();
    reader.onload = function(e) {
        sig._preview = e.target.result;
        renderSignatures();
        if (selectedType === 'sig' && selectedId === sigId) showProps('sig', sigId);
    };
    reader.readAsDataURL(file);
}
function triggerSigFile(sigId) {
    const el = document.getElementById('sigFile_' + sigId);
    if (el) el.click();
}

/*DRAG + RESIZE (unified)*/
function onItemMouseDown(e, type, id) {
    e.stopPropagation();
    selectItem(type, id);
    if (e.target.classList.contains('resize-handle')) {
        startResize(e, type, id, e.target.className.split(' ')[1]);
        return;
    }
    startDrag(e, type, id);
}
function onItemTouchStart(e, type, id) {
    e.preventDefault();
    selectItem(type, id);
    if (e.target.classList.contains('resize-handle')) {
        startResize(e.touches[0], type, id, e.target.className.split(' ')[1]);
        return;
    }
    startDrag(e.touches[0], type, id);
}
function startDrag(e, type, id) {
    const canvas = document.getElementById('canvas');
    const rect = canvas.getBoundingClientRect();
    const item = type === 'field' ? fields.find(x => x.id === id) : signatures.find(x => x.id === id);
    if (!item) return;
    const pxX = rect.width / CANVAS_W_MM, pxY = rect.height / CANVAS_H_MM;
    dragType = type;
    dragTarget = id;
    dragOffsetX = (e.clientX - rect.left) / pxX - item.x_mm;
    dragOffsetY = (e.clientY - rect.top) / pxY - item.y_mm;
    document.addEventListener('mousemove', onDragMove);
    document.addEventListener('mouseup', onDragEnd);
}
function onDragMove(e) {
    if (!dragTarget) return;
    const canvas = document.getElementById('canvas');
    const rect = canvas.getBoundingClientRect();
    const pxX = rect.width / CANVAS_W_MM, pxY = rect.height / CANVAS_H_MM;
    const item = dragType === 'field' ? fields.find(x => x.id === dragTarget) : signatures.find(x => x.id === dragTarget);
    if (!item) return;
    item.x_mm = Math.max(0, Math.min(CANVAS_W_MM - item.width_mm, (e.clientX - rect.left) / pxX - dragOffsetX));
    item.y_mm = Math.max(0, Math.min(CANVAS_H_MM - item.height_mm, (e.clientY - rect.top) / pxY - dragOffsetY));
    if (dragType === 'field') renderFields();
    else renderSignatures();
}
function onDragEnd() {
    dragTarget = null; dragType = null;
    document.removeEventListener('mousemove', onDragMove);
    document.removeEventListener('mouseup', onDragEnd);
}

function startResize(e, type, id, handle) {
    e.stopPropagation();
    const item = type === 'field' ? fields.find(x => x.id === id) : signatures.find(x => x.id === id);
    if (!item) return;
    resizeType = type; resizeTarget = id; resizeHandle = handle;
    resizeStartX = e.clientX; resizeStartY = e.clientY;
    resizeStartW = item.width_mm; resizeStartH = item.height_mm;
    document.addEventListener('mousemove', onResizeMove);
    document.addEventListener('mouseup', onResizeEnd);
}
function onResizeMove(e) {
    if (!resizeTarget) return;
    const canvas = document.getElementById('canvas');
    const rect = canvas.getBoundingClientRect();
    const pxX = rect.width / CANVAS_W_MM, pxY = rect.height / CANVAS_H_MM;
    const item = resizeType === 'field' ? fields.find(x => x.id === resizeTarget) : signatures.find(x => x.id === resizeTarget);
    if (!item) return;
    const dx = (e.clientX - resizeStartX) / pxX;
    const dy = (e.clientY - resizeStartY) / pxY;
    if (resizeHandle.includes('e')) { item.width_mm = Math.max(10, resizeStartW + dx); }
    if (resizeHandle.includes('s')) { item.height_mm = Math.max(10, resizeStartH + dy); }
    if (resizeHandle.includes('w')) { const newW = Math.max(10, resizeStartW - dx); item.x_mm += (resizeStartW - newW); item.width_mm = newW; }
    if (resizeHandle.includes('n')) { const newH = Math.max(10, resizeStartH - dy); item.y_mm += (resizeStartH - newH); item.height_mm = newH; }
    if (resizeType === 'field') {
        if (item.type === 'barcode') { const sz = Math.max(10, item.width_mm, item.height_mm); item.width_mm = item.height_mm = sz; }
        renderFields();
    } else renderSignatures();
}
function onResizeEnd() {
    resizeTarget = null; resizeType = null;
    document.removeEventListener('mousemove', onResizeMove);
    document.removeEventListener('mouseup', onResizeEnd);
}

/*PROPERTIES (unified)*/
function showProps(type, id) {
    const panel = document.getElementById('propsContent');
    if (!id) { panel.innerHTML = '<p class="text-muted small">اختر حقلاً أو توقيعاً لعرض خصائصه</p>'; return; }
    if (type === 'sig') {
        const s = signatures.find(x => x.id === id);
        if (!s) return;
        const imgSrc = s.dynamic ? '' : (s._preview || (s.image_path ? '{{ asset("storage") }}/' + s.image_path : ''));
        let html = '<div class="prop-group"><label>النوع</label><input value="' + (s.dynamic ? 'توقيع ديناميكي — ' + DYNAMIC_SIG_LABELS[s.dynamic] : 'توقيع ثابت') + '" readonly style="background:#f1f5f9;"></div>'
            + '<div class="prop-group"><label>الموقع X (مم)</label><input type="number" value="' + s.x_mm + '" step="1" onchange="updateSig(' + id + ',\'x_mm\',parseFloat(this.value)||0)"></div>'
            + '<div class="prop-group"><label>الموقع Y (مم)</label><input type="number" value="' + s.y_mm + '" step="1" onchange="updateSig(' + id + ',\'y_mm\',parseFloat(this.value)||0)"></div>'
            + '<div class="prop-group"><label>العرض (مم)</label><input type="number" value="' + s.width_mm + '" step="1" min="10" onchange="updateSig(' + id + ',\'width_mm\',parseFloat(this.value)||10)"></div>'
            + '<div class="prop-group"><label>الارتفاع (مم)</label><input type="number" value="' + s.height_mm + '" step="1" min="5" onchange="updateSig(' + id + ',\'height_mm\',parseFloat(this.value)||5)"></div>'
            + '<div class="prop-group"><label>' + (s.dynamic ? 'المصدر' : 'الصورة') + '</label>';
        if (s.dynamic) {
            html += '<div class="small text-muted">تُجلب الصورة من مجموعة التوقيعات المرتبطة بالشهادة</div>';
        } else {
            if (imgSrc) {
                html += '<div class="text-center mb-2 p-2 border rounded bg-white"><img src="' + imgSrc + '" style="max-height:60px;max-width:100%;object-fit:contain;"></div>';
            }
            html += '<button type="button" class="btn btn-sm btn-outline-primary w-100" onclick="triggerSigFile(' + id + ')"><i class="bi bi-image me-1"></i> ' + (imgSrc ? 'استبدال الصورة' : 'اختر صورة التوقيع') + '</button>';
        }
        panel.innerHTML = html;
        return;
    }
    const f = fields.find(x => x.id === id);
    if (!f) return;
    const labels = { student_name: 'اسم الطالب', student_code: 'كود الطالب', course_name: 'المقرر', project_name: 'المشروع', course_dates: 'تاريخا الدورة', center_sentence: 'عبارة المركز', period_name: 'الفترة', center_name: 'المركز', certificate_number: 'رقم الشهادة', issue_date: 'تاريخ الإصدار', instructor_name: 'اسم المدرب', center_manager_name: 'اسم مدير المكتب', project_manager_name: 'اسم مدير المشروع', evaluation: 'التقييم', course_hours: 'ساعات الدورة', logo: 'الشعار', barcode: 'باركود', text: 'نص حر' };
    let html = '<div class="prop-group"><label>النوع</label><input value="' + (labels[f.type] || f.type) + '" readonly style="background:#f1f5f9;"></div>';
    if (f.type === 'text') {
        html += '<div class="prop-group"><label>النص العربي</label><input value="' + (f.label_ar || f.label || '') + '" onchange="updateProp(' + id + ',\'label_ar\',this.value)"></div>';
        html += '<div class="prop-group"><label>النص الإنكليزي</label><input value="' + (f.label_en || f.label || '') + '" onchange="updateProp(' + id + ',\'label_en\',this.value)"></div>';
    }
    html += '<div class="prop-group"><label>الموقع X (مم)</label><input type="number" value="' + f.x_mm + '" step="1" onchange="updateProp(' + id + ',\'x_mm\',parseFloat(this.value)||0)"></div>';
    html += '<div class="prop-group"><label>الموقع Y (مم)</label><input type="number" value="' + f.y_mm + '" step="1" onchange="updateProp(' + id + ',\'y_mm\',parseFloat(this.value)||0)"></div>';
    if (f.type === 'barcode') {
        html += '<div class="prop-group"><label>حجم الباركود (مم)</label><input type="number" value="' + f.width_mm + '" step="1" min="10" max="100" onchange="setBarcodeSize(' + id + ',parseFloat(this.value)||30)"></div>';
    } else {
        html += '<div class="prop-group"><label>العرض (مم)</label><input type="number" value="' + f.width_mm + '" step="1" min="10" onchange="updateProp(' + id + ',\'width_mm\',parseFloat(this.value)||10)"></div>';
        html += '<div class="prop-group"><label>الارتفاع (مم)</label><input type="number" value="' + f.height_mm + '" step="1" min="5" onchange="updateProp(' + id + ',\'height_mm\',parseFloat(this.value)||5)"></div>';
    }
    if (f.type !== 'logo') html += '<div class="prop-group"><label>حجم الخط (pt)</label><input type="number" value="' + f.font_size + '" step="1" min="6" max="72" onchange="updateProp(' + id + ',\'font_size\',parseFloat(this.value)||12)"></div>';
    if (f.type !== 'logo') {
    html += '<div class="prop-group"><label>وزن الخط</label><select onchange="updateProp(' + id + ',\'font_weight\',this.value)">'
        + '<option value="400"' + (f.font_weight == 400 ? ' selected' : '') + '>عادي</option>'
        + '<option value="500"' + (f.font_weight == 500 ? ' selected' : '') + '>متوسط</option>'
        + '<option value="700"' + (f.font_weight == 700 ? ' selected' : '') + '>غامق</option>'
        + '</select></div>';
    html += '<div class="prop-group"><label>اللون</label><input type="color" value="' + f.color + '" onchange="updateProp(' + id + ',\'color\',this.value)"></div>';
    html += '<div class="prop-group"><label>المحاذاة</label><select onchange="updateProp(' + id + ',\'align\',this.value)">'
        + '<option value="center"' + (f.align == 'center' ? ' selected' : '') + '>وسط</option>'
        + '<option value="right"' + (f.align == 'right' ? ' selected' : '') + '>يمين</option>'
        + '<option value="left"' + (f.align == 'left' ? ' selected' : '') + '>يسار</option>'
        + '</select></div>';
    }
    panel.innerHTML = html;
}

function updateProp(id, prop, value) {
    const f = fields.find(x => x.id === id);
    if (!f) return;
    f[prop] = value;
    if (f.type === 'barcode' && (prop === 'width_mm' || prop === 'height_mm')) { f.width_mm = f.height_mm = value; }
    renderFields();
    if (selectedType === 'field' && selectedId === id) showProps('field', id);
}
function setBarcodeSize(id, size) {
    const f = fields.find(x => x.id === id);
    if (!f) return;
    f.width_mm = f.height_mm = Math.max(10, Math.min(100, size));
    renderFields();
    if (selectedType === 'field' && selectedId === id) showProps('field', id);
}
function updateSig(id, prop, value) {
    const s = signatures.find(x => x.id === id);
    if (!s) return;
    s[prop] = value;
    renderSignatures();
    if (selectedType === 'sig' && selectedId === id) showProps('sig', id);
}

/*BACKGROUND*/
function previewBackground(e) {
    const file = e.target.files[0];
    if (!file) return;
    const reader = new FileReader();
    reader.onload = function(ev) {
        const canvas = document.getElementById('canvas');
        const existing = canvas.querySelector('.bg-img');
        if (existing) existing.remove();
        const img = document.createElement('img');
        img.className = 'bg-img';
        img.src = ev.target.result;
        img.style.cssText = 'position:absolute;top:0;left:0;width:100%;height:100%;object-fit:fill;pointer-events:none;z-index:1;';
        canvas.prepend(img);
    };
    reader.readAsDataURL(file);
}

/*FONT*/
function updateFontFamily(font) {
    document.getElementById('fontFamilySelect').value = font;
    document.querySelector('[name="font_family"]').value = font;
    document.querySelectorAll('.canvas-field').forEach(el => {
        el.style.fontFamily = font || "'Tajawal', sans-serif";
    });
}

/*SAVE*/
function saveDesign() {
    if (!fields.some(f => f.type === 'student_name')) { alert('يجب إضافة حقل "اسم الطالب"'); return; }
    if (!fields.some(f => f.type === 'certificate_number')) { alert('يجب إضافة حقل "رقم الشهادة"'); return; }
    document.getElementById('fieldsConfig').value = JSON.stringify(fields);
    const cleanSignatures = signatures.map(function(s) {
        const copy = Object.assign({}, s);
        delete copy._preview;
        delete copy._file;
        return copy;
    });
    document.getElementById('signaturesConfig').value = JSON.stringify(cleanSignatures);
    signatures.forEach(function(s) {
        if (s._file) {
            var input = document.getElementById('sigFile_' + s.id);
            if (input) {
                var dt = new DataTransfer();
                dt.items.add(s._file);
                input.files = dt.files;
            }
        }
    });
    document.getElementById('designForm').submit();
}

@if (isset($design) && $design->font_family)
    document.addEventListener('DOMContentLoaded', function() {
        document.querySelector('[name="font_family"]').value = '{{ $design->font_family }}';
        document.getElementById('fontFamilySelect').value = '{{ $design->font_family }}';
    });
@endif
</script>
@endpush
