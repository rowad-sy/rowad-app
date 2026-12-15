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
    $documentDesign = array_merge(['primary_color' => '#f36b21', 'secondary_color' => '#176985', 'font_family' => 'Tajawal', 'column_layout' => 'equal', 'card_spacing' => 10], $version->design_config ?? []);
    $nodeVisualStyle = function ($node) {
        if (empty($node->visual_config)) return '';
        $style = $node->visual_config;
        return collect([
            'background-color' => $style['background_color'] ?? null, 'color' => $style['text_color'] ?? null,
            'border-color' => $style['border_color'] ?? null, 'font-size' => isset($style['font_size']) ? $style['font_size'].'px' : null,
            'font-weight' => $style['font_weight'] ?? null, 'border-radius' => isset($style['border_radius']) ? $style['border_radius'].'px' : null,
            'width' => isset($style['width_percent']) ? $style['width_percent'].'%' : null,
        ])->filter()->map(fn ($value, $key) => "$key:$value")->join(';');
    };
@endphp

<div class="document-structure-chart" style="--document-orange:{{ $documentDesign['primary_color'] }};--document-blue:{{ $documentDesign['secondary_color'] }};--document-gap:{{ $documentDesign['card_spacing'] }}px;font-family:'{{ $documentDesign['font_family'] }}',sans-serif">
    <svg class="document-structure-chart__relations" aria-hidden="true"></svg>
    <div class="document-structure-chart__project">مشروع {{ $project->name }}</div>

    <div class="document-structure-chart__leadership">
        @foreach ($topNodes as $topIndex => $node)
            <div class="document-structure-chart__top-node {{ $topIndex < 2 ? 'is-manager' : 'is-officer' }}" data-node-id="{{ $node->id }}" data-parent-id="{{ $node->parent_id }}" style="{{ $nodeVisualStyle($node) }}">
                <span>{{ $node->title }}</span>
                @if ($topIndex >= 2 && $node->required_count)
                    <b>{{ $node->required_count }}</b>
                @endif
            </div>
        @endforeach
    </div>

    <div class="document-structure-chart__columns" data-layout="{{ $documentDesign['column_layout'] }}">
        @foreach (['right', 'center', 'left'] as $column)
            <div class="document-structure-chart__column is-{{ $column }}">
                @foreach ($columns[$column] as $node)
                    @if ($node->type === 'note')
                        <div class="document-structure-chart__note" data-node-id="{{ $node->id }}" data-parent-id="{{ $node->parent_id }}">{{ $node->notes ?: $node->title }}</div>
                    @else
                        <div class="document-structure-chart__node" data-node-id="{{ $node->id }}" data-parent-id="{{ $node->parent_id }}" style="{{ $nodeVisualStyle($node) }}">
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
