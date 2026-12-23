<?php

use App\Models\Admin\Center;
use App\Models\Admin\Hr\JobPosition;
use App\Models\Admin\Permission;
use App\Models\Admin\Project;
use App\Models\Admin\ProjectStructure;
use App\Models\Admin\ProjectStructureNode;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Str;

function structureAdmin(): User
{
    return User::factory()->create([
        'type' => 'super-admin',
        'must_change_password' => false,
    ]);
}

function structurePayload(): array
{
    return [
        'schema_version' => '1.0',
        'structure' => [
            'key' => 'test-structure',
            'name' => 'هيكلية اختبار',
            'source_project_name' => 'مشروع مصدر مختلف',
        ],
        'suggested_locations' => ['جرابلس'],
        'nodes' => [
            [
                'key' => 'manager',
                'parent_key' => null,
                'type' => 'position',
                'title' => 'مدير المشروع',
                'required_count' => 1,
                'sort_order' => 1,
            ],
            [
                'key' => 'team',
                'parent_key' => 'manager',
                'type' => 'group',
                'title' => 'الفريق',
                'required_count' => null,
                'sort_order' => 1,
                'display_column' => 'right',
                'display_order' => 1,
            ],
        ],
    ];
}

it('imports a portable json structure into the project page and creates a draft', function () {
    $user = structureAdmin();
    $project = Project::create(['name' => 'المشروع الهدف']);
    $center = Center::create(['name' => 'مركز جرابلس']);
    $project->centers()->attach($center);
    $file = UploadedFile::fake()->createWithContent('structure.json', json_encode(structurePayload(), JSON_UNESCAPED_UNICODE));

    $this->actingAs($user)->post(route('admin.projects.structure.import', $project), [
        'structure_file' => $file,
        'centers' => [$center->id],
    ])->assertRedirect()->assertSessionHasNoErrors();

    $structure = ProjectStructure::where('project_id', $project->id)->firstOrFail();
    $version = $structure->versions()->firstOrFail();
    expect($structure->name)->toBe('هيكلية اختبار')
        ->and($version->status)->toBe('draft')
        ->and($version->suggested_locations)->toBe(['جرابلس'])
        ->and($version->centers()->pluck('centers.id')->all())->toBe([$center->id])
        ->and($version->nodes()->count())->toBe(2)
        ->and(JobPosition::where('title_ar', 'مدير المشروع')->exists())->toBeTrue();

    $manager = $version->nodes()->where('node_key', 'manager')->firstOrFail();
    $team = $version->nodes()->where('node_key', 'team')->firstOrFail();
    expect($team->parent_id)->toBe($manager->id);
    expect($team->display_column)->toBe('right')
        ->and($team->display_order)->toBe(1);

    $this->actingAs($user)->putJson(route('admin.projects.structure.layout.update', [$project, $version]), [
        'zones' => [
            'leadership' => [$manager->id],
            'right' => [],
            'center' => [$team->id],
            'left' => [],
            'unassigned' => [],
        ],
        'design_config' => [
            'primary_color' => '#f36b21', 'secondary_color' => '#176985',
            'font_family' => 'Tajawal', 'column_layout' => 'center-wide', 'card_spacing' => 14,
        ],
        'node_styles' => [
            (string) $team->id => [
                'background_color' => '#fff8f2', 'text_color' => '#181818', 'border_color' => '#f36b21',
                'font_size' => 14, 'font_weight' => 700, 'border_radius' => 10, 'width_percent' => 90,
            ],
        ],
    ])->assertOk()->assertJson(['message' => 'تم حفظ توزيع الهيكلية.']);
    expect($team->fresh()->display_column)->toBe('center')
        ->and($team->fresh()->display_order)->toBe(1)
        ->and($team->fresh()->visual_config['width_percent'])->toBe(90)
        ->and($version->fresh()->design_config['column_layout'])->toBe('center-wide');

    $this->actingAs($user)->get(route('admin.projects.structure.show', [$project, 'version' => $version->id]))
        ->assertOk()
        ->assertSee('الهيكلية التنظيمية لمشروع')
        ->assertSee('ملاءمة')
        ->assertSee(route('admin.projects.structure.print', [$project, $version]), false)
        ->assertSee('structure-chart-canvas', false)
        ->assertSee('document-structure-chart', false)
        ->assertSee('أماكن التنفيذ: جرابلس')
        ->assertSeeInOrder(['مدير المشروع', 'الفريق']);

    $this->actingAs($user)->get(route('admin.projects.structure.edit', [$project, 'version' => $version->id]))
        ->assertOk()
        ->assertSee('استيراد إصدار جديد')
        ->assertSee('المحرر المرئي')
        ->assertSee('structure-version-select', false)
        ->assertSee('save-structure-layout', false)
        ->assertSee('مصمم الهيكلية')
        ->assertSee('تقسيم الأعمدة')
        ->assertSee('مظهر البطاقة')
        ->assertSee('new-structure-node', false)
        ->assertSee('toggle-structure-relations', false)
        ->assertSee('structure-relations-layer', false)
        ->assertSee('النص / العنوان')
        ->assertSee('يتبع إلى')
        ->assertSee('structure-node-form', false)
        ->assertSee('structure-layout-undo', false)
        ->assertSee('structure-drop-indicator', false)
        ->assertSee("addEventListener('pointerdown'", false)
        ->assertDontSee('draggable="true"', false)
        ->assertSee('node-version-updated-at', false)
        ->assertSee('js-add-structure-child', false)
        ->assertSee('بحث في العناصر');

    $this->actingAs($user)->get(route('admin.projects.structures.index'))
        ->assertOk()
        ->assertSee('هيكليات المشاريع')
        ->assertSee('مسودات قيد العمل')
        ->assertSee($project->name)
        ->assertSee('متابعة المسودة');

    $this->actingAs($user)->get(route('admin.projects.structure.print', [$project, $version]))
        ->assertOk()
        ->assertSee('@page { size: A4 portrait; margin: 0; }', false)
        ->assertSee('حفظ PDF / طباعة')
        ->assertSee('تقسيم الفروع')
        ->assertSee('مشروع المشروع الهدف')
        ->assertSee('document-structure-chart', false)
        ->assertSee('document-structure-chart__relations', false)
        ->assertSeeInOrder(['مدير المشروع', 'الفريق']);

    $this->actingAs($user)->get(route('admin.projects.structure.show', [$project, 'version' => $version->id]))
        ->assertOk()
        ->assertSee('chart-search', false)
        ->assertSee('chart-fullscreen', false)
        ->assertSee('viewer-version-select', false);
});

