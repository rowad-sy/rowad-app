@php
    $leadership = collect();
    $cursor = $version->rootNodes->first(fn ($node) => $node->type === 'position' && !$node->display_column);
    while ($cursor && $leadership->count() < 20) {
        $leadership->push($cursor);
        $cursor = $cursor->children->first(fn ($node) => $node->type === 'position' && !$node->display_column);
    }
    $leadershipIds = $leadership->pluck('id');
    $zones = collect(['right', 'center', 'left'])->mapWithKeys(fn ($column) => [
        $column => $version->nodes->where('display_column', $column)->sortBy(fn ($node) => [$node->display_order ?? 999, $node->sort_order]),
    ]);
    $unassigned = $version->nodes->reject(fn ($node) => $leadershipIds->contains($node->id) || filled($node->display_column));
@endphp

<div class="structure-designer" id="structure-designer" data-save-url="{{ route('admin.projects.structure.layout.update', [$project, $version]) }}">
    <div class="alert alert-light border d-flex flex-wrap justify-content-between align-items-center gap-2">
        <div><strong>المحرر المرئي</strong><div class="small text-muted">اسحب العناصر من المقبض، ورتبها في التسلسل الإداري أو الأعمدة الثلاثة.</div></div>
        <div class="d-flex align-items-center gap-2"><span class="small" id="layout-save-status"></span><button class="btn btn-primary btn-sm" type="button" id="save-structure-layout"><i class="bi bi-check2-circle me-1"></i>حفظ التوزيع</button></div>
    </div>

    <div class="structure-designer__leadership">
        <h3>التسلسل الإداري</h3>
        <div class="structure-dropzone is-leadership" data-zone="leadership">
            @foreach ($leadership as $node) @include('admin.projects.structures._designer_node', ['designerNode' => $node]) @endforeach
            <div class="structure-dropzone__empty">اسحب المناصب الإدارية إلى هنا</div>
        </div>
    </div>

    <div class="structure-designer__columns">
        @foreach (['right' => 'العمود الأيمن', 'center' => 'العمود الأوسط', 'left' => 'العمود الأيسر'] as $zone => $label)
            <section><h3>{{ $label }}</h3><div class="structure-dropzone" data-zone="{{ $zone }}">
                @foreach ($zones[$zone] as $node) @include('admin.projects.structures._designer_node', ['designerNode' => $node]) @endforeach
                <div class="structure-dropzone__empty">أفلت العناصر هنا</div>
            </div></section>
        @endforeach
    </div>

    <section class="structure-designer__unassigned"><h3>عناصر غير موزعة</h3><div class="structure-dropzone" data-zone="unassigned">
        @foreach ($unassigned as $node) @include('admin.projects.structures._designer_node', ['designerNode' => $node]) @endforeach
        <div class="structure-dropzone__empty">لا توجد عناصر غير موزعة</div>
    </div></section>
</div>
