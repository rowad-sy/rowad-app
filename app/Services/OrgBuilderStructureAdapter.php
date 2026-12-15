<?php

namespace App\Services;

use Illuminate\Validation\ValidationException;

class OrgBuilderStructureAdapter
{
    public function supports(array $payload): bool
    {
        return isset($payload['charts']) || (isset($payload['levels']) && isset($payload['columns']));
    }

    /** @return array{payload: array, warnings: array<int, string>} */
    public function convert(array $payload): array
    {
        $charts = isset($payload['charts']) ? $payload['charts'] : [$payload];
        if (! is_array($charts) || count($charts) !== 1 || ! is_array($charts[0] ?? null)) {
            throw ValidationException::withMessages([
                'structure_file' => 'يجب أن يحتوي ملف org-builder على هيكلية واحدة فقط عند استيراده إلى مشروع.',
            ]);
        }

        $chart = $charts[0];
        $levels = is_array($chart['levels'] ?? null) ? $chart['levels'] : [];
        $columns = is_array($chart['columns'] ?? null) ? $chart['columns'] : [];
        $total = count($levels) + count($columns);
        foreach ($columns as $column) {
            $total += 1 + count(is_array($column['items'] ?? null) ? $column['items'] : []);
            $total += filled($column['footNote'] ?? null) ? 1 : 0;
        }
        if ($total > 500) {
            throw ValidationException::withMessages(['structure_file' => 'تتجاوز الهيكلية الحد الأقصى المسموح وهو 500 عنصر.']);
        }

        $nodes = [];
        $parentKey = null;
        foreach ($levels as $index => $level) {
            $key = 'level-'.($index + 1);
            $nodes[] = $this->node($key, $parentKey, $level, $index + 1, null, null, true);
            $parentKey = $key;
        }

        $zones = ['right', 'center', 'left'];
        foreach ($columns as $columnIndex => $column) {
            if (! is_array($column)) {
                continue;
            }
            $zone = $zones[$columnIndex % count($zones)];
            $headKey = 'column-'.($columnIndex + 1);
            $head = is_array($column['head'] ?? null) ? $column['head'] : ['title' => 'مجموعة '.($columnIndex + 1)];
            $nodes[] = $this->node($headKey, $parentKey, $head, 1, $zone, 1);
            $items = is_array($column['items'] ?? null) ? $column['items'] : [];
            foreach ($items as $itemIndex => $item) {
                $nodes[] = $this->node($headKey.'-item-'.($itemIndex + 1), $headKey, is_array($item) ? $item : [], $itemIndex + 1, $zone, $itemIndex + 2);
            }
            if (filled($column['footNote'] ?? null)) {
                $nodes[] = [
                    'key' => $headKey.'-note', 'parent_key' => $headKey, 'type' => 'note',
                    'title' => 'ملاحظة', 'required_count' => null, 'sort_order' => count($items) + 1,
                    'display_column' => $zone, 'display_order' => count($items) + 2,
                    'notes' => $this->text($column['footNote'], 5000),
                ];
            }
        }

        $colors = is_array($chart['colors'] ?? null) ? $chart['colors'] : [];
        $warnings = [];
        if (count($columns) > 3) {
            $warnings[] = 'وُزعت الأعمدة الزائدة بالتتابع على الأعمدة الثلاثة المتاحة؛ راجع توزيعها في المحرر.';
        }

        return ['payload' => [
            'schema_version' => ProjectStructureJsonService::SCHEMA_VERSION,
            'structure' => [
                'key' => $this->text($chart['id'] ?? null, 100),
                'name' => $this->text($chart['name'] ?? $chart['title'] ?? null, 255) ?? 'هيكلية مستوردة',
                'source_project_name' => $this->text($chart['title'] ?? $chart['name'] ?? null, 255),
                'description' => filled($chart['department'] ?? null) ? 'الجهة: '.$this->text($chart['department'], 250) : null,
                'notes' => 'استيراد من محرر org-builder',
            ],
            'suggested_locations' => $this->locations($chart['footer'] ?? null),
            'design_config' => [
                'primary_color' => $this->color($colors['accent'] ?? null, '#f36b21'),
                'secondary_color' => $this->color($colors['accent2'] ?? null, '#176985'),
                'font_family' => 'Tajawal', 'column_layout' => 'equal', 'card_spacing' => 10,
            ],
            'nodes' => $nodes,
        ], 'warnings' => $warnings];
    }

    private function node(string $key, ?string $parentKey, array $source, int $order, ?string $zone, ?int $displayOrder, bool $leadership = false): array
    {
        $count = $source['count'] ?? null;
        $count = $count === '' || $count === null ? null : filter_var($count, FILTER_VALIDATE_INT);

        return [
            'key' => $key, 'parent_key' => $parentKey, 'type' => 'position',
            'title' => $this->text($source['title'] ?? null, 255) ?? 'عنصر بلا عنوان',
            'required_count' => $count === false ? null : max(0, min(100000, $count)),
            'sort_order' => $order, 'display_column' => $zone, 'display_order' => $displayOrder,
            'visual_config' => $leadership && ($source['style'] ?? null) === 'solid' ? [
                'background_color' => '#f36b21', 'text_color' => '#ffffff', 'border_color' => '#f36b21',
                'font_size' => 14, 'font_weight' => 700, 'border_radius' => 8, 'width_percent' => 100,
            ] : null,
            'notes' => $this->text($source['note'] ?? null, 5000),
        ];
    }

    private function locations(mixed $footer): array
    {
        $footer = $this->text($footer, 1000);
        $footer = preg_replace('/^\s*أماكن\s+التنفيذ\s*:\s*/u', '', $footer ?? '') ?? '';

        return array_values(array_filter(array_map('trim', preg_split('/\s*[-–—،,]\s*/u', $footer) ?: [])));
    }

    private function color(mixed $color, string $fallback): string
    {
        return is_string($color) && preg_match('/^#[0-9a-f]{6}$/i', $color) ? $color : $fallback;
    }

    private function text(mixed $value, int $limit): ?string
    {
        if (! is_scalar($value) || trim((string) $value) === '') {
            return null;
        }

        return mb_substr(trim((string) $value), 0, $limit);
    }
}
