<div class="structure-node-editor" id="structure-node-editor">
    <div class="d-flex justify-content-between align-items-start gap-2 mb-3">
        <div><h3 class="mb-1" id="node-form-title">عنصر جديد</h3><small class="text-muted" id="node-form-hint">أدخل البيانات أو اختر بطاقة لتعديلها</small></div>
        <span class="badge text-bg-light border" id="node-save-status">جاهز</span>
    </div>
    <button class="btn btn-outline-primary btn-sm w-100 mb-3" type="button" id="new-structure-node"><i class="bi bi-plus-circle me-1"></i>إضافة عنصر جديد</button>
    <form method="POST" action="{{ route('admin.projects.structure.nodes.save', [$project, $version]) }}" id="structure-node-form">
        @csrf
        <input type="hidden" name="node_id" id="node-id">
        <input type="hidden" name="version_updated_at" id="node-version-updated-at" value="{{ $version->updated_at->toJSON() }}">
        <label class="form-label small" for="node-title">النص / العنوان</label>
        <input id="node-title" name="title" class="form-control form-control-sm mb-2" required maxlength="255" placeholder="مثال: مدير المشروع">
        <label class="form-label small" for="node-type">نوع العنصر</label>
        <select id="node-type" name="type" class="form-select form-select-sm mb-2">@foreach ($nodeTypes as $key => $label)<option value="{{ $key }}">{{ $label }}</option>@endforeach</select>
        <label class="form-label small" for="node-parent">يتبع إلى</label>
        <select id="node-parent" name="parent_id" class="form-select form-select-sm mb-2"><option value="">عنصر رئيسي</option>@foreach ($version->nodes as $item)<option value="{{ $item->id }}">{{ $item->title }}</option>@endforeach</select>
        <div class="row g-2 mb-2"><div class="col-6"><label class="form-label small" for="node-count">العدد</label><input id="node-count" name="required_count" type="number" min="0" class="form-control form-control-sm"></div><div class="col-6"><label class="form-label small" for="node-order">الترتيب</label><input id="node-order" name="sort_order" type="number" min="1" value="1" class="form-control form-control-sm" required></div></div>
        <label class="form-label small" for="node-external">الجهة الخارجية</label>
        <input id="node-external" name="external_entity" class="form-control form-control-sm mb-2" maxlength="255">
        <label class="form-label small" for="node-notes">ملاحظات</label>
        <textarea id="node-notes" name="notes" class="form-control form-control-sm mb-3" rows="2"></textarea>
        <div class="d-grid gap-2"><button class="btn btn-primary btn-sm" type="submit"><i class="bi bi-check2 me-1"></i>حفظ العنصر</button><button class="btn btn-outline-secondary btn-sm d-none" type="button" id="cancel-node-edit">إلغاء التعديل</button></div>
    </form>
</div>
