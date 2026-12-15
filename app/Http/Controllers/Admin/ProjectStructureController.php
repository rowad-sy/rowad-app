<?php

namespace App\Http\Controllers\Admin;

use App\Helpers\PermissionHelper;
use App\Http\Controllers\Controller;
use App\Models\Admin\Hr\JobPosition;
use App\Models\Admin\Project;
use App\Models\Admin\ProjectStructure;
use App\Models\Admin\ProjectStructureNode;
use App\Models\Admin\ProjectStructureVersion;
use App\Services\OrgBuilderStructureAdapter;
use App\Services\ProjectStructureJsonService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use JsonException;

class ProjectStructureController extends Controller
{
    public function __construct(
        private readonly ProjectStructureJsonService $json,
        private readonly OrgBuilderStructureAdapter $orgBuilder,
    ) {
        // Routes are already inside the authenticated admin area. Structure viewing is
        // intentionally available to every signed-in user; mutations are checked below.
    }

    public function index(Request $request)
    {
        $projects = Project::query()
            ->with(['path', 'structure.versions.centers', 'structure.versions.nodes'])
            ->when($request->filled('search'), fn ($query) => $query->where('projects.name', 'like', '%'.$request->string('search').'%'))
            ->get()
            ->when($request->structure === 'with', fn ($items) => $items->filter->structure)
            ->when($request->structure === 'without', fn ($items) => $items->reject->structure)
            ->when($request->structure === 'draft', fn ($items) => $items->filter(fn (Project $project) => $project->structure?->versions->contains('status', 'draft')))
            ->when($request->structure === 'published', fn ($items) => $items->filter(fn (Project $project) => $project->structure?->versions->contains('status', 'published')))
            ->sortBy(fn (Project $project) => [$project->path?->sort_order ?? PHP_INT_MAX, $project->sort_order ?? PHP_INT_MAX, $project->name])
            ->values();

        $allProjects = Project::query()->with('structure.versions')->get();
        $summary = [
            'total' => $allProjects->count(),
            'with' => $allProjects->filter->structure->count(),
            'published' => $allProjects->filter(fn (Project $project) => $project->structure?->versions->contains('status', 'published'))->count(),
            'draft' => $allProjects->filter(fn (Project $project) => $project->structure?->versions->contains('status', 'draft'))->count(),
            'without' => $allProjects->reject->structure->count(),
        ];

        return view('admin.projects.structures.index', compact('projects', 'summary'));
    }

    public function show(Project $project, Request $request)
    {
        $project->load(['centers', 'structure.versions.centers']);
        $structure = $project->structure;
        $version = null;
        $canManage = $this->canManageStructure($project);

        if ($structure) {
            if ($request->filled('version')) {
                $version = $structure->versions()->findOrFail($request->integer('version'));
                abort_unless($version->status === 'published' || $canManage, 403);
            } else {
                $version = $canManage
                    ? ($structure->versions()->where('status', 'draft')->first() ?? $structure->publishedVersion() ?? $structure->latestVersion())
                    : $structure->publishedVersion();
            }
            $version?->load(['centers', 'nodes.children', 'rootNodes']);
        }

        return view('admin.projects.structures.viewer', [
            'project' => $project,
            'structure' => $structure,
            'version' => $version,
            'nodeTypes' => ProjectStructureNode::TYPES,
            'jobPositions' => JobPosition::orderBy('title_ar')->get(),
            'canManageStructure' => $canManage,
        ]);
    }

    public function edit(Project $project, Request $request)
    {
        abort_unless($this->canManageStructure($project), 403);
        $project->load(['centers', 'structure.versions.centers']);
        $structure = $project->structure;
        $version = null;

        if ($structure) {
            $version = $request->filled('version')
                ? $structure->versions()->findOrFail($request->integer('version'))
                : ($structure->versions()->where('status', 'draft')->first() ?? $structure->publishedVersion() ?? $structure->latestVersion());
            $version?->load(['centers', 'nodes.children', 'rootNodes']);
        }

        return view('admin.projects.structures.show', [
            'project' => $project,
            'structure' => $structure,
            'version' => $version,
            'nodeTypes' => ProjectStructureNode::TYPES,
            'jobPositions' => JobPosition::orderBy('title_ar')->get(),
            'canCreateStructure' => $this->canStructure($project, 'create'),
            'canEditStructure' => $this->canStructure($project, 'edit'),
            'canDeleteStructure' => $this->canStructure($project, 'delete'),
        ]);
    }