it('adapts a single org builder chart without losing its hierarchy and visual identity', function () {
    $user = structureAdmin();
    $project = Project::create(['name' => 'مشروع مستورد']);
    $payload = [
        'version' => 1,
        'charts' => [[
            'id' => 'external-chart', 'name' => 'هيكلية المحرر الخارجي', 'title' => 'مشروع مستورد',
            'department' => 'إدارة المشاريع', 'footer' => 'أماكن التنفيذ: حلب - اعزاز',
            'colors' => ['accent' => '#ef6c2a', 'accent2' => '#155f82'],
            'levels' => [
                ['title' => 'مدير المشاريع', 'count' => '', 'style' => 'solid'],
                ['title' => 'مدير المشروع', 'count' => 1, 'style' => 'card'],
            ],
            'columns' => [[
                'head' => ['title' => 'المشرف الفني', 'count' => 1],
                'items' => [['title' => 'المسؤول الفني', 'count' => 2, 'note' => 'تابع للمشرف']],
                'footNote' => 'تنسيق مع مديرية الصحة',
            ]],
        ]],
    ];
    $file = UploadedFile::fake()->createWithContent('org-builder.json', json_encode($payload, JSON_UNESCAPED_UNICODE));

    $this->actingAs($user)->post(route('admin.projects.structure.import', $project), ['structure_file' => $file])
        ->assertRedirect()->assertSessionHasNoErrors();

    $version = ProjectStructure::where('project_id', $project->id)->firstOrFail()->versions()->firstOrFail();
    expect($version->suggested_locations)->toBe(['حلب', 'اعزاز'])
        ->and($version->design_config['primary_color'])->toBe('#ef6c2a')
        ->and($version->nodes()->count())->toBe(5);

    $manager = $version->nodes()->where('node_key', 'level-2')->firstOrFail();
    $head = $version->nodes()->where('node_key', 'column-1')->firstOrFail();
    $item = $version->nodes()->where('node_key', 'column-1-item-1')->firstOrFail();
    $note = $version->nodes()->where('node_key', 'column-1-note')->firstOrFail();
    expect($head->parent_id)->toBe($manager->id)
        ->and($head->display_column)->toBe('right')
        ->and($item->parent_id)->toBe($head->id)
        ->and($item->required_count)->toBe(2)
        ->and($item->notes)->toBe('تابع للمشرف')
        ->and($note->type)->toBe('note')
        ->and($note->parent_id)->toBe($head->id);
});

