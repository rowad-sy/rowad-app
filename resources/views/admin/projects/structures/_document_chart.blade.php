@php
    $layoutNodes = $version->nodes->whereNotNull('display_column');
    $columns = collect(['right', 'center', 'left'])->mapWithKeys(fn ($column) => [
        $column => $layoutNodes->where('display_column', $column)->sortBy(fn ($node) => [$node->display_order ?? 999, $node->sort_order]),
    ]);
    $topNodes = collect();
    $cursor = $version->rootNodes->first(fn ($node) => $node->type === 'position' && !$node->display_column);
    while ($cursor && $topNodes->count() < 3) {
        $topNodes->push($cursor);
        $cursor = $cursor->children->first(fn ($node) => $node->type === 'position' && !$node->display_column);
    }
    $locations = collect($version->suggested_locations ?: $version->centers->pluck('name')->all())->filter();
@endphp

<div class="document-structure-chart">
    <div class="document-structure-chart__project">مشروع {{ $project->name }}</div>

    <div class="document-structure-chart__leadership">
        @foreach ($topNodes as $topIndex => $node)
            <div class="document-structure-chart__top-node {{ $topIndex < 2 ? 'is-manager' : 'is-officer' }}">
                <span>{{ $node->title }}</span>
                @if ($topIndex >= 2 && $node->required_count)
                    <b>{{ $node->required_count }}</b>
                @endif
            </div>
        @endforeach
    </div>

    <div class="document-structure-chart__columns">
        @foreach (['right', 'center', 'left'] as $column)
            <div class="document-structure-chart__column is-{{ $column }}">
                @foreach ($columns[$column] as $node)
                    @if ($node->type === 'note')
                        <div class="document-structure-chart__note">{{ $node->notes ?: $node->title }}</div>
                    @else
                        <div class="document-structure-chart__node">
                            <span>{{ $node->title }}</span>
                            @if ($node->required_count)
                                <b>({{ $node->required_count }})</b>
                            @endif
                        </div>
                    @endif
                @endforeach
            </div>
        @endforeach
    </div>

    @if ($locations->isNotEmpty())
        <div class="document-structure-chart__locations">
            أماكن التنفيذ: {{ $locations->join(' - ') }}
        </div>
    @endif
</div>