    public function import(Project $project, Request $request)
    {
        $this->authorizeStructure($project, 'create');
        $validated = $request->validate([
            'structure_file' => ['required', 'file', 'mimes:json,txt', 'max:2048'],
            'centers' => ['nullable', 'array'],
            'centers.*' => [Rule::exists('center_project', 'center_id')->where('project_id', $project->id)],
        ]);

        try {
            $payload = json_decode($request->file('structure_file')->get(), true, 512, JSON_THROW_ON_ERROR);
        } catch (JsonException) {
            throw ValidationException::withMessages(['structure_file' => 'ملف JSON غير صالح أو غير مكتمل.']);
        }
        if (! is_array($payload)) {
            throw ValidationException::withMessages(['structure_file' => 'يجب أن يحتوي الملف على كائن JSON.']);
        }
        $warnings = [];
        if ($this->orgBuilder->supports($payload)) {
            $converted = $this->orgBuilder->convert($payload);
            $payload = $converted['payload'];
            $warnings = $converted['warnings'];
        }
        $version = $this->json->import($project, $payload, $validated['centers'] ?? [], auth()->id());

        $redirect = redirect()->route('admin.projects.structure.edit', [$project, 'version' => $version->id])
            ->with('success', 'تم استيراد الهيكلية كمسودة جديدة. راجعها ثم انشرها.');

        return $warnings ? $redirect->with('warning', implode(' ', $warnings)) : $redirect;
    }

