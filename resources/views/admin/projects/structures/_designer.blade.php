@php
    $leadership = collect();
    $cursor = $version->rootNodes->first(fn ($node) => $node->type === 'position' && !$node->display_column);
    while ($cursor && $leadership->count() < 20) { $leadership->push($cursor); $cursor = $cursor->children->first(fn ($node) => $node->type === 'position' && !$node->display_column); }
    $leadershipIds = $leadership->pluck('id');
    $zones = collect(['right', 'center', 'left'])->mapWithKeys(fn ($column) => [$column => $version->nodes->where('display_column', $column)->sortBy(fn ($node) => [$node->display_order ?? 999, $node->sort_order])]);
    $unassigned = $version->nodes->reject(fn ($node) => $leadershipIds->contains($node->id) || filled($node->display_column));
    $design = array_merge(['primary_color' => '#f36b21', 'secondary_color' => '#176985', 'font_family' => 'Tajawal', 'column_layout' => 'equal', 'card_spacing' => 10], $version->design_config ?? []);
@endphp

<div class="structure-designer" id="structure-designer" data-save-url="{{ route('admin.projects.structure.layout.update', [$project, $version]) }}" data-version-updated-at="{{ $version->updated_at->toJSON() }}" data-design='@json($design)'>
    <div class="structure-designer__toolbar">
        <div><strong><i class="bi bi-grid-3x3-gap me-1"></i>مصمم الهيكلية</strong><div class="small text-muted">اسحب البطاقات، ثم اختر أي بطاقة لتعديل مظهرها.</div></div>
        <div class="d-flex align-items-center gap-2"><span class="small text-muted" id="layout-save-status"><i class="bi bi-cloud-check me-1"></i>محفوظ</span><button class="btn btn-outline-secondary btn-sm active" type="button" id="toggle-structure-relations" aria-pressed="true" title="إظهار أو إخفاء خطوط العلاقات"><i class="bi bi-bezier2 me-1"></i>العلاقات</button><div class="btn-group btn-group-sm"><button class="btn btn-outline-secondary" type="button" id="structure-layout-undo" disabled title="تراجع"><i class="bi bi-arrow-counterclockwise"></i></button><button class="btn btn-outline-secondary" type="button" id="structure-layout-redo" disabled title="إعادة"><i class="bi bi-arrow-clockwise"></i></button></div><button class="btn btn-primary btn-sm" type="button" id="save-structure-layout"><i class="bi bi-check2-circle me-1"></i>حفظ الآن</button></div>
    </div>

    <div class="structure-designer__workspace">
        <aside class="structure-designer__settings">
            <h3>إعداد الصفحة</h3>
            <label class="form-label small" for="design-column-layout">تقسيم الأعمدة</label>
            <select class="form-select form-select-sm mb-2 js-design-setting" id="design-column-layout" data-setting="column_layout"><option value="equal" @selected($design['column_layout'] === 'equal')>أعمدة متساوية</option><option value="center-wide" @selected($design['column_layout'] === 'center-wide')>الوسط أوسع</option><option value="sides-wide" @selected($design['column_layout'] === 'sides-wide')>الجانبان أوسع</option></select>
            <label class="form-label small" for="design-font">الخط</label>
            <select class="form-select form-select-sm mb-2 js-design-setting" id="design-font" data-setting="font_family">@foreach (['Tajawal', 'Sakkal Majalla', 'Arial'] as $font)<option value="{{ $font }}" @selected($design['font_family'] === $font)>{{ $font }}</option>@endforeach</select>
            <div class="row g-2 mb-2"><div class="col-6"><label class="form-label small">اللون الرئيسي</label><input type="color" class="form-control form-control-color w-100 js-design-setting" data-setting="primary_color" value="{{ $design['primary_color'] }}"></div><div class="col-6"><label class="form-label small">اللون الثانوي</label><input type="color" class="form-control form-control-color w-100 js-design-setting" data-setting="secondary_color" value="{{ $design['secondary_color'] }}"></div></div>
            <label class="form-label small">تباعد البطاقات <span id="design-spacing-value">{{ $design['card_spacing'] }}</span>px</label><input type="range" class="form-range js-design-setting" data-setting="card_spacing" min="4" max="30" value="{{ $design['card_spacing'] }}">
            <button class="btn btn-outline-secondary btn-sm w-100 mt-2" type="button" id="reset-design-theme"><i class="bi bi-arrow-repeat me-1"></i>استعادة الهوية الافتراضية</button>
            <hr><h3>عناصر غير موزعة</h3>
            <div class="structure-dropzone structure-palette" data-zone="unassigned">@foreach ($unassigned as $node) @include('admin.projects.structures._designer_node', ['designerNode' => $node]) @endforeach<div class="structure-dropzone__empty">لا توجد عناصر غير موزعة</div></div>
        </aside>

        <div class="structure-designer__stage"><div class="structure-artboard" id="structure-artboard">
            <svg class="structure-relations-layer" id="structure-relations-layer" aria-hidden="true"></svg>
            <div class="structure-artboard__project">مشروع {{ $project->name }}</div>
            <div class="structure-artboard__leadership"><span class="structure-zone-label">التسلسل الإداري</span><div class="structure-dropzone is-leadership" data-zone="leadership">@foreach ($leadership as $node) @include('admin.projects.structures._designer_node', ['designerNode' => $node]) @endforeach<div class="structure-dropzone__empty">اسحب المناصب الإدارية إلى هنا</div></div></div>
            <div class="structure-artboard__columns" data-layout="{{ $design['column_layout'] }}">@foreach (['right' => 'العمود الأيمن', 'center' => 'العمود الأوسط', 'left' => 'العمود الأيسر'] as $zone => $label)<section><span class="structure-zone-label">{{ $label }}</span><div class="structure-dropzone" data-zone="{{ $zone }}">@foreach ($zones[$zone] as $node) @include('admin.projects.structures._designer_node', ['designerNode' => $node]) @endforeach<div class="structure-dropzone__empty">أفلت العناصر هنا</div></div></section>@endforeach</div>
            <div class="structure-artboard__footer">أماكن التنفيذ: {{ collect($version->suggested_locations ?: $version->centers->pluck('name')->all())->filter()->join(' - ') ?: 'تحدد عند ربط المراكز' }}</div>
        </div></div>

        <aside class="structure-designer__inspector" id="structure-style-inspector">
            @include('admin.projects.structures._node_form')
            <hr>
            <div class="structure-inspector-empty text-center text-muted small py-3"><i class="bi bi-palette fs-4 d-block mb-2"></i>اختر بطاقة لإظهار خصائص تصميمها</div>
            <div class="structure-inspector-fields d-none"><h3>مظهر البطاقة</h3><div class="small fw-semibold mb-3" id="style-node-title"></div>
                <div class="row g-2 mb-2"><div class="col-4"><label class="form-label small">الخلفية</label><input type="color" class="form-control form-control-color w-100 js-node-style" data-style="background_color"></div><div class="col-4"><label class="form-label small">النص</label><input type="color" class="form-control form-control-color w-100 js-node-style" data-style="text_color"></div><div class="col-4"><label class="form-label small">الحدود</label><input type="color" class="form-control form-control-color w-100 js-node-style" data-style="border_color"></div></div>
                <label class="form-label small">حجم الخط</label><input type="range" class="form-range js-node-style" data-style="font_size" min="8" max="24"><label class="form-label small">وزن الخط</label><select class="form-select form-select-sm mb-2 js-node-style" data-style="font_weight"><option value="400">عادي</option><option value="500">متوسط</option><option value="700">عريض</option></select><label class="form-label small">استدارة الزوايا</label><input type="range" class="form-range js-node-style" data-style="border_radius" min="0" max="24"><label class="form-label small">عرض البطاقة</label><input type="range" class="form-range js-node-style" data-style="width_percent" min="50" max="100">
                <button class="btn btn-outline-secondary btn-sm w-100 mt-2" type="button" id="reset-node-style">استخدام النمط الافتراضي</button><hr><p class="text-muted small mb-0">لتعديل العنوان أو العدد أو العنصر الأب، استخدم خصائص العنصر في اللوحة الجانبية للصفحة.</p>
            </div>
        </aside>
    </div>
</div>