it('creates saves and renders an independent free canvas structure version', function () {
    $user = structureAdmin();
    $project = Project::create(['name' => 'مشروع الرسم الحر']);

    $this->actingAs($user)->post(route('admin.projects.structure.canvas.create', $project), [
        'name' => 'هيكلية الرسم الحر',
    ])->assertRedirect();

    $version = ProjectStructure::where('project_id', $project->id)->firstOrFail()->versions()->firstOrFail();
    expect($version->editor_type)->toBe('canvas')
        ->and($version->status)->toBe('draft')
        ->and($version->canvas_data['version'])->toBe(1)
        ->and($version->canvas_data['elements'])->toHaveCount(8)
        ->and($version->canvas_data['connectors'])->toHaveCount(5)
        ->and(collect($version->canvas_data['elements'])->pluck('text'))->toContain('مدير المشاريع', 'مسؤول المشروع (1)', 'عنصر العمود الأوسط')
        ->and($version->nodes()->count())->toBe(0);

    $this->actingAs($user)->putJson(route('admin.projects.structure.canvas.update', [$project, $version]), [
        'version_updated_at' => $version->updated_at->toJSON(),
        'scene' => $version->canvas_data,
    ])->assertOk();
    $version->refresh();

    $scene = [
        'version' => 1,
        'page' => ['width' => 794, 'height' => 1123, 'background' => '#ffffff'],
        'guides' => ['column_layout' => 'center-wide'],
        'elements' => [
            ['id' => 'manager', 'type' => 'box', 'x' => 200, 'y' => 100, 'width' => 240, 'height' => 60, 'text' => 'مدير المشروع', 'region' => 'leadership', 'style' => ['background' => '#f36b21', 'color' => '#ffffff', 'borderColor' => '#f36b21', 'borderWidth' => 1, 'borderRadius' => 8, 'fontSize' => 16, 'fontWeight' => 700]],
            ['id' => 'team', 'type' => 'box', 'x' => 200, 'y' => 260, 'width' => 240, 'height' => 60, 'text' => 'فريق المشروع', 'region' => 'center', 'style' => ['background' => '#ffffff', 'color' => '#181818', 'borderColor' => '#ffad55', 'borderWidth' => 1, 'borderRadius' => 8, 'fontSize' => 14, 'fontWeight' => 500]],
        ],
        'connectors' => [['id' => 'line-1', 'from' => 'manager', 'to' => 'team', 'color' => '#f36b21', 'width' => 2, 'route' => ['x' => 360, 'y' => 220]]],
    ];

    $this->actingAs($user)->putJson(route('admin.projects.structure.canvas.update', [$project, $version]), [
        'version_updated_at' => $version->updated_at->toJSON(),
        'scene' => $scene,
    ])->assertOk()->assertJsonStructure(['message', 'version_updated_at']);

    expect($version->fresh()->canvas_data['elements'])->toHaveCount(2)
        ->and($version->fresh()->canvas_data['connectors'][0]['from'])->toBe('manager')
        ->and($version->fresh()->canvas_data['connectors'][0]['route'])->toBe(['x' => 360, 'y' => 220])
        ->and($version->fresh()->canvas_data['guides']['column_layout'])->toBe('center-wide');

    $this->actingAs($user)->get(route('admin.projects.structure.canvas.edit', [$project, $version]))
        ->assertOk()->assertSee('canvas-builder', false)->assertSee('data-connector-handle', false)
        ->assertSee('canvas-route-x', false)->assertSee('canvas-route-reset', false)->assertSee('مدير المشروع');
    $this->actingAs($user)->get(route('admin.projects.structure.show', [$project, 'version' => $version->id]))
        ->assertOk()->assertSee('canvas-scene', false)->assertSee('فريق المشروع');
    $this->actingAs($user)->get(route('admin.projects.structure.print', [$project, $version]))
        ->assertOk()->assertSee('canvas-scene', false)->assertSee('مدير المشروع');

    $this->actingAs($user)->post(route('admin.projects.structure.clone', [$project, $version]))
        ->assertRedirect()->assertSessionHasNoErrors();
    $copy = $version->structure->versions()->where('version_number', 2)->firstOrFail();
    expect($copy->editor_type)->toBe('canvas')
        ->and($copy->status)->toBe('draft')
        ->and($copy->canvas_data)->toBe($version->fresh()->canvas_data);

    $target = Project::create(['name' => 'مشروع استيراد الرسم الحر']);
    $canvasFile = UploadedFile::fake()->createWithContent('canvas.json', json_encode([
        'schema_version' => 'canvas-1.0',
        'editor_type' => 'canvas',
        'structure' => ['name' => 'هيكلية Canvas مستوردة', 'notes' => 'اختبار الاستيراد'],
        'suggested_locations' => ['مارع'],
        'canvas_data' => $version->fresh()->canvas_data,
    ], JSON_UNESCAPED_UNICODE));
    $this->actingAs($user)->post(route('admin.projects.structure.import', $target), ['structure_file' => $canvasFile])
        ->assertRedirect()->assertSessionHasNoErrors();
    $imported = ProjectStructure::where('project_id', $target->id)->firstOrFail()->versions()->firstOrFail();
    expect($imported->editor_type)->toBe('canvas')
        ->and($imported->suggested_locations)->toBe(['مارع'])
        ->and($imported->canvas_data)->toBe($version->fresh()->canvas_data);

    $tallScene = $version->fresh()->canvas_data;
    $tallScene['page']['height'] = 2246;
    $version->update(['canvas_data' => $tallScene]);
    $tallPrint = $this->actingAs($user)->get(route('admin.projects.structure.print', [$project, $version]))->assertOk();
    expect(substr_count($tallPrint->getContent(), 'class="canvas-print-viewport"'))->toBe(2);
});