    public function createBlank(Project $project, Request $request)
    {
        $this->authorizeStructure($project, 'create');
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'centers' => ['nullable', 'array'],
            'centers.*' => [Rule::exists('center_project', 'center_id')->where('project_id', $project->id)],
        ]);

        $payload = [
            'schema_version' => ProjectStructureJsonService::SCHEMA_VERSION,
            'structure' => ['name' => $validated['name']],
            'nodes' => [],
        ];
        $version = $this->json->import($project, $payload, $validated['centers'] ?? [], auth()->id());

        return redirect()->route('admin.projects.structure.edit', [$project, 'version' => $version->id])
            ->with('success', 'تم إنشاء مسودة فارغة. يمكنك إضافة عناصرها الآن.');
    }

    public function saveNode(Project $project, ProjectStructureVersion $version, Request $request)
    {
        $this->authorizeStructure($project, 'edit');
        $this->assertVersionProject($project, $version);
        abort_unless($version->status === 'draft', 422, 'لا يمكن تعديل إصدار منشور.');
        $this->assertDraftIsCurrent($version, $request->input('version_updated_at'));

        $validated = $request->validate([
            'node_id' => ['nullable', Rule::exists('project_structure_nodes', 'id')->where('version_id', $version->id)],
            'parent_id' => ['nullable', Rule::exists('project_structure_nodes', 'id')->where('version_id', $version->id)],
            'type' => ['required', Rule::in(array_keys(ProjectStructureNode::TYPES))],
            'title' => ['required', 'string', 'max:255'],
            'required_count' => ['nullable', 'integer', 'min:0', 'max:100000'],
            'sort_order' => ['required', 'integer', 'min:1', 'max:100000'],
            'notes' => ['nullable', 'string', 'max:5000'],
            'external_entity' => ['nullable', 'string', 'max:255'],
        ]);

        $node = isset($validated['node_id']) ? $version->nodes()->findOrFail($validated['node_id']) : new ProjectStructureNode;
        if ($node->exists && (int) ($validated['parent_id'] ?? 0) === $node->id) {
            return back()->withErrors(['parent_id' => 'لا يمكن أن يكون العنصر تابعاً لنفسه.']);
        }
        if ($node->exists && $this->wouldCreateCycle($node, isset($validated['parent_id']) ? (int) $validated['parent_id'] : null)) {
            return back()->withErrors(['parent_id' => 'لا يمكن نقل العنصر تحت أحد العناصر التابعة له.']);
        }

        $positionId = $validated['type'] === 'position'
            ? JobPosition::firstOrCreate(['title_ar' => $validated['title']])->id
            : null;
        $node->fill([
            'uuid' => $node->uuid ?: (string) Str::uuid(),
            'version_id' => $version->id,
            'parent_id' => $validated['parent_id'] ?? null,
            'job_position_id' => $positionId,
            'node_key' => $node->node_key ?: $this->uniqueNodeKey($version, $validated['title']),
            'type' => $validated['type'],
            'title' => $validated['title'],
            'required_count' => $validated['required_count'] ?? null,
            'sort_order' => $validated['sort_order'],
            'notes' => $validated['notes'] ?? null,
            'external_entity' => $validated['external_entity'] ?? null,
        ])->save();

        $version->touch();

        if ($request->expectsJson()) {
            return response()->json([
                'message' => $validated['node_id'] ?? null ? 'تم تحديث العنصر.' : 'تمت إضافة العنصر.',
                'node' => $node->fresh()->only(['id', 'parent_id', 'type', 'title', 'required_count', 'sort_order', 'notes', 'external_entity']),
                'version_updated_at' => $version->fresh()->updated_at->toJSON(),
            ]);
        }

        return back()->with('success', $validated['node_id'] ?? null ? 'تم تحديث العنصر.' : 'تمت إضافة العنصر.');
    }

    public function destroyNode(Project $project, ProjectStructureVersion $version, ProjectStructureNode $node)
    {
        $this->authorizeStructure($project, 'delete');
        $this->assertVersionProject($project, $version);
        abort_unless($node->version_id === $version->id && $version->status === 'draft', 404);
        $node->delete();
        $version->touch();

        return back()->with('success', 'تم حذف العنصر والعناصر التابعة له.');
    }

    public function destroyVersion(Project $project, ProjectStructureVersion $version)
    {
        $this->authorizeStructure($project, 'delete');
        $this->assertVersionProject($project, $version);
        abort_if($version->status === 'published', 422, 'لا يمكن حذف الإصدار المنشور منفرداً. أنشئ إصداراً بديلاً وانشره أولاً، أو احذف الهيكلية كاملة.');

        $structure = $version->structure;
        DB::transaction(function () use ($structure, $version) {
            $version->delete();
            if (! $structure->versions()->exists()) {
                $structure->delete();
            }
        });

        return redirect()->route('admin.projects.structure.edit', $project)
            ->with('success', 'تم حذف الإصدار المحدد وجميع عناصره.');
    }

    public function destroy(Project $project, Request $request)
    {
        $this->authorizeStructure($project, 'delete');
        $structure = $project->structure()->firstOrFail();
        $request->validate([
            'structure_name' => ['required', 'string', Rule::in([$structure->name])],
        ], [
            'structure_name.required' => 'اكتب اسم الهيكلية لتأكيد الحذف.',
            'structure_name.in' => 'اسم الهيكلية المكتوب غير مطابق.',
        ]);

        $structure->delete();

        return redirect()->route('admin.projects.structures.index')
            ->with('success', 'تم حذف الهيكلية وجميع إصداراتها وعناصرها نهائياً.');
    }

    public function updateLayout(Project $project, ProjectStructureVersion $version, Request $request)
    {
        $this->authorizeStructure($project, 'edit');
        $this->assertVersionProject($project, $version);
        abort_unless($version->status === 'draft', 422, 'لا يمكن تعديل تخطيط إصدار منشور.');
        $this->assertDraftIsCurrent($version, $request->input('version_updated_at'));

        $validated = $request->validate([
            'zones' => ['required', 'array'],
            'zones.leadership' => ['present', 'array', 'max:20'],
            'zones.right' => ['present', 'array'],
            'zones.center' => ['present', 'array'],
            'zones.left' => ['present', 'array'],
            'zones.unassigned' => ['present', 'array'],
            'zones.*.*' => [
                'integer',
                Rule::exists('project_structure_nodes', 'id')->where('version_id', $version->id),
            ],
            'design_config' => ['nullable', 'array'],
            'design_config.primary_color' => ['required_with:design_config', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            'design_config.secondary_color' => ['required_with:design_config', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            'design_config.font_family' => ['required_with:design_config', Rule::in(['Tajawal', 'Sakkal Majalla', 'Arial'])],
            'design_config.column_layout' => ['required_with:design_config', Rule::in(['equal', 'center-wide', 'sides-wide'])],
            'design_config.card_spacing' => ['required_with:design_config', 'integer', 'min:4', 'max:30'],
            'node_styles' => ['nullable', 'array'],
            'node_styles.*' => ['array'],
            'node_styles.*.background_color' => ['required', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            'node_styles.*.text_color' => ['required', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            'node_styles.*.border_color' => ['required', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            'node_styles.*.font_size' => ['required', 'integer', 'min:8', 'max:24'],
            'node_styles.*.font_weight' => ['required', Rule::in([400, 500, 700])],
            'node_styles.*.border_radius' => ['required', 'integer', 'min:0', 'max:24'],
            'node_styles.*.width_percent' => ['required', 'integer', 'min:50', 'max:100'],
        ]);

        $zones = collect($validated['zones']);
        $ids = $zones->flatten()->map(fn ($id) => (int) $id);
        if ($ids->duplicates()->isNotEmpty() || $ids->sort()->values()->all() !== $version->nodes()->pluck('id')->sort()->values()->all()) {
            throw ValidationException::withMessages(['zones' => 'يجب توزيع كل عناصر الإصدار مرة واحدة دون تكرار.']);
        }

        $nodeStyles = collect($validated['node_styles'] ?? []);
        $invalidStyleIds = $nodeStyles->keys()->map(fn ($id) => (int) $id)->diff($version->nodes()->pluck('id'));
        if ($invalidStyleIds->isNotEmpty()) {
            throw ValidationException::withMessages(['node_styles' => 'تتضمن إعدادات التصميم عناصر لا تنتمي إلى هذا الإصدار.']);
        }

        DB::transaction(function () use ($version, $zones, $validated, $nodeStyles) {
            foreach (['right', 'center', 'left'] as $column) {
                foreach ($zones[$column] as $index => $id) {
                    $version->nodes()->whereKey($id)->update([
                        'display_column' => $column,
                        'display_order' => $index + 1,
                    ]);
                }
            }

            foreach ($zones['unassigned'] as $id) {
                $version->nodes()->whereKey($id)->update(['display_column' => null, 'display_order' => null]);
            }

            foreach ($nodeStyles as $id => $style) {
                $version->nodes()->whereKey((int) $id)->update(['visual_config' => $style]);
            }
            if (isset($validated['design_config'])) {
                $version->design_config = $validated['design_config'];
            }

            $previousId = null;
            foreach ($zones['leadership'] as $index => $id) {
                $version->nodes()->whereKey($id)->update([
                    'parent_id' => $previousId,
                    'sort_order' => $index + 1,
                    'display_column' => null,
                    'display_order' => null,
                ]);
                $previousId = (int) $id;
            }
            $version->touch();
        });

        return response()->json([
            'message' => 'تم حفظ توزيع الهيكلية.',
            'version_updated_at' => $version->fresh()->updated_at->toJSON(),
        ]);
    }

    public function updateCenters(Project $project, ProjectStructureVersion $version, Request $request)
    {
        $this->authorizeStructure($project, 'edit');
        $this->assertVersionProject($project, $version);
        abort_unless($version->status === 'draft', 422);
        $validated = $request->validate([
            'centers' => ['nullable', 'array'],
            'centers.*' => [Rule::exists('center_project', 'center_id')->where('project_id', $project->id)],
        ]);
        $version->centers()->sync($validated['centers'] ?? []);
        $version->touch();

        return back()->with('success', 'تم تحديث مراكز هذا الإصدار.');
    }

    public function publish(Project $project, ProjectStructureVersion $version, Request $request)
    {
        $this->authorizeStructure($project, 'edit');
        $this->assertVersionProject($project, $version);
        abort_unless($version->status === 'draft', 422);
        $validated = $request->validate(['effective_from' => ['nullable', 'date']]);

        DB::transaction(function () use ($version, $validated) {
            $version->structure->versions()->where('status', 'published')->update(['status' => 'archived']);
            $version->update([
                'status' => 'published',
                'effective_from' => $validated['effective_from'] ?? now()->toDateString(),
                'published_by' => auth()->id(),
                'published_at' => now(),
            ]);
        });

        return back()->with('success', 'تم نشر الهيكلية بنجاح.');
    }

    public function cloneVersion(Project $project, ProjectStructureVersion $version)
    {
        $this->authorizeStructure($project, 'create');
        $this->assertVersionProject($project, $version);

        $payload = $this->json->export($version);
        $payload['structure']['notes'] = "نسخة قابلة للتعديل من الإصدار {$version->version_number}";
        $draft = $this->json->import(
            $project,
            $payload,
            $version->centers()->pluck('centers.id')->all(),
            auth()->id()
        );

        return redirect()->route('admin.projects.structure.edit', [$project, 'version' => $draft->id])
            ->with('success', 'تم إنشاء مسودة جديدة من الإصدار المحدد.');
    }

    public function export(Project $project, ProjectStructureVersion $version)
    {
        $this->assertVersionProject($project, $version);
        $this->authorizeVersionView($project, $version);
        $name = Str::slug($project->name) ?: 'project-structure';

        return response()->streamDownload(function () use ($version) {
            echo json_encode($this->json->export($version), JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
        }, "$name-structure-v{$version->version_number}.json", ['Content-Type' => 'application/json; charset=UTF-8']);
    }

    public function print(Project $project, ProjectStructureVersion $version, Request $request)
    {
        $this->assertVersionProject($project, $version);
        $this->authorizeVersionView($project, $version);
        $version->load(['centers', 'nodes.children', 'rootNodes']);

        $printPages = [['nodes' => $version->rootNodes, 'ancestors' => collect()]];
        if ($request->input('layout') === 'branches' && $version->rootNodes->isNotEmpty()) {
            if ($version->rootNodes->count() > 1) {
                $printPages = $version->rootNodes->map(fn ($node) => [
                    'nodes' => collect([$node]),
                    'ancestors' => collect(),
                ])->all();
            } else {
                $cursor = $version->rootNodes->first();
                $ancestors = collect();
                while ($cursor->children->count() === 1) {
                    $ancestors->push($cursor);
                    $cursor = $cursor->children->first();
                }
                if ($cursor->children->count() > 1) {
                    $ancestors->push($cursor);
                    $printPages = $cursor->children->map(fn ($branch) => [
                        'nodes' => collect([$branch]),
                        'ancestors' => $ancestors,
                    ])->all();
                }
            }
        }

        return view('admin.projects.structures.print', [
            'project' => $project,
            'version' => $version,
            'nodeTypes' => ProjectStructureNode::TYPES,
            'printPages' => $printPages,
            'printLayout' => $request->input('layout', 'single'),
        ]);
    }

    private function assertVersionProject(Project $project, ProjectStructureVersion $version): void
    {
        abort_unless((int) $version->structure()->value('project_id') === $project->id, 404);
    }

    private function canStructure(Project $project, string $action): bool
    {
        return PermissionHelper::can(auth()->user(), ProjectStructure::class, $action, null, null, $project->id);
    }

    private function canManageStructure(Project $project): bool
    {
        return collect(['create', 'edit', 'delete'])->contains(fn (string $action) => $this->canStructure($project, $action));
    }

    private function authorizeStructure(Project $project, string $action): void
    {
        abort_unless($this->canStructure($project, $action), 403);
    }

    private function authorizeVersionView(Project $project, ProjectStructureVersion $version): void
    {
        abort_unless($version->status === 'published' || $this->canManageStructure($project), 403);
    }

    private function assertDraftIsCurrent(ProjectStructureVersion $version, ?string $clientUpdatedAt): void
    {
        if (! $clientUpdatedAt) {
            return;
        }

        abort_unless(
            hash_equals($version->fresh()->updated_at->toJSON(), $clientUpdatedAt),
            409,
            'تم تعديل المسودة في جلسة أخرى. حدّث الصفحة قبل متابعة التعديل حتى لا تفقد التغييرات.'
        );
    }

    private function uniqueNodeKey(ProjectStructureVersion $version, string $title): string
    {
        $base = Str::slug($title) ?: 'node';
        $key = $base;
        $suffix = 2;
        while ($version->nodes()->where('node_key', $key)->exists()) {
            $key = "$base-$suffix";
            $suffix++;
        }

        return $key;
    }

    private function wouldCreateCycle(ProjectStructureNode $node, ?int $parentId): bool
    {
        while ($parentId) {
            if ($parentId === $node->id) {
                return true;
            }
            $parentId = ProjectStructureNode::whereKey($parentId)->value('parent_id');
        }

        return false;
    }
}
