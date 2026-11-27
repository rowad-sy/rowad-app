<?php

use App\Models\Admin\Group;
use App\Models\Admin\MonthlyReports\MonthlyReport;
use App\Models\Admin\MonthlyReports\MonthlyReportTemplate;
use App\Models\Admin\Permission;
use App\Models\Admin\Project;
use App\Models\Admin\ProjectDocs\AnnexDocument;
use App\Models\Admin\ProjectDocs\AnnexTemplate;
use App\Models\User;

function managedProjectCreator(): User
{
    return User::factory()->create([
        'type' => 'employee',
        'must_change_password' => false,
    ]);
}

function managedProjectPermission(User $user, string $model): void
{
    Permission::create([
        'user_id' => $user->id,
        'model_names' => [$model],
        'can_view' => true,
        'can_create' => true,
        'can_edit' => true,
    ]);
}

it('limits monthly-report and document choices and creation to the assigned project', function () {
    $managed = Project::create(['name' => 'مشروعي المسند']);
    $foreign = Project::create(['name' => 'مشروع غير مسند']);
    $user = managedProjectCreator();

    $projectManagerRole = Group::create([
        'name' => 'مدير المشروع للاختبار',
        'kind' => Group::KIND_ROLE,
        'role_key' => Group::ROLE_PROJECT_MANAGER,
    ]);
    $projectManagerRole->users()->attach($user->id, ['project_id' => $managed->id]);
    managedProjectPermission($user, MonthlyReport::class);
    managedProjectPermission($user, AnnexDocument::class);

    $monthlyTemplate = MonthlyReportTemplate::create([
        'key' => 'managed-project-monthly',
        'title_ar' => 'قالب تقرير المشروع',
        'version' => 1,
        'default_page_count' => 1,
        'is_active' => true,
        'json_definition' => ['sections' => []],
    ]);
    $annexTemplate = AnnexTemplate::create([
        'key' => 'managed-project-annex',
        'title_ar' => 'قالب وثيقة المشروع',
        'version' => 1,
        'default_page_count' => 1,
        'is_active' => true,
        'json_definition' => ['sections' => []],
    ]);

    $this->actingAs($user)
        ->get(route('admin.monthly-reports.create'))
        ->assertOk()
        ->assertSee('>مشروعي المسند</option>', false)
        ->assertDontSee('>مشروع غير مسند</option>', false);

    $this->actingAs($user)
        ->get(route('admin.project-docs.documents.create'))
        ->assertOk()
        ->assertSee('>مشروعي المسند</option>', false)
        ->assertDontSee('>مشروع غير مسند</option>', false);

    $this->actingAs($user)->post(route('admin.monthly-reports.store'), [
        'template_id' => $monthlyTemplate->id,
        'project_id' => $managed->id,
    ])->assertRedirect();
    expect(MonthlyReport::where('project_id', $managed->id)->count())->toBe(1);

    $this->actingAs($user)->post(route('admin.monthly-reports.store'), [
        'template_id' => $monthlyTemplate->id,
        'project_id' => $foreign->id,
    ])->assertSessionHasErrors('project_id');
    $this->actingAs($user)->post(route('admin.monthly-reports.store'), [
        'template_id' => $monthlyTemplate->id,
    ])->assertSessionHasErrors('project_id');
    expect(MonthlyReport::where('project_id', $foreign->id)->count())->toBe(0);

    $this->actingAs($user)->post(route('admin.project-docs.documents.store'), [
        'mode' => 'structured',
        'template_id' => $annexTemplate->id,
        'project_id' => $managed->id,
    ])->assertRedirect();
    expect(AnnexDocument::where('project_id', $managed->id)->count())->toBe(1);

    $this->actingAs($user)->post(route('admin.project-docs.documents.store'), [
        'mode' => 'structured',
        'template_id' => $annexTemplate->id,
        'project_id' => $foreign->id,
    ])->assertSessionHasErrors('project_id');
    $this->actingAs($user)->post(route('admin.project-docs.documents.store'), [
        'mode' => 'structured',
        'template_id' => $annexTemplate->id,
    ])->assertSessionHasErrors('project_id');
    expect(AnnexDocument::where('project_id', $foreign->id)->count())->toBe(0);

    $unassignedUser = managedProjectCreator();
    managedProjectPermission($unassignedUser, MonthlyReport::class);
    managedProjectPermission($unassignedUser, AnnexDocument::class);
    $this->actingAs($unassignedUser)
        ->get(route('admin.monthly-reports.create'))
        ->assertOk()
        ->assertDontSee('>مشروعي المسند</option>', false)
        ->assertDontSee('>مشروع غير مسند</option>', false);
    $this->actingAs($unassignedUser)->post(route('admin.monthly-reports.store'), [
        'template_id' => $monthlyTemplate->id,
        'project_id' => $managed->id,
    ])->assertSessionHasErrors('project_id');
    $this->actingAs($unassignedUser)->post(route('admin.project-docs.documents.store'), [
        'mode' => 'structured',
        'template_id' => $annexTemplate->id,
        'project_id' => $managed->id,
    ])->assertSessionHasErrors('project_id');
});

it('blocks duplicating reports and documents into projects outside the managers assignment', function () {
    $managed = Project::create(['name' => 'المشروع المسموح']);
    $foreign = Project::create(['name' => 'المشروع الممنوع']);
    $user = managedProjectCreator();
    $role = Group::create([
        'name' => 'مدير مشروع النسخ للاختبار',
        'kind' => Group::KIND_ROLE,
        'role_key' => Group::ROLE_PROJECT_MANAGER,
    ]);
    $role->users()->attach($user->id, ['project_id' => $managed->id]);
    managedProjectPermission($user, MonthlyReport::class);
    managedProjectPermission($user, AnnexDocument::class);

    $monthlyTemplate = MonthlyReportTemplate::create([
        'key' => 'managed-project-duplicate-monthly',
        'title_ar' => 'قالب تقرير النسخ',
        'version' => 1,
        'default_page_count' => 1,
        'is_active' => true,
        'json_definition' => ['sections' => []],
    ]);
    $report = MonthlyReport::create([
        'template_id' => $monthlyTemplate->id,
        'template_version' => 1,
        'project_id' => $foreign->id,
        'status' => 'draft',
        'page_count' => 1,
        'created_by' => $user->id,
    ]);

    $annexTemplate = AnnexTemplate::create([
        'key' => 'managed-project-duplicate-annex',
        'title_ar' => 'قالب وثيقة النسخ',
        'version' => 1,
        'default_page_count' => 1,
        'is_active' => true,
        'json_definition' => ['sections' => []],
    ]);
    $document = AnnexDocument::create([
        'template_id' => $annexTemplate->id,
        'template_version' => 1,
        'project_id' => $foreign->id,
        'status' => 'draft',
        'page_count' => 1,
        'created_by' => $user->id,
    ]);

    $this->actingAs($user)
        ->post(route('admin.monthly-reports.duplicate', $report))
        ->assertForbidden();
    $this->actingAs($user)
        ->post(route('admin.project-docs.documents.duplicate', $document))
        ->assertForbidden();

    expect(MonthlyReport::where('project_id', $foreign->id)->count())->toBe(1)
        ->and(AnnexDocument::where('project_id', $foreign->id)->count())->toBe(1);
});
