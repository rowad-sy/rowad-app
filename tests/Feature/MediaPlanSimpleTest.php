<?php

use App\Models\Admin\Center;
use App\Models\Admin\Group;
use App\Models\Admin\MediaPlan;
use App\Models\Admin\Permission;
use App\Models\Admin\Project;
use App\Models\User;

const SIMPLE_MEDIA_MODEL = 'App\\Models\\Admin\\MediaPlan';

function simpleMediaUser(array $attributes = []): User
{
    return User::factory()->create(array_merge([
        'type' => 'employee',
        'must_change_password' => false,
    ], $attributes));
}

function simpleMediaPermission(User $user, array $flags = []): Permission
{
    return Permission::create(array_merge([
        'user_id' => $user->id,
        'model_names' => [SIMPLE_MEDIA_MODEL],
        'can_view' => true,
        'can_create' => false,
        'can_edit' => false,
        'can_delete' => false,
    ], $flags));
}

function simpleProjectsManager(User $user): Group
{
    $role = Group::create([
        'name' => 'مدير المشاريع للاختبار',
        'kind' => Group::KIND_ROLE,
        'role_key' => Group::ROLE_PROJECTS_MANAGER,
    ]);
    Permission::create([
        'group_id' => $role->id,
        'model_names' => [SIMPLE_MEDIA_MODEL],
        'can_view' => true,
        'can_edit' => true,
    ]);
    $role->users()->attach($user->id);

    return $role;
}

function simpleRowadunaUser(): User
{
    $user = simpleMediaUser();
    simpleMediaPermission($user, ['can_edit' => true]);
    Permission::create([
        'user_id' => $user->id,
        'model_names' => ['page:admin.rowaduna.dashboard'],
        'can_view' => true,
    ]);

    return $user;
}

function simpleReporter(): User
{
    $user = simpleMediaUser();
    simpleMediaPermission($user, ['can_edit' => true]);

    return $user;
}

function simpleMediaEvent(string $date, string $start, string $end, string $name = 'فعالية'): array
{
    return [
        'event_date' => $date,
        'event_time' => $start,
        'event_end_time' => $end,
        'event_name' => $name,
        'location' => 'موقع الفعالية',
        'coverage_type' => 'تصوير',
        'notes' => 'ملاحظة الفعالية',
    ];
}

function simpleMediaPayload(Center $center, array $events, ?Project $project = null): array
{
    return [
        'month_date' => '2026-11',
        'center_id' => $center->id,
        'project_id' => $project?->id,
        'note' => 'ملاحظات الخطة',
        'events' => $events,
    ];
}

