<?php

namespace App\Services;

use App\Models\Admin\Hr\JobPosition;
use App\Models\Admin\Project;
use App\Models\Admin\ProjectStructure;
use App\Models\Admin\ProjectStructureNode;
use App\Models\Admin\ProjectStructureVersion;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class ProjectStructureJsonService
{
    public const SCHEMA_VERSION = '1.0';

    public function import(Project $project, array $payload, array $centerIds, ?int $userId): ProjectStructureVersion
    {
        $payload = $this->validateAndNormalize($payload);

        return DB::transaction(function () use ($project, $payload, $centerIds, $userId) {
            $structure = ProjectStructure::firstOrCreate(
                ['project_id' => $project->id],
                [
                    'uuid' => (string) Str::uuid(),
                    'name' => $payload['structure']['name'],
                    'description' => $payload['structure']['description'] ?? null,
                    'created_by' => $userId,
                ]
            );

            $version = $structure->versions()->create([
                'uuid' => (string) Str::uuid(),
                'version_number' => ((int) $structure->versions()->max('version_number')) + 1,
                'status' => 'draft',
                'change_notes' => $payload['structure']['notes'] ?? 'استيراد من JSON',
                'suggested_locations' => $payload['suggested_locations'],
                'design_config' => $payload['design_config'],
                'created_by' => $userId,
            ]);
            $version->centers()->sync($centerIds);

            $created = [];
            foreach ($payload['nodes'] as $node) {
                $positionId = null;
                if ($node['type'] === 'position') {
                    $positionId = JobPosition::firstOrCreate(['title_ar' => $node['title']])->id;
                }

                $created[$node['key']] = $version->nodes()->create([
                    'uuid' => (string) Str::uuid(),
                    'parent_id' => $node['parent_key'] ? $created[$node['parent_key']]->id : null,
                    'job_position_id' => $positionId,
                    'node_key' => $node['key'],
                    'type' => $node['type'],
                    'title' => $node['title'],
                    'required_count' => $node['required_count'],
                    'sort_order' => $node['sort_order'],
                    'display_column' => $node['display_column'],
                    'display_order' => $node['display_order'],
                    'visual_config' => $node['visual_config'],
                    'notes' => $node['notes'],
                    'external_entity' => $node['external_entity'],
                ]);
            }

            return $version->load(['centers', 'nodes']);
        });
    }

    public function export(ProjectStructureVersion $version): array
    {
        $version->loadMissing(['structure.project', 'centers', 'nodes.parent']);
        $orderedNodes = collect();
        $childrenByParent = $version->nodes
            ->sortBy([['sort_order', 'asc'], ['id', 'asc']])
            ->groupBy(fn (ProjectStructureNode $node) => $node->parent_id ?? 0);
        $walk = function (?int $parentId) use (&$walk, $childrenByParent, $orderedNodes): void {
            foreach ($childrenByParent->get($parentId ?? 0, collect()) as $node) {
                $orderedNodes->push($node);
                $walk($node->id);
            }
        };
        $walk(null);

        return [
            'schema_version' => self::SCHEMA_VERSION,
            'structure' => [
                'key' => $version->structure->uuid,
                'name' => $version->structure->name,
                'source_project_name' => $version->structure->project->name,
                'description' => $version->structure->description,
                'notes' => $version->change_notes,
            ],
            'suggested_locations' => $version->suggested_locations ?: $version->centers->pluck('name')->values()->all(),
            'design_config' => $version->design_config,
            'nodes' => $orderedNodes->map(fn (ProjectStructureNode $node) => [
                'key' => $node->node_key,
                'parent_key' => $node->parent?->node_key,
                'type' => $node->type,
                'title' => $node->title,
                'required_count' => $node->required_count,
                'sort_order' => $node->sort_order,
                'display_column' => $node->display_column,
                'display_order' => $node->display_order,
                'visual_config' => $node->visual_config,
                'notes' => $node->notes,
                'external_entity' => $node->external_entity,
            ])->values()->all(),
        ];
    }

    public function validateAndNormalize(array $payload): array
    {
        $validator = Validator::make($payload, [
            'schema_version' => ['required', 'in:'.self::SCHEMA_VERSION],
            'structure' => ['required', 'array'],
            'structure.key' => ['nullable', 'string', 'max:100'],
            'structure.name' => ['required', 'string', 'max:255'],
            'structure.source_project_name' => ['nullable', 'string', 'max:255'],
            'structure.description' => ['nullable', 'string', 'max:5000'],
            'structure.notes' => ['nullable', 'string', 'max:5000'],
            'suggested_locations' => ['nullable', 'array', 'max:100'],
            'suggested_locations.*' => ['string', 'max:255'],
            'design_config' => ['nullable', 'array'],
            'design_config.primary_color' => ['nullable', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            'design_config.secondary_color' => ['nullable', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            'design_config.font_family' => ['nullable', 'in:Tajawal,Sakkal Majalla,Arial'],
            'design_config.column_layout' => ['nullable', 'in:equal,center-wide,sides-wide'],
            'design_config.card_spacing' => ['nullable', 'integer', 'min:4', 'max:30'],
            'nodes' => ['present', 'array', 'max:500'],
            'nodes.*.key' => ['required', 'string', 'max:100', 'distinct'],
            'nodes.*.parent_key' => ['nullable', 'string', 'max:100'],
            'nodes.*.type' => ['required', 'in:'.implode(',', array_keys(ProjectStructureNode::TYPES))],
            'nodes.*.title' => ['required', 'string', 'max:255'],
            'nodes.*.required_count' => ['nullable', 'integer', 'min:0', 'max:100000'],
            'nodes.*.sort_order' => ['nullable', 'integer', 'min:1', 'max:100000'],
            'nodes.*.display_column' => ['nullable', 'in:left,center,right'],
            'nodes.*.display_order' => ['nullable', 'integer', 'min:1', 'max:100000'],
            'nodes.*.visual_config' => ['nullable', 'array'],
            'nodes.*.visual_config.background_color' => ['nullable', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            'nodes.*.visual_config.text_color' => ['nullable', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            'nodes.*.visual_config.border_color' => ['nullable', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            'nodes.*.visual_config.font_size' => ['nullable', 'integer', 'min:8', 'max:24'],
            'nodes.*.visual_config.font_weight' => ['nullable', 'in:400,500,700'],
            'nodes.*.visual_config.border_radius' => ['nullable', 'integer', 'min:0', 'max:24'],
            'nodes.*.visual_config.width_percent' => ['nullable', 'integer', 'min:50', 'max:100'],
            'nodes.*.notes' => ['nullable', 'string', 'max:5000'],
            'nodes.*.external_entity' => ['nullable', 'string', 'max:255'],
        ]);
        $validator->validate();

        $keys = collect($payload['nodes'])->pluck('key')->all();
        $seen = [];
        foreach ($payload['nodes'] as $index => &$node) {
            $node += [
                'parent_key' => null,
                'required_count' => null,
                'sort_order' => $index + 1,
                'display_column' => null,
                'display_order' => null,
                'visual_config' => null,
                'notes' => null,
                'external_entity' => null,
            ];
            if ($node['parent_key'] !== null && ! in_array($node['parent_key'], $keys, true)) {
                throw ValidationException::withMessages([
                    "nodes.$index.parent_key" => "العنصر الأب {$node['parent_key']} غير موجود في الملف.",
                ]);
            }
            if ($node['parent_key'] !== null && ! isset($seen[$node['parent_key']])) {
                throw ValidationException::withMessages([
                    "nodes.$index.parent_key" => 'يجب أن يسبق العنصر الأب أبناءه في ملف JSON.',
                ]);
            }
            $seen[$node['key']] = true;
        }
        unset($node);

        $payload['structure'] += ['description' => null, 'notes' => null, 'source_project_name' => null];
        $payload['suggested_locations'] ??= [];
        $payload['design_config'] ??= null;

        return $payload;
    }
}
