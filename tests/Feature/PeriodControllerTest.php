<?php

use App\Models\Admin\Project;
use App\Models\Admin\Student\Period;
use App\Models\User;

beforeEach(function () {
    $this->actingAs(User::factory()->create(['type' => 'super-admin']));
    $this->project = Project::create(['name' => 'مشروع الفترات', 'description' => '']);
});

it('validates required period dates before attempting to save', function () {
    $this->from(route('admin.students.periods.create'))
        ->post(route('admin.students.periods.store'), [
            'project_id' => $this->project->id,
            'name_ar' => 'الخامسة',
            'year' => 2026,
            'is_active' => 1,
        ])
        ->assertRedirect(route('admin.students.periods.create'))
        ->assertSessionHasErrors(['start_date', 'end_date']);

    expect(Period::count())->toBe(0);
});

it('creates a period when both required dates are valid', function () {
    $this->post(route('admin.students.periods.store'), [
        'project_id' => $this->project->id,
        'name_ar' => 'الخامسة',
        'year' => 2026,
        'start_date' => '2026-09-01',
        'end_date' => '2026-12-31',
        'is_active' => 1,
    ])->assertRedirect(route('admin.students.periods.index'));

    $period = Period::where('name_ar', 'الخامسة')->firstOrFail();
    expect($period->project_id)->toBe($this->project->id)
        ->and($period->start_date->format('Y-m-d'))->toBe('2026-09-01')
        ->and($period->end_date->format('Y-m-d'))->toBe('2026-12-31');
});

it('does not allow clearing required dates when updating a period', function () {
    $period = Period::create([
        'project_id' => $this->project->id,
        'name_ar' => 'الخامسة',
        'year' => 2026,
        'start_date' => '2026-09-01',
        'end_date' => '2026-12-31',
    ]);

    $this->from(route('admin.students.periods.edit', $period))
        ->put(route('admin.students.periods.update', $period), [
            'project_id' => $this->project->id,
            'name_ar' => 'الخامسة',
            'year' => 2026,
        ])
        ->assertRedirect(route('admin.students.periods.edit', $period))
        ->assertSessionHasErrors(['start_date', 'end_date']);

    expect($period->fresh()->start_date->format('Y-m-d'))->toBe('2026-09-01')
        ->and($period->fresh()->end_date->format('Y-m-d'))->toBe('2026-12-31');
});
