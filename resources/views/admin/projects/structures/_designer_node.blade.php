<div class="structure-designer-node" draggable="true" data-node-id="{{ $designerNode->id }}">
    <i class="bi bi-grip-vertical structure-designer-node__handle" aria-hidden="true"></i>
    <div class="flex-grow-1"><strong>{{ $designerNode->title }}</strong><small>{{ $nodeTypes[$designerNode->type] ?? $designerNode->type }}@if (!is_null($designerNode->required_count)) · العدد {{ $designerNode->required_count }}@endif</small></div>
    <select class="form-select form-select-sm structure-designer-node__zone" aria-label="نقل {{ $designerNode->title }}">
        <option value="leadership">الإدارة</option><option value="right">يمين</option><option value="center">وسط</option><option value="left">يسار</option><option value="unassigned">غير موزع</option>
    </select>
</div>
