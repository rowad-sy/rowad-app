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
use Illuminate\Support\Facades\Validator;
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

        if ($version?->editor_type === 'canvas' && $version->status === 'draft' && $this->canStructure($project, 'edit')) {
            return redirect()->route('admin.projects.structure.canvas.edit', [$project, $version]);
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
        if (($payload['schema_version'] ?? null) === 'canvas-1.0' && ($payload['editor_type'] ?? null) === 'canvas') {
            $scene = $this->validateImportedCanvas($payload['canvas_data'] ?? null);
            $structure = ProjectStructure::firstOrCreate(
                ['project_id' => $project->id],
                [
                    'uuid' => (string) Str::uuid(),
                    'name' => data_get($payload, 'structure.name', 'هيكلية '.$project->name),
                    'created_by' => auth()->id(),
                ]
            );
            $version = $structure->versions()->create([
                'uuid' => (string) Str::uuid(),
                'version_number' => ((int) $structure->versions()->max('version_number')) + 1,
                'status' => 'draft',
                'editor_type' => 'canvas',
                'change_notes' => data_get($payload, 'structure.notes', 'استيراد هيكلية Canvas'),
                'suggested_locations' => $payload['suggested_locations'] ?? [],
                'canvas_data' => $scene,
                'created_by' => auth()->id(),
            ]);
            $version->centers()->sync($validated['centers'] ?? []);

            return redirect()->route('admin.projects.structure.canvas.edit', [$project, $version])
                ->with('success', 'تم استيراد الهيكلية الحرة كمسودة جديدة.');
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

    public function createCanvas(Project $project, Request $request)
    {
        $this->authorizeStructure($project, 'create');
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'centers' => ['nullable', 'array'],
            'centers.*' => [Rule::exists('center_project', 'center_id')->where('project_id', $project->id)],
        ]);

        $structure = ProjectStructure::firstOrCreate(
            ['project_id' => $project->id],
            ['uuid' => (string) Str::uuid(), 'name' => $validated['name'], 'created_by' => auth()->id()]
        );
        $version = $structure->versions()->create([
            'uuid' => (string) Str::uuid(),
            'version_number' => ((int) $structure->versions()->max('version_number')) + 1,
            'status' => 'draft',
            'editor_type' => 'canvas',
            'change_notes' => 'مسودة بالمحرر الحر',
            'canvas_data' => $this->defaultCanvasData($project),
            'created_by' => auth()->id(),
        ]);
        $version->centers()->sync($validated['centers'] ?? []);

        return redirect()->route('admin.projects.structure.canvas.edit', [$project, $version])
            ->with('success', 'تم إنشاء مسودة بالمحرر الحر.');
    }

    public function canvasEditor(Project $project, ProjectStructureVersion $version)
    {
        $this->authorizeStructure($project, 'edit');
        $this->assertVersionProject($project, $version);
        abort_unless($version->editor_type === 'canvas' && $version->status === 'draft', 404);
        $version->load('centers');

        return view('admin.projects.structures.canvas', compact('project', 'version'));
    }

    public function updateCanvas(Project $project, ProjectStructureVersion $version, Request $request)
    {
        $this->authorizeStructure($project, 'edit');
        $this->assertVersionProject($project, $version);
        abort_unless($version->editor_type === 'canvas' && $version->status === 'draft', 422);
        $this->assertDraftIsCurrent($version, $request->input('version_updated_at'));

        $validated = $request->validate([
            'version_updated_at' => ['nullable', 'string'],
            'scene' => ['required', 'array'],
            'scene.version' => ['required', 'integer', 'in:1'],
            'scene.page' => ['required', 'array'],
            'scene.page.width' => ['required', 'integer', 'min:500', 'max:3000'],
            'scene.page.height' => ['required', 'integer', 'min:700', 'max:5000'],
            'scene.page.background' => ['required', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            'scene.guides' => ['nullable', 'array'],
            'scene.guides.column_layout' => ['required_with:scene.guides', Rule::in(['equal', 'center-wide', 'sides-wide'])],
            'scene.elements' => ['present', 'array', 'max:300'],
            'scene.elements.*.id' => ['required', 'string', 'max:80', 'distinct'],
            'scene.elements.*.type' => ['required', Rule::in(['box', 'text'])],
            'scene.elements.*.x' => ['required', 'numeric', 'min:0', 'max:3000'],
            'scene.elements.*.y' => ['required', 'numeric', 'min:0', 'max:5000'],
            'scene.elements.*.width' => ['required', 'numeric', 'min:30', 'max:2000'],
            'scene.elements.*.height' => ['required', 'numeric', 'min:20', 'max:1000'],
            'scene.elements.*.text' => ['nullable', 'string', 'max:1000'],
            'scene.elements.*.region' => ['nullable', Rule::in(['leadership', 'right', 'center', 'left', 'free'])],
            'scene.elements.*.style' => ['required', 'array'],
            'scene.elements.*.style.background' => ['required', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            'scene.elements.*.style.color' => ['required', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            'scene.elements.*.style.borderColor' => ['required', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            'scene.elements.*.style.borderWidth' => ['required', 'integer', 'min:0', 'max:10'],
            'scene.elements.*.style.borderRadius' => ['required', 'integer', 'min:0', 'max:60'],
            'scene.elements.*.style.fontSize' => ['required', 'integer', 'min:8', 'max:72'],
            'scene.elements.*.style.fontWeight' => ['required', Rule::in([400, 500, 700])],
            'scene.connectors' => ['present', 'array', 'max:500'],
            'scene.connectors.*.id' => ['required', 'string', 'max:80', 'distinct'],
            'scene.connectors.*.from' => ['required', 'string', 'max:80'],
            'scene.connectors.*.to' => ['required', 'string', 'max:80'],
            'scene.connectors.*.color' => ['required', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            'scene.connectors.*.width' => ['required', 'integer', 'min:1', 'max:8'],
            'scene.connectors.*.route' => ['nullable', 'array'],
            'scene.connectors.*.route.x' => ['required_with:scene.connectors.*.route', 'numeric', 'min:0', 'max:3000'],
            'scene.connectors.*.route.y' => ['required_with:scene.connectors.*.route', 'numeric', 'min:0', 'max:5000'],
        ]);

        $elementIds = collect($validated['scene']['elements'])->pluck('id');
        foreach ($validated['scene']['connectors'] as $index => $connector) {
            if ($connector['from'] === $connector['to'] || ! $elementIds->contains($connector['from']) || ! $elementIds->contains($connector['to'])) {
                throw ValidationException::withMessages(["scene.connectors.$index" => 'يجب أن يرتبط الخط بعنصرين موجودين في الصفحة.']);
            }
        }

        $version->update(['canvas_data' => $validated['scene']]);

        return response()->json(['message' => 'تم حفظ التصميم.', 'version_updated_at' => $version->fresh()->updated_at->toJSON()]);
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

        return redirect()->route('admin.projects.structure.show', [
            'project' => $project,
            'version' => $version,
        ])->with('success', 'تم نشر الهيكلية بنجاح.');
    }

    public function cloneVersion(Project $project, ProjectStructureVersion $version)
    {
        $this->authorizeStructure($project, 'create');
        $this->assertVersionProject($project, $version);

        if ($version->editor_type === 'canvas') {
            $draft = $version->structure->versions()->create([
                'uuid' => (string) Str::uuid(),
                'version_number' => ((int) $version->structure->versions()->max('version_number')) + 1,
                'status' => 'draft', 'editor_type' => 'canvas',
                'change_notes' => "نسخة قابلة للتعديل من الإصدار {$version->version_number}",
                'suggested_locations' => $version->suggested_locations,
                'canvas_data' => $version->canvas_data,
                'created_by' => auth()->id(),
            ]);
            $draft->centers()->sync($version->centers()->pluck('centers.id')->all());

            return redirect()->route('admin.projects.structure.canvas.edit', [$project, $draft])
                ->with('success', 'تم إنشاء مسودة حرة جديدة من الإصدار المحدد.');
        }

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
            $payload = $version->editor_type === 'canvas'
                ? [
                    'schema_version' => 'canvas-1.0',
                    'editor_type' => 'canvas',
                    'structure' => [
                        'name' => $version->structure->name,
                        'source_project_name' => $version->structure->project->name,
                        'notes' => $version->change_notes,
                    ],
                    'suggested_locations' => $version->suggested_locations ?? [],
                    'canvas_data' => $version->canvas_data,
                ]
                : $this->json->export($version);
            echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
        }, "$name-structure-v{$version->version_number}.json", ['Content-Type' => 'application/json; charset=UTF-8']);
    }

    public function print(Project $project, ProjectStructureVersion $version, Request $request)
    {
        $this->assertVersionProject($project, $version);
        $this->authorizeVersionView($project, $version);
        $version->load(['centers', 'nodes.children', 'rootNodes']);

        $printPages = [['nodes' => $version->rootNodes, 'ancestors' => collect()]];
        if ($version->editor_type === 'canvas') {
            $canvasPageHeight = 1123;
            $pageCount = max(1, (int) ceil(($version->canvas_data['page']['height'] ?? $canvasPageHeight) / $canvasPageHeight));
            $printPages = collect(range(0, $pageCount - 1))->map(fn (int $index) => [
                'nodes' => collect(),
                'ancestors' => collect(),
                'canvas_offset' => $index * $canvasPageHeight,
            ])->all();
        } elseif ($request->input('layout') === 'branches' && $version->rootNodes->isNotEmpty()) {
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

    private function defaultCanvasData(Project $project): array
    {
        $leadStyle = ['background' => '#f36b21', 'color' => '#ffffff', 'borderColor' => '#d95a17', 'borderWidth' => 1, 'borderRadius' => 12, 'fontSize' => 18, 'fontWeight' => 700];
        $cardStyle = ['background' => '#ffffff', 'color' => '#181818', 'borderColor' => '#ffad55', 'borderWidth' => 1, 'borderRadius' => 8, 'fontSize' => 13, 'fontWeight' => 500];
        $columnStyle = ['background' => '#176985', 'color' => '#ffffff', 'borderColor' => '#176985', 'borderWidth' => 1, 'borderRadius' => 6, 'fontSize' => 14, 'fontWeight' => 700];
        $box = fn (string $id, string $text, int $x, int $y, int $width, int $height, string $region, array $style): array => compact('id', 'text', 'x', 'y', 'width', 'height', 'region', 'style') + ['type' => 'box'];
        $connector = fn (string $from, string $to, ?array $route = null): array => array_filter([
            'id' => "line-$from-$to", 'from' => $from, 'to' => $to, 'color' => '#f36b21', 'width' => 2, 'route' => $route,
        ], fn ($value) => $value !== null);

        $elements = [
            $box('project-title', 'مشروع '.$project->name, 47, 45, 700, 44, 'leadership', ['background' => '#176985', 'color' => '#ffffff', 'borderColor' => '#176985', 'borderWidth' => 1, 'borderRadius' => 0, 'fontSize' => 16, 'fontWeight' => 700]),
            $box('projects-manager', 'مدير المشاريع', 127, 115, 540, 58, 'leadership', $leadStyle),
            $box('project-manager', 'مدير المشروع', 177, 205, 440, 52, 'leadership', $leadStyle),
            $box('project-officer', 'مسؤول المشروع (1)', 247, 290, 300, 50, 'leadership', $cardStyle),
            $box('right-starter', 'عنصر العمود الأيمن', 40, 390, 220, 42, 'right', $columnStyle),
            $box('center-starter', 'عنصر العمود الأوسط', 287, 390, 220, 42, 'center', $columnStyle),
            $box('left-starter', 'عنصر العمود الأيسر', 534, 390, 220, 42, 'left', $columnStyle),
            $box('implementation-places', 'أماكن التنفيذ: تُحدد من مراكز المشروع', 80, 1030, 634, 38, 'free', ['background' => '#f36b21', 'color' => '#ffffff', 'borderColor' => '#f36b21', 'borderWidth' => 0, 'borderRadius' => 0, 'fontSize' => 12, 'fontWeight' => 500]),
        ];

        $connectors = [
            $connector('projects-manager', 'project-manager'),
            $connector('project-manager', 'project-officer'),
            $connector('project-officer', 'right-starter', ['x' => 150, 'y' => 365]),
            $connector('project-officer', 'center-starter', ['x' => 397, 'y' => 365]),
            $connector('project-officer', 'left-starter', ['x' => 644, 'y' => 365]),
        ];

        return [
            'version' => 1,
            'page' => ['width' => 794, 'height' => 1123, 'background' => '#ffffff'],
            'guides' => ['column_layout' => 'equal'],
            'elements' => $elements,
            'connectors' => $connectors,
        ];
    }

    private function validateImportedCanvas(mixed $scene): array
    {
        $validator = Validator::make(['scene' => $scene], [
            'scene' => ['required', 'array'],
            'scene.version' => ['required', 'integer', 'in:1'],
            'scene.page' => ['required', 'array'],
            'scene.page.width' => ['required', 'integer', 'min:500', 'max:3000'],
            'scene.page.height' => ['required', 'integer', 'min:700', 'max:5000'],
            'scene.page.background' => ['required', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            'scene.guides' => ['nullable', 'array'],
            'scene.guides.column_layout' => ['required_with:scene.guides', Rule::in(['equal', 'center-wide', 'sides-wide'])],
            'scene.elements' => ['present', 'array', 'max:300'],
            'scene.elements.*.id' => ['required', 'string', 'max:80', 'distinct'],
            'scene.elements.*.type' => ['required', Rule::in(['box', 'text'])],
            'scene.elements.*.x' => ['required', 'numeric', 'min:0', 'max:3000'],
            'scene.elements.*.y' => ['required', 'numeric', 'min:0', 'max:5000'],
            'scene.elements.*.width' => ['required', 'numeric', 'min:30', 'max:2000'],
            'scene.elements.*.height' => ['required', 'numeric', 'min:20', 'max:1000'],
            'scene.elements.*.text' => ['nullable', 'string', 'max:1000'],
            'scene.elements.*.region' => ['nullable', Rule::in(['leadership', 'right', 'center', 'left', 'free'])],
            'scene.elements.*.style' => ['required', 'array'],
            'scene.elements.*.style.background' => ['required', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            'scene.elements.*.style.color' => ['required', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            'scene.elements.*.style.borderColor' => ['required', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            'scene.elements.*.style.borderWidth' => ['required', 'integer', 'min:0', 'max:10'],
            'scene.elements.*.style.borderRadius' => ['required', 'integer', 'min:0', 'max:60'],
            'scene.elements.*.style.fontSize' => ['required', 'integer', 'min:8', 'max:72'],
            'scene.elements.*.style.fontWeight' => ['required', Rule::in([400, 500, 700])],
            'scene.connectors' => ['present', 'array', 'max:500'],
            'scene.connectors.*.id' => ['required', 'string', 'max:80', 'distinct'],
            'scene.connectors.*.from' => ['required', 'string', 'max:80'],
            'scene.connectors.*.to' => ['required', 'string', 'max:80'],
            'scene.connectors.*.color' => ['required', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            'scene.connectors.*.width' => ['required', 'integer', 'min:1', 'max:8'],
            'scene.connectors.*.route' => ['nullable', 'array'],
            'scene.connectors.*.route.x' => ['required_with:scene.connectors.*.route', 'numeric', 'min:0', 'max:3000'],
            'scene.connectors.*.route.y' => ['required_with:scene.connectors.*.route', 'numeric', 'min:0', 'max:5000'],
        ]);
        if ($validator->fails()) {
            throw ValidationException::withMessages(['structure_file' => 'ملف Canvas غير صالح أو يحتوي على عناصر غير مكتملة.']);
        }
        $validated = $validator->validated()['scene'];
        $elementIds = collect($validated['elements'])->pluck('id');
        foreach ($validated['connectors'] as $connector) {
            if ($connector['from'] === $connector['to'] || ! $elementIds->contains($connector['from']) || ! $elementIds->contains($connector['to'])) {
                throw ValidationException::withMessages(['structure_file' => 'يحتوي ملف Canvas على علاقة مرتبطة بعنصر غير موجود.']);
            }
        }

        return $validated;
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
