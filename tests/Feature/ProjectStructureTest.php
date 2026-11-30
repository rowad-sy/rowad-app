<?php

use App\Models\Admin\Center;
use App\Models\Admin\Hr\JobPosition;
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
    ])->assertOk()->assertJson(['message' => 'تم حفظ توزيع الهيكلية.']);
    expect($team->fresh()->display_column)->toBe('center')
        ->and($team->fresh()->display_order)->toBe(1);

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
        ->assertSee('save-structure-layout', false)
        ->assertSee('js-add-structure-child', false)
        ->assertSee('بحث في العناصر');

    $this->actingAs($user)->get(route('admin.projects.structures.index'))
        ->assertOk()
        ->assertSee('هيكليات المشاريع')
        ->assertSee($project->name)
        ->assertSee('تحرير / استيراد');

    $this->actingAs($user)->get(route('admin.projects.structure.print', [$project, $version]))
        ->assertOk()
        ->assertSee('@page { size: A4 portrait; margin: 0; }', false)
        ->assertSee('حفظ PDF / طباعة')
        ->assertSee('تقسيم الفروع')
        ->assertSee('مشروع المشروع الهدف')
        ->assertSee('document-structure-chart', false)
        ->assertSeeInOrder(['مدير المشروع', 'الفريق']);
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

    $this->actingAs($user)->post(route('admin.projects.structure.publish', [$project, $version]), [
        'effective_from' => '2026-11-28',
    ])->assertRedirect()->assertSessionHasNoErrors();

    expect($version->fresh()->status)->toBe('published');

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