it('rejects free canvas connectors that point to missing elements', function () {
    $user = structureAdmin();
    $project = Project::create(['name' => 'مشروع علاقة خاطئة']);
    $structure = ProjectStructure::create(['uuid' => (string) Str::uuid(), 'project_id' => $project->id, 'name' => 'هيكلية حرة', 'created_by' => $user->id]);
    $version = $structure->versions()->create(['uuid' => (string) Str::uuid(), 'version_number' => 1, 'status' => 'draft', 'editor_type' => 'canvas', 'created_by' => $user->id]);
    $scene = [
        'version' => 1, 'page' => ['width' => 794, 'height' => 1123, 'background' => '#ffffff'],
        'elements' => [['id' => 'one', 'type' => 'text', 'x' => 10, 'y' => 10, 'width' => 100, 'height' => 30, 'text' => 'نص', 'region' => 'free', 'style' => ['background' => '#ffffff', 'color' => '#181818', 'borderColor' => '#ffffff', 'borderWidth' => 0, 'borderRadius' => 0, 'fontSize' => 12, 'fontWeight' => 400]]],
        'connectors' => [['id' => 'bad', 'from' => 'one', 'to' => 'missing', 'color' => '#f36b21', 'width' => 2]],
    ];

    $this->actingAs($user)->putJson(route('admin.projects.structure.canvas.update', [$project, $version]), ['scene' => $scene])
        ->assertUnprocessable()->assertJsonValidationErrors('scene.connectors.0');
});

