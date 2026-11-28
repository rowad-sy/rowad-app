<ul class="structure-chart-level">
    @foreach ($nodes as $chartNode)
        <li class="structure-chart-branch">
            <article class="structure-chart-node structure-chart-node--{{ $chartNode->type }}">
                <div class="structure-chart-node__title">{{ $chartNode->title }}</div>
                <div class="structure-chart-node__meta">
                    <span>{{ $nodeTypes[$chartNode->type] ?? $chartNode->type }}</span>
                    @if (!is_null($chartNode->required_count))
                        <span class="structure-chart-node__count" title="العدد المطلوب">
                            <i class="bi bi-people"></i> {{ $chartNode->required_count }}
                        </span>
                    @endif
                </div>
                @if ($chartNode->external_entity)
                    <div class="structure-chart-node__external">{{ $chartNode->external_entity }}</div>
                @endif
            </article>

            @if ($chartNode->children->isNotEmpty())
                @include('admin.projects.structures._chart', ['nodes' => $chartNode->children])
            @endif
        </li>
    @endforeach
</ul>