test('simple media plan goes through manager, optional rowaduna handoff, reporters and manual close', function () {
    $center = Center::create(['name' => 'مركز الإعلام']);
    $creator = simpleMediaUser();
    simpleMediaPermission($creator, ['can_create' => true, 'can_edit' => true]);
    $projectsManager = simpleMediaUser();
    $managerRole = simpleProjectsManager($projectsManager);
    $projectsManager2 = simpleMediaUser();
    $managerRole->users()->attach($projectsManager2->id);
    $rowaduna = simpleRowadunaUser();
    $reporter = simpleReporter();

    $this->actingAs($creator)->get('/admin/media-plans/create')
        ->assertOk()->assertSeeText('وقت البداية')->assertSeeText('وقت النهاية');

    $this->actingAs($creator)->post('/admin/media-plans', simpleMediaPayload($center, [
        simpleMediaEvent('2026-11-05', '13:00', '14:00', 'لقاء مجتمعي'),
    ]))->assertRedirect();

    $plan = MediaPlan::firstOrFail();
    $event = $plan->events()->firstOrFail();
    expect($plan->workflow_version)->toBe('simple')
        ->and($plan->status)->toBe('simple_review')
        ->and($event->event_time)->toContain('13:00')
        ->and($event->event_end_time)->toContain('14:00');
    $this->actingAs($creator)->get("/admin/media-plans/{$plan->id}/edit")
        ->assertOk()->assertSee('events[0][event_end_time]', false);

    $this->actingAs($projectsManager2)->get("/admin/media-plans/{$plan->id}")
        ->assertOk()->assertSeeText('قرار مدير المشاريع');
    $this->actingAs($projectsManager2)->post("/admin/media-plans/{$plan->id}/pm2-decide", [
        'decision' => 'approve',
    ])->assertRedirect();

    $plan->refresh();
    expect($plan->status)->toBe('simple_completed')
        ->and($plan->isLocked())->toBeTrue()
        ->and($plan->refer_to_rowaduna_id)->toBeNull();
    $this->actingAs($projectsManager)->post("/admin/media-plans/{$plan->id}/pm2-decide", ['decision' => 'approve'])->assertStatus(403);

    $this->actingAs($creator)->put("/admin/media-plans/{$plan->id}", simpleMediaPayload($center, [
        simpleMediaEvent('2026-11-05', '13:00', '14:00', 'تعديل غير مسموح'),
    ]))->assertStatus(403);

    $this->actingAs($projectsManager)->post("/admin/media-plans/{$plan->id}/reopen", [
        'refer_to_rowaduna_id' => $rowaduna->id,
        'note' => 'إحالة بعد الاعتماد',
    ])->assertRedirect();
    expect($plan->fresh()->status)->toBe('simple_rowaduna')
        ->and($plan->fresh()->locked_at)->not->toBeNull();
    $this->actingAs($rowaduna)->get(route('admin.rowaduna.dashboard'))
        ->assertOk()->assertSeeText('خطط ضمن مسؤولية روادنا');

    $this->actingAs($rowaduna)->post("/admin/media-plans/events/{$event->id}/assign", [
        'reporter_user_id' => $reporter->id,
    ])->assertRedirect();
    expect($plan->fresh()->status)->toBe('simple_in_progress')
        ->and($event->fresh()->coverage_status)->toBe('assigned');

    $this->actingAs($reporter)->post("/admin/media-plans/events/{$event->id}/reporter-decide", [
        'decision' => 'covered',
        'coverage_note' => 'تم التصوير والتوثيق',
    ])->assertRedirect();
    expect($event->fresh()->coverage_status)->toBe('covered')
        ->and($plan->fresh()->status)->toBe('simple_in_progress');

    $this->actingAs($rowaduna)->post("/admin/media-plans/{$plan->id}/finalize", [
        'note' => 'أُغلقت بعد مراجعة النتائج',
    ])->assertRedirect();
    expect($plan->fresh()->status)->toBe('simple_completed');

    $this->actingAs($creator)->get("/admin/media-plans/{$plan->id}/print")
        ->assertOk()->assertSeeText('لقاء مجتمعي')->assertSeeText('13:00');
    $this->actingAs($creator)->get("/admin/media-plans/{$plan->id}/export")->assertOk();
});