it('rejects org builder bundles containing more than one chart', function () {
    $user = structureAdmin();
    $project = Project::create(['name' => 'مشروع مستورد']);
    $file = UploadedFile::fake()->createWithContent('charts.json', json_encode([
        'version' => 1,
        'charts' => [
            ['name' => 'الأولى', 'levels' => [], 'columns' => []],
            ['name' => 'الثانية', 'levels' => [], 'columns' => []],
        ],
    ], JSON_UNESCAPED_UNICODE));

    $this->actingAs($user)->from(route('admin.projects.structure.edit', $project))
        ->post(route('admin.projects.structure.import', $project), ['structure_file' => $file])
        ->assertRedirect()->assertSessionHasErrors('structure_file');
    expect(ProjectStructure::where('project_id', $project->id)->exists())->toBeFalse();
});

it('allows every signed-in user to view published structures but hides drafts', function () {
    $owner = structureAdmin();
    $viewer = User::factory()->create(['must_change_password' => false]);
    $project = Project::create(['name' => 'مشروع العرض العام']);
    $structure = ProjectStructure::create([
        'uuid' => (string) Str::uuid(),
        'project_id' => $project->id,
        'name' => 'هيكلية عامة',
        'created_by' => $owner->id,
    ]);
    $published = $structure->versions()->create([
        'uuid' => (string) Str::uuid(), 'version_number' => 1,
        'status' => 'published', 'created_by' => $owner->id,
    ]);
    $draft = $structure->versions()->create([
        'uuid' => (string) Str::uuid(), 'version_number' => 2,
        'status' => 'draft', 'created_by' => $owner->id,
    ]);

    $this->actingAs($viewer)->get(route('admin.projects.structures.index'))
        ->assertOk()
        ->assertSee($project->name);
    $this->actingAs($viewer)->get(route('admin.projects.structure.show', $project))
        ->assertOk()
        ->assertSee('الإصدار 1')
        ->assertDontSee('الإصدار 2');
    $this->actingAs($viewer)->get(route('admin.projects.structure.show', [$project, 'version' => $draft->id]))
        ->assertForbidden();
    $this->actingAs($viewer)->get(route('admin.projects.structure.export', [$project, $published]))
        ->assertOk();
    $this->actingAs($viewer)->get(route('admin.projects.structure.print', [$project, $published]))
        ->assertOk();

    $file = UploadedFile::fake()->createWithContent('structure.json', json_encode(structurePayload(), JSON_UNESCAPED_UNICODE));
    $this->actingAs($viewer)->post(route('admin.projects.structure.import', $project), ['structure_file' => $file])
        ->assertForbidden();
});

it('uses the dedicated project structure permission row for mutations', function () {
    $owner = structureAdmin();
    $editor = User::factory()->create(['must_change_password' => false]);
    $project = Project::create(['name' => 'مشروع صلاحيات الهيكلية']);
    $structure = ProjectStructure::create([
        'uuid' => (string) Str::uuid(), 'project_id' => $project->id,
        'name' => 'هيكلية الصلاحيات', 'created_by' => $owner->id,
    ]);
    $version = $structure->versions()->create([
        'uuid' => (string) Str::uuid(), 'version_number' => 1,
        'status' => 'draft', 'created_by' => $owner->id,
    ]);
    $node = $version->nodes()->create([
        'uuid' => (string) Str::uuid(), 'node_key' => 'manager',
        'type' => 'position', 'title' => 'مدير', 'sort_order' => 1,
    ]);

    Permission::create([
        'user_id' => $editor->id,
        'model_names' => [ProjectStructure::class],
        'can_view' => false,
        'can_create' => false,
        'can_edit' => true,
        'can_delete' => false,
    ]);

    $this->actingAs($editor)->post(route('admin.projects.structure.nodes.save', [$project, $version]), [
        'node_id' => $node->id,
        'type' => 'position',
        'title' => 'مدير المشروع',
        'sort_order' => 1,
    ])->assertRedirect();
    expect($node->fresh()->title)->toBe('مدير المشروع');

    $this->actingAs($editor)->delete(route('admin.projects.structure.nodes.destroy', [$project, $version, $node]))
        ->assertForbidden();
    expect($node->fresh())->not->toBeNull();
});

