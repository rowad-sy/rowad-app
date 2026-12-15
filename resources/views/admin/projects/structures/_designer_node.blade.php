@php
    $designerNodeData = [
        'id' => $designerNode->id,
        'parent_id' => $designerNode->parent_id,
        'type' => $designerNode->type,
        'title' => $designerNode->title,
        'required_count' => $designerNode->required_count,
        'sort_order' => $designerNode->sort_order,
        'notes' => $designerNode->notes,
        'external_entity' => $designerNode->external_entity,
    ];
    $designerNodeStyle = array_merge(['background_color' => '#ffffff', 'text_color' => '#181818', 'border_color' => '#ffad55', 'font_size' => 13, 'font_weight' => 500, 'border_radius' => 8, 'width_percent' => 100], $designerNode->visual_config ?? []);
@endphp
<div class="structure-designer-node js-select-designer-node" tabindex="0" role="button"
     data-node-id="{{ $designerNode->id }}" data-parent-id="{{ $designerNode->parent_id }}" data-node='@json($designerNodeData)' data-style='@json($designerNodeStyle)' aria-label="تعديل {{ $designerNode->title }}"
     style="--node-bg:{{ $designerNodeStyle['background_color'] }};--node-text:{{ $designerNodeStyle['text_color'] }};--node-border:{{ $designerNodeStyle['border_color'] }};--node-size:{{ $designerNodeStyle['font_size'] }}px;--node-weight:{{ $designerNodeStyle['font_weight'] }};--node-radius:{{ $designerNodeStyle['border_radius'] }}px;--node-width:{{ $designerNodeStyle['width_percent'] }}%;">
    <i class="bi bi-grip-vertical structure-designer-node__handle" aria-hidden="true"></i>
    <div class="flex-grow-1 structure-designer-node__content"><strong>{{ $designerNode->title }}</strong><small>{{ $nodeTypes[$designerNode->type] ?? $designerNode->type }}@if (!is_null($designerNode->required_count)) · العدد {{ $designerNode->required_count }}@endif</small></div>
    @if ($canEditStructure)
        <button type="button" class="btn btn-sm btn-link structure-designer-node__add js-add-structure-child" data-parent-id="{{ $designerNode->id }}" data-parent-title="{{ $designerNode->title }}" title="إضافة عنصر تابع"><i class="bi bi-plus-circle"></i></button>
    @endif
    <select class="form-select form-select-sm structure-designer-node__zone" aria-label="نقل {{ $designerNode->title }}" onclick="event.stopPropagation()">
        <option value="leadership">الإدارة</option><option value="right">يمين</option><option value="center">وسط</option><option value="left">يسار</option><option value="unassigned">غير موزع</option>
    </select>
</div>