test('center conflicts are saved and surfaced while adjacent slots remain non-conflicting', function () {
    $center = Center::create(['name' => 'مركز واحد']);
    $projectA = Project::create(['name' => 'مشروع ألف']);
    $projectB = Project::create(['name' => 'مشروع باء']);
    $manager = simpleMediaUser();
    simpleProjectsManager($manager);
    $creatorA = simpleMediaUser();
    simpleMediaPermission($creatorA, ['can_create' => true]);
    $creatorB = simpleMediaUser();
    simpleMediaPermission($creatorB, ['can_create' => true]);

    $this->actingAs($creatorA)->post('/admin/media-plans', simpleMediaPayload($center, [
        simpleMediaEvent('2026-11-12', '13:00', '14:00', 'الفعالية الأولى'),
    ], $projectA))->assertRedirect();

    $secondResponse = $this->actingAs($creatorB)->post('/admin/media-plans', simpleMediaPayload($center, [
        simpleMediaEvent('2026-11-12', '13:59', '14:30', 'فعالية متداخلة'),
    ], $projectB));
    $secondResponse->assertRedirect();
    expect(MediaPlan::count())->toBe(2);

    $this->actingAs($creatorB)->post('/admin/media-plans', simpleMediaPayload($center, [
        simpleMediaEvent('2026-11-12', '14:00', '15:00', 'فعالية متتابعة'),
    ], $projectB))->assertRedirect();
    expect(MediaPlan::count())->toBe(3);

    $otherCenter = Center::create(['name' => 'مركز آخر']);
    $this->actingAs($creatorB)->post('/admin/media-plans', simpleMediaPayload($otherCenter, [
        simpleMediaEvent('2026-11-12', '13:30', '14:30', 'فعالية بمركز آخر'),
    ], $projectB))->assertRedirect();
    expect(MediaPlan::count())->toBe(4);

    $this->actingAs($creatorB)->post('/admin/media-plans', simpleMediaPayload($center, [
        simpleMediaEvent('2026-11-12', '16:00', '17:00', 'موعد مكرر أ'),
        simpleMediaEvent('2026-11-12', '16:00', '17:30', 'موعد مكرر ب'),
    ], $projectB))->assertRedirect();
    expect(MediaPlan::count())->toBe(5);

    $this->actingAs($creatorA)->get('/admin/media-plans/calendar/feed?start=2026-11-01&end=2026-12-01')
        ->assertOk()
        ->assertJsonFragment(['conflict' => true]);
    $this->actingAs($creatorA)->get('/admin/media-plans/calendar/feed?start=2026-11-01&end=2026-12-01&project_id='.$projectA->id)
        ->assertOk()
        ->assertJsonFragment(['conflict' => true]);
});

test('media bundle drafts cover multiple centers, submit once, lock after approval and clone cleanly', function () {
    $centerA = Center::create(['name' => 'مركز أ']);
    $centerB = Center::create(['name' => 'مركز ب']);
    $project = Project::create(['name' => 'مشروع الحزمة']);
    $creator = simpleMediaUser();
    simpleMediaPermission($creator, ['can_create' => true]);
    $projectManagerRole = Group::create([
        'name' => 'مدير مشروع اختبار الحزمة',
        'kind' => Group::KIND_ROLE,
        'role_key' => Group::ROLE_PROJECT_MANAGER,
    ]);
    $projectManagerRole->users()->attach($creator->id, ['project_id' => $project->id]);
    $manager = simpleMediaUser();
    simpleProjectsManager($manager);

    $this->actingAs($creator)->get('/admin/media-plans/create')
        ->assertOk()->assertSee('value="'.$project->id.'" selected', false);

    $payload = [
        'month_date' => '2026-11',
        'center_ids' => [$centerA->id, $centerB->id],
        'project_id' => $project->id,
        'note' => 'حزمة متعددة المراكز',
        'events' => [
            array_merge(simpleMediaEvent('2026-11-10', '09:00', '10:00', 'فعالية أ'), ['center_id' => $centerA->id]),
            array_merge(simpleMediaEvent('2026-11-10', '09:00', '10:00', 'فعالية ب'), ['center_id' => $centerB->id]),
        ],
    ];

    $this->actingAs($creator)->post('/admin/media-plans', array_merge($payload, ['events' => [], 'intent' => 'draft']))->assertRedirect();
    $plan = MediaPlan::firstOrFail();
    expect($plan->status)->toBe('simple_draft')
        ->and($plan->centerIds())->toBe([$centerA->id, $centerB->id])
        ->and($plan->events()->count())->toBe(0);
    $this->actingAs($creator)->get("/admin/media-plans/{$plan->id}/edit")->assertOk();

    $this->actingAs($creator)->put("/admin/media-plans/{$plan->id}", $payload + ['intent' => 'draft'])->assertRedirect()->assertSessionHasNoErrors();
    expect($plan->fresh()->events()->pluck('center_id')->map(fn ($id) => (int) $id)->all())->toBe([$centerA->id, $centerB->id]);

    $this->actingAs($manager)->get("/admin/media-plans/{$plan->id}")->assertForbidden();
    $this->actingAs($creator)->put("/admin/media-plans/{$plan->id}", $payload + ['intent' => 'submit'])->assertRedirect();
    expect($plan->fresh()->status)->toBe('simple_review');

    $this->actingAs($manager)->post("/admin/media-plans/{$plan->id}/pm2-decide", ['decision' => 'approve'])->assertRedirect();
    expect($plan->fresh()->status)->toBe('simple_completed')->and($plan->fresh()->isLocked())->toBeTrue();
    $this->actingAs($creator)->put("/admin/media-plans/{$plan->id}", $payload + ['intent' => 'submit'])->assertForbidden();

    $this->actingAs($manager)->post("/admin/media-plans/{$plan->id}/clone", ['month_date' => '2026-12'])->assertRedirect();
    $copy = MediaPlan::whereKeyNot($plan->id)->firstOrFail();
    expect($copy->status)->toBe('simple_draft')
        ->and($copy->month_date->format('Y-m'))->toBe('2026-12')
        ->and($copy->centerIds())->toBe([$centerA->id, $centerB->id])
        ->and($copy->events()->count())->toBe(2)
        ->and($copy->events()->whereDate('event_date', '2026-12-10')->count())->toBe(2)
        ->and($copy->events()->whereNotNull('refer_to_reporter_id')->count())->toBe(0);
});