it('allows deleting non-published versions only with project structure delete permission', function () {
    $owner = structureAdmin();
    $editor = User::factory()->create(['must_change_password' => false]);
    $project = Project::create(['name' => 'مشروع حذف إصدار']);
    $structure = ProjectStructure::create([
        'uuid' => (string) Str::uuid(), 'project_id' => $project->id,
        'name' => 'هيكلية حذف إصدار', 'created_by' => $owner->id,
    ]);
    $published = $structure->versions()->create([
        'uuid' => (string) Str::uuid(), 'version_number' => 1,
        'status' => 'published', 'created_by' => $owner->id,
    ]);
    $draft = $structure->versions()->create([
        'uuid' => (string) Str::uuid(), 'version_number' => 2,
        'status' => 'draft', 'created_by' => $owner->id,
    ]);
    $node = $draft->nodes()->create([
        'uuid' => (string) Str::uuid(), 'node_key' => 'draft-node',
        'type' => 'position', 'title' => 'عنصر مسودة', 'sort_order' => 1,
    ]);

    Permission::create([
        'user_id' => $editor->id,
        'model_names' => [ProjectStructure::class],
        'can_view' => false, 'can_create' => false, 'can_edit' => true, 'can_delete' => false,
    ]);
    $this->actingAs($editor)->delete(route('admin.projects.structure.versions.destroy', [$project, $draft]))
        ->assertForbidden();

    Permission::where('user_id', $editor->id)->update(['can_delete' => true]);
    $this->actingAs($editor)->delete(route('admin.projects.structure.versions.destroy', [$project, $published]))
        ->assertUnprocessable();
    $this->actingAs($editor)->delete(route('admin.projects.structure.versions.destroy', [$project, $draft]))
        ->assertRedirect(route('admin.projects.structure.edit', $project));

    expect($draft->fresh())->toBeNull()
        ->and($node->fresh())->toBeNull()
        ->and($published->fresh())->not->toBeNull()
        ->and($structure->fresh())->not->toBeNull();
});

it('deletes an entire structure only after exact name confirmation', function () {
    $user = structureAdmin();
    $project = Project::create(['name' => 'مشروع حذف كامل']);
    $structure = ProjectStructure::create([
        'uuid' => (string) Str::uuid(), 'project_id' => $project->id,
        'name' => 'هيكلية الحذف الكامل', 'created_by' => $user->id,
    ]);
    $version = $structure->versions()->create([
        'uuid' => (string) Str::uuid(), 'version_number' => 1,
        'status' => 'published', 'created_by' => $user->id,
    ]);
    $node = $version->nodes()->create([
        'uuid' => (string) Str::uuid(), 'node_key' => 'published-node',
        'type' => 'position', 'title' => 'عنصر منشور', 'sort_order' => 1,
    ]);

    $this->actingAs($user)->from(route('admin.projects.structure.edit', $project))
        ->delete(route('admin.projects.structure.destroy', $project), ['structure_name' => 'اسم خاطئ'])
        ->assertRedirect()->assertSessionHasErrors('structure_name');
    expect($structure->fresh())->not->toBeNull();

    $this->actingAs($user)->delete(route('admin.projects.structure.destroy', $project), [
        'structure_name' => $structure->name,
    ])->assertRedirect(route('admin.projects.structures.index'));

    expect($structure->fresh())->toBeNull()
        ->and($version->fresh())->toBeNull()
        ->and($node->fresh())->toBeNull();
});

it('shows project structures as a dedicated permission row with public viewing', function () {
    $user = structureAdmin();

    $this->actingAs($user)->get(route('admin.permissions.create'))
        ->assertOk()
        ->assertSee('هيكليات المشاريع')
        ->assertSee('عرض للجميع');
});

