<ul class="list-unstyled ps-0 ms-0">
    @foreach ($nodes as $treeNode)
        <li class="mb-2 structure-tree-item">
            <div class="border rounded p-2 bg-white d-flex justify-content-between gap-2 align-items-start">
                <div>
                    <div class="fw-semibold">
                        {{ $treeNode->title }}
                        @if (!is_null($treeNode->required_count))
                            <span class="badge text-bg-light border">{{ $treeNode->required_count }}</span>
                        @endif
                    </div>
                    <div class="small text-muted">
                        {{ $nodeTypes[$treeNode->type] ?? $treeNode->type }}
                        @if ($treeNode->external_entity) · {{ $treeNode->external_entity }} @endif
                    </div>
                    @if ($treeNode->notes)<div class="small mt-1">{{ $treeNode->notes }}</div>@endif
                </div>
                @if ($version->status === 'draft' && ($canEditStructure || $canDeleteStructure))
                    @php
                        $nodeEditorData = [
                            'id' => $treeNode->id,
                            'parent_id' => $treeNode->parent_id,
                            'type' => $treeNode->type,
                            'title' => $treeNode->title,
                            'required_count' => $treeNode->required_count,
                            'sort_order' => $treeNode->sort_order,
                            'notes' => $treeNode->notes,
                            'external_entity' => $treeNode->external_entity,
                        ];
                    @endphp
                    <div class="d-flex gap-1">
                        @if ($canEditStructure)
                        <button type="button" class="btn btn-sm btn-outline-primary js-add-structure-child"
                                data-parent-id="{{ $treeNode->id }}" data-parent-title="{{ $treeNode->title }}" title="إضافة عنصر تابع">
                            <i class="bi bi-plus-lg"></i>
                        </button>
                        <button type="button" class="btn btn-sm btn-outline-secondary js-edit-structure-node"
                                data-node='@json($nodeEditorData)'>
                            <i class="bi bi-pencil"></i>
                        </button>
                        @endif
                        @if ($canDeleteStructure)
                        <form method="POST" action="{{ route('admin.projects.structure.nodes.destroy', [$project, $version, $treeNode]) }}"
                              onsubmit="return confirm('سيتم حذف العنصر وكل العناصر التابعة له. هل تريد المتابعة؟')">
                            @csrf @method('DELETE')
                            <button class="btn btn-sm btn-outline-danger" type="submit"><i class="bi bi-trash"></i></button>
                        </form>
                        @endif
                    </div>
                @endif
            </div>
            @if ($treeNode->children->isNotEmpty())
                <div class="border-start border-2 ps-3 mt-2 ms-3">
                    @include('admin.projects.structures._tree', ['nodes' => $treeNode->children])
                </div>
            @endif
        </li>
    @endforeach
</ul>