test('experimental calendar creates a draft package and allows moving its unapproved event', function () {
    $center = Center::create(['name' => 'مركز التقويم']);
    $otherCenter = Center::create(['name' => 'مركز آخر خارج نطاق مدير التعديل']);
    $project = Project::create(['name' => 'مشروع التقويم']);
    $withoutPlannerPermission = simpleMediaUser();
    simpleMediaPermission($withoutPlannerPermission, ['can_create' => true]);
    $this->actingAs($withoutPlannerPermission)->get('/admin/media-plans/planner')->assertForbidden();

    $plannerViewer = simpleMediaUser();
    simpleMediaPermission($plannerViewer);
    Permission::create([
        'user_id' => $plannerViewer->id,
        'model_names' => ['page:admin.media-plans.planner'],
        'can_view' => true,
    ]);
    $this->actingAs($plannerViewer)->get('/admin/media-plans/planner')->assertOk();
    $this->actingAs($plannerViewer)->post('/admin/media-plans/planner/events', [
        'project_id' => $project->id,
        'center_id' => $center->id,
        'event_date' => '2026-11-20',
        'event_time' => '13:00',
        'event_end_time' => '14:00',
        'event_name' => 'غير مخول بالحفظ دون صلاحية إنشاء خطة',
    ])->assertForbidden();

    $creator = simpleMediaUser();
    simpleMediaPermission($creator, ['can_create' => true, 'can_edit' => true]);
    Permission::create([
        'user_id' => $creator->id,
        'model_names' => ['page:admin.media-plans.planner'],
        'can_view' => true,
    ]);
    $editor = simpleMediaUser();
    simpleMediaPermission($editor, ['can_create' => true, 'center_id' => $otherCenter->id]);
    Permission::create([
        'user_id' => $editor->id,
        'model_names' => ['page:admin.media-plans.planner'],
        'can_view' => true,
    ]);
    $manager = simpleMediaUser();
    simpleProjectsManager($manager);

    $this->actingAs($creator)->get('/admin/media-plans/planner')->assertOk()->assertSee('media-plan-planner-calendar');
    $this->actingAs($creator)->post('/admin/media-plans/planner/events', [
        'project_id' => $project->id,
        'center_id' => $center->id,
        'event_date' => '2026-11-20',
        'event_time' => '13:00',
        'event_end_time' => '14:00',
        'event_name' => 'فعالية من التقويم',
    ])->assertCreated();

    $plan = MediaPlan::firstOrFail();
    $event = $plan->events()->firstOrFail();
    expect($plan->status)->toBe('simple_draft');
    $this->actingAs($creator)->patch("/admin/media-plans/planner/events/{$event->id}/move", [
        'start' => '2026-11-20T14:00',
        'end' => '2026-11-20T15:00',
    ])->assertOk();
    expect($event->fresh()->event_time)->toContain('14:00');

    $this->actingAs($creator)->post("/admin/media-plans/planner/{$plan->id}/submit")->assertOk();
    expect($plan->fresh()->status)->toBe('simple_review');
    $this->actingAs($editor)->patch("/admin/media-plans/planner/events/{$event->id}/move", [
        'start' => '2026-11-20T15:00',
        'end' => '2026-11-20T16:00',
    ])->assertOk();
    $this->actingAs($manager)->post("/admin/media-plans/{$plan->id}/pm2-decide", ['decision' => 'approve'])->assertRedirect();
    $this->actingAs($creator)->patch("/admin/media-plans/planner/events/{$event->id}/move", [
        'start' => '2026-11-20T16:00',
        'end' => '2026-11-20T17:00',
    ])->assertForbidden();
});