it('rejects incomplete or duplicated visual layout payloads', function () {
    $user = structureAdmin();
    $project = Project::create(['name' => 'مشروع محرر مرئي']);
    $structure = ProjectStructure::create([
        'uuid' => (string) Str::uuid(), 'project_id' => $project->id,
        'name' => 'هيكلية مرئية', 'created_by' => $user->id,
    ]);
    $version = $structure->versions()->create([
        'uuid' => (string) Str::uuid(), 'version_number' => 1,
        'status' => 'draft', 'created_by' => $user->id,
    ]);
    $node = $version->nodes()->create([
        'uuid' => (string) Str::uuid(), 'node_key' => 'manager',
        'type' => 'position', 'title' => 'مدير', 'sort_order' => 1,
    ]);

    $this->actingAs($user)->putJson(route('admin.projects.structure.layout.update', [$project, $version]), [
        'zones' => ['leadership' => [$node->id], 'right' => [$node->id], 'center' => [], 'left' => [], 'unassigned' => []],
    ])->assertUnprocessable()->assertJsonValidationErrors('zones');
});

it('returns json for visual node editing and refreshes the draft timestamp', function () {
    $user = structureAdmin();
    $project = Project::create(['name' => 'مشروع حفظ مرئي']);
    $structure = ProjectStructure::create([
        'uuid' => (string) Str::uuid(), 'project_id' => $project->id,
        'name' => 'هيكلية حفظ مرئي', 'created_by' => $user->id,
    ]);
    $version = $structure->versions()->create([
        'uuid' => (string) Str::uuid(), 'version_number' => 1,
        'status' => 'draft', 'created_by' => $user->id,
    ]);
    $node = $version->nodes()->create([
        'uuid' => (string) Str::uuid(), 'node_key' => 'manager',
        'type' => 'position', 'title' => 'مدير', 'sort_order' => 1,
    ]);
    $timestamp = $version->updated_at->toJSON();

    $this->actingAs($user)->postJson(route('admin.projects.structure.nodes.save', [$project, $version]), [
        'node_id' => $node->id,
        'version_updated_at' => $timestamp,
        'type' => 'position',
        'title' => 'مدير المشروع',
        'sort_order' => 1,
    ])->assertOk()
        ->assertJsonPath('node.title', 'مدير المشروع')
        ->assertJsonStructure(['message', 'node', 'version_updated_at']);

    expect($node->fresh()->title)->toBe('مدير المشروع');
});

it('rejects automatic layout saving when the draft changed in another session', function () {
    $user = structureAdmin();
    $project = Project::create(['name' => 'مشروع تعارض المسودة']);
    $structure = ProjectStructure::create([
        'uuid' => (string) Str::uuid(), 'project_id' => $project->id,
        'name' => 'هيكلية تعارض', 'created_by' => $user->id,
    ]);
    $version = $structure->versions()->create([
        'uuid' => (string) Str::uuid(), 'version_number' => 1,
        'status' => 'draft', 'created_by' => $user->id,
    ]);
    $node = $version->nodes()->create([
        'uuid' => (string) Str::uuid(), 'node_key' => 'manager',
        'type' => 'position', 'title' => 'مدير', 'sort_order' => 1,
    ]);
    $staleTimestamp = $version->updated_at->toJSON();
    $version->forceFill(['updated_at' => now()->addMinute()])->save();

    $this->actingAs($user)->putJson(route('admin.projects.structure.layout.update', [$project, $version]), [
        'version_updated_at' => $staleTimestamp,
        'zones' => ['leadership' => [$node->id], 'right' => [], 'center' => [], 'left' => [], 'unassigned' => []],
    ])->assertConflict()
        ->assertJsonPath('message', 'تم تعديل المسودة في جلسة أخرى. حدّث الصفحة قبل متابعة التعديل حتى لا تفقد التغييرات.');
});

it('rejects invalid parent ordering without leaving partial structure data', function () {
    $user = structureAdmin();
    $project = Project::create(['name' => 'مشروع ترتيب غير صالح']);
    $payload = structurePayload();
    $payload['nodes'] = array_reverse($payload['nodes']);
    $file = UploadedFile::fake()->createWithContent('invalid.json', json_encode($payload, JSON_UNESCAPED_UNICODE));

    $this->actingAs($user)->from(route('admin.projects.structure.show', $project))
        ->post(route('admin.projects.structure.import', $project), ['structure_file' => $file])
        ->assertRedirect(route('admin.projects.structure.show', $project))
        ->assertSessionHasErrors('nodes.0.parent_key');

    expect(ProjectStructure::where('project_id', $project->id)->exists())->toBeFalse();
});