test('a reporter must give a reason for missed coverage and rowaduna closes only after all events have results', function () {
    $center = Center::create(['name' => 'مركز التغطية']);
    $creator = simpleMediaUser();
    simpleMediaPermission($creator, ['can_create' => true]);
    $manager = simpleMediaUser();
    simpleProjectsManager($manager);
    $rowaduna = simpleRowadunaUser();
    $reporter = simpleReporter();

    $this->actingAs($creator)->post('/admin/media-plans', simpleMediaPayload($center, [
        simpleMediaEvent('2026-11-15', '09:00', '10:00', 'زيارة'),
        simpleMediaEvent('2026-11-15', '10:00', '11:00', 'لقاء'),
    ]))->assertRedirect();
    $plan = MediaPlan::firstOrFail();

    $this->actingAs($manager)->post("/admin/media-plans/{$plan->id}/pm2-decide", [
        'decision' => 'approve', 'refer_to_rowaduna_id' => $rowaduna->id,
    ])->assertRedirect();
    $events = $plan->events()->orderBy('event_time')->get();

    foreach ($events as $event) {
        $this->actingAs($rowaduna)->post("/admin/media-plans/events/{$event->id}/assign", [
            'reporter_user_id' => $reporter->id,
        ])->assertRedirect();
    }

    $this->actingAs($reporter)->post("/admin/media-plans/events/{$events[0]->id}/reporter-decide", [
        'decision' => 'not_covered',
    ])->assertSessionHasErrors('not_covered_reason');

    $this->actingAs($reporter)->post("/admin/media-plans/events/{$events[0]->id}/reporter-decide", [
        'decision' => 'not_covered', 'not_covered_reason' => 'تعذر الوصول للموقع',
    ])->assertRedirect();

    $this->actingAs($rowaduna)->post("/admin/media-plans/{$plan->id}/finalize")->assertSessionHas('error');
    expect($plan->fresh()->status)->toBe('simple_in_progress');

    $this->actingAs($reporter)->post("/admin/media-plans/events/{$events[1]->id}/reporter-decide", [
        'decision' => 'covered', 'coverage_note' => 'تمت التغطية',
    ])->assertRedirect();
    $this->actingAs($rowaduna)->post("/admin/media-plans/{$plan->id}/finalize")->assertRedirect();
    expect($plan->fresh()->status)->toBe('simple_completed')
        ->and($plan->fresh()->events()->where('coverage_status', 'not_covered')->value('not_covered_reason'))->toBe('تعذر الوصول للموقع');
});

test('scoped viewers can read a plan but cannot act, and out-of-scope users cannot open it', function () {
    $center = Center::create(['name' => 'مركز محدود']);
    $otherCenter = Center::create(['name' => 'مركز خارج النطاق']);
    $creator = simpleMediaUser();
    simpleMediaPermission($creator, ['can_create' => true, 'can_view' => true]);
    $manager = simpleMediaUser();
    simpleProjectsManager($manager);

    $this->actingAs($creator)->post('/admin/media-plans', simpleMediaPayload($center, [
        simpleMediaEvent('2026-11-19', '11:00', '12:00', 'خطة ضمن النطاق'),
    ]))->assertRedirect();
    $plan = MediaPlan::firstOrFail();

    $reader = simpleMediaUser();
    simpleMediaPermission($reader, ['center_id' => $center->id]);
    $outside = simpleMediaUser();
    simpleMediaPermission($outside, ['center_id' => $otherCenter->id]);

    $this->actingAs($outside)->get('/admin/media-plans/calendar')->assertOk();
    $this->actingAs($outside)->get('/admin/media-plans/calendar/feed?start=2026-11-01&end=2026-12-01')
        ->assertOk()->assertJsonFragment(['title' => 'خطة ضمن النطاق']);

    $this->actingAs($reader)->get('/admin/media-plans')->assertOk()->assertSeeText('مركز محدود');
    $this->actingAs($reader)->get("/admin/media-plans/{$plan->id}")
        ->assertOk()->assertDontSee('name="decision"', false);
    $this->actingAs($reader)->post("/admin/media-plans/{$plan->id}/pm2-decide", ['decision' => 'approve'])->assertStatus(403);
    $this->actingAs($outside)->get("/admin/media-plans/{$plan->id}")->assertStatus(403);
});

test('simple plans require a manager role holder and a valid same-day interval', function () {
    $center = Center::create(['name' => 'مركز التحقق']);
    $creator = simpleMediaUser();
    simpleMediaPermission($creator, ['can_create' => true]);

    $this->actingAs($creator)->post('/admin/media-plans', simpleMediaPayload($center, [
        simpleMediaEvent('2026-11-22', '13:00', '14:00'),
    ]))->assertRedirect()->assertSessionHasErrors('role_assignment');
    expect(MediaPlan::count())->toBe(0);

    $manager = simpleMediaUser();
    simpleProjectsManager($manager);
    $this->actingAs($creator)->post('/admin/media-plans', simpleMediaPayload($center, [
        simpleMediaEvent('2026-11-22', '14:00', '13:00', 'مدة غير صحيحة'),
    ]))->assertRedirect()->assertSessionHasErrors('events.0.event_end_time');
    expect(MediaPlan::count())->toBe(0);
});

test('super-admin can delete locked media plans while ordinary users cannot', function () {
    $center = Center::create(['name' => 'مركز الحذف']);
    $creator = simpleMediaUser();
    simpleMediaPermission($creator, ['can_create' => true, 'can_view' => true, 'can_delete' => true]);
    $manager = simpleMediaUser();
    simpleProjectsManager($manager);

    $this->actingAs($creator)->post('/admin/media-plans', simpleMediaPayload($center, [
        simpleMediaEvent('2026-11-26', '09:00', '10:00', 'خطة مقفلة'),
    ]))->assertRedirect();
    $plan = MediaPlan::firstOrFail();
    $this->actingAs($manager)->post("/admin/media-plans/{$plan->id}/pm2-decide", ['decision' => 'approve'])->assertRedirect();

    $this->actingAs($creator)->delete("/admin/media-plans/{$plan->id}")->assertStatus(403);
    $superAdmin = User::factory()->create(['type' => 'super-admin', 'must_change_password' => false]);
    $this->actingAs($superAdmin)->delete("/admin/media-plans/{$plan->id}")->assertRedirect();

    expect(MediaPlan::find($plan->id))->toBeNull();
});