it('publishes a draft and protects it from node changes', function () {
    $user = structureAdmin();
    $project = Project::create(['name' => 'مشروع النشر']);
    $structure = ProjectStructure::create([
        'uuid' => (string) Str::uuid(),
        'project_id' => $project->id,
        'name' => 'هيكلية النشر',
        'created_by' => $user->id,
    ]);
    $version = $structure->versions()->create([
        'uuid' => (string) Str::uuid(),
        'version_number' => 1,
        'status' => 'draft',
        'created_by' => $user->id,
        'suggested_locations' => ['مارع'],
    ]);

    $this->actingAs($user)
        ->from(route('admin.projects.structure.canvas.edit', [$project, $version]))
        ->post(route('admin.projects.structure.publish', [$project, $version]), [
            'effective_from' => '2026-11-28',
        ])
        ->assertRedirect(route('admin.projects.structure.show', [
            'project' => $project,
            'version' => $version,
        ]))
        ->assertSessionHasNoErrors();

    expect($version->fresh()->status)->toBe('published');

    $this->actingAs($user)
        ->get(route('admin.projects.structure.show', ['project' => $project, 'version' => $version]))
        ->assertOk()
        ->assertSee('تم نشر الهيكلية بنجاح.');

    $this->actingAs($user)->post(route('admin.projects.structure.nodes.save', [$project, $version]), [
        'type' => 'position',
        'title' => 'عنصر غير مسموح',
        'sort_order' => 1,
        'display_column' => 'center',
        'display_order' => 2,
    ])->assertStatus(422);
    expect(ProjectStructureNode::where('version_id', $version->id)->count())->toBe(0);
});

it('exports json without database project identifiers', function () {
    $user = structureAdmin();
    $project = Project::create(['name' => 'مشروع التصدير']);
    $structure = ProjectStructure::create([
        'uuid' => (string) Str::uuid(),
        'project_id' => $project->id,
        'name' => 'هيكلية التصدير',
        'created_by' => $user->id,
    ]);
    $version = $structure->versions()->create([
        'uuid' => (string) Str::uuid(),
        'version_number' => 1,
        'status' => 'draft',
        'created_by' => $user->id,
        'suggested_locations' => ['مارع'],
    ]);
    $parent = $version->nodes()->create([
        'uuid' => (string) Str::uuid(),
        'node_key' => 'parent',
        'type' => 'group',
        'title' => 'العنصر الأب',
        'sort_order' => 10,
    ]);
    $version->nodes()->create([
        'uuid' => (string) Str::uuid(),
        'node_key' => 'child',
        'parent_id' => $parent->id,
        'type' => 'position',
        'title' => 'العنصر الابن',
        'sort_order' => 1,
        'display_column' => 'center',
        'display_order' => 2,
    ]);

    $response = $this->actingAs($user)->get(route('admin.projects.structure.export', [$project, $version]));
    $response->assertOk();
    $content = $response->streamedContent();
    expect($content)->toContain('"schema_version": "1.0"')
        ->and($content)->toContain('مشروع التصدير')
        ->and($content)->toContain('"display_column": "center"')
        ->and($content)->toContain('مارع')
        ->and($content)->not->toContain('"project_id"')
        ->and(strpos($content, '"key": "parent"'))->toBeLessThan(strpos($content, '"key": "child"'));

    $this->actingAs($user)->post(route('admin.projects.structure.clone', [$project, $version]))
        ->assertRedirect()->assertSessionHasNoErrors();
    $copy = $structure->versions()->where('version_number', 2)->firstOrFail();
    expect($copy->status)->toBe('draft')
        ->and($copy->suggested_locations)->toBe(['مارع'])
        ->and($copy->nodes()->count())->toBe(2)
        ->and($copy->nodes()->where('node_key', 'child')->firstOrFail()->display_column)->toBe('center')
        ->and($copy->nodes()->where('node_key', 'child')->firstOrFail()->parent?->node_key)->toBe('parent');
});
