<?php

use App\Models\Admin\Center;
use App\Models\Admin\Project;
use App\Models\Admin\Student\Certificate;
use App\Models\Admin\Student\CertificateDesign;
use App\Models\Admin\Student\CertificateNumberSequence;
use App\Models\Admin\Student\Course;
use App\Models\Admin\Student\Period;
use App\Models\Admin\Student\Student;
use App\Models\Admin\Student\StudentEnrollment;
use App\Models\User;

beforeEach(function () {
    $this->actingAs(User::factory()->create(['type' => 'super-admin']));
    $this->center = Center::create(['name' => 'مركز السلامة', 'address' => 'عنوان', 'phone' => '01']);
    $project = Project::create(['name' => 'مشروع السلامة', 'description' => 'اختبار']);
    $this->course = Course::create(['project_id' => $project->id, 'name_ar' => 'مقرر السلامة', 'name_en' => 'Safety']);
    $this->period = Period::create([
        'project_id' => $project->id, 'name_ar' => 'فترة السلامة', 'year' => 2026,
        'start_date' => '2026-01-01', 'end_date' => '2026-06-30', 'is_active' => true,
    ]);
    $this->student = Student::create([
        'student_code' => 'SAFE-1', 'first_name_ar' => 'طالب', 'last_name_ar' => 'آمن',
        'center_id' => $this->center->id, 'project_id' => $project->id,
        'gender' => 'male', 'status' => 'active', 'enrollment_date' => '2026-01-01',
    ]);
    $this->design = CertificateDesign::create([
        'name' => 'تصميم آمن', 'course_id' => $this->course->id, 'year' => 2026,
        'fields_config' => [[
            'id' => 1, 'type' => 'student_name', 'x_mm' => 10, 'y_mm' => 10,
            'width_mm' => 80, 'height_mm' => 10, 'font_size' => 18,
            'font_weight' => 700, 'color' => '#000000', 'align' => 'center',
        ], [
            'id' => 2, 'type' => 'course_name', 'x_mm' => 10, 'y_mm' => 30,
            'width_mm' => 80, 'height_mm' => 10, 'font_size' => 16,
            'font_weight' => 500, 'color' => '#000000', 'align' => 'center',
        ]],
    ]);
});

function issueSafetyCertificate($test, array $overrides = [])
{
    $response = $test->post(route('admin.students.certificates.generate'), array_merge([
        'design_id' => $test->design->id,
        'scope' => 'students',
        'student_ids' => [$test->student->id],
        'course_id' => $test->course->id,
        'period_id' => $test->period->id,
        'signatory_set_id' => null,
    ], $overrides));
    if (session('errors')) {
        return $response;
    }
    $previews = session('certificate_previews', []);
    $token = array_key_last($previews);

    return $test->post(route('admin.students.certificates.confirm'), ['preview_token' => $token]);
}

it('shows provisional numbers without reserving them until confirmation', function () {
    StudentEnrollment::create([
        'student_id' => $this->student->id, 'course_id' => $this->course->id,
        'period_id' => $this->period->id, 'enrollment_date' => '2026-01-01', 'status' => 'passed', 'is_certificate_eligible' => true,
    ]);

    $response = $this->post(route('admin.students.certificates.generate'), [
        'design_id' => $this->design->id, 'scope' => 'students', 'student_ids' => [$this->student->id],
        'course_id' => $this->course->id, 'period_id' => $this->period->id,
    ]);

    $response->assertOk()->assertSee('2026-00001');
    expect(Certificate::count())->toBe(0)
        ->and(CertificateNumberSequence::currentNumber(2026))->toBe(0);
});

it('issues Arabic and English certificates with triple names evaluation and course hours', function () {
    $this->student->update([
        'father_name' => 'محمد', 'first_name_en' => 'Taleb', 'father_name_en' => 'Mohammad', 'last_name_en' => 'Amen',
    ]);
    $this->course->update(['name_en' => 'Safety Course', 'training_hours' => 60]);
    StudentEnrollment::create([
        'student_id' => $this->student->id, 'course_id' => $this->course->id,
        'period_id' => $this->period->id, 'enrollment_date' => '2026-01-01', 'status' => 'passed',
        'grade' => 75, 'is_certificate_eligible' => true,
    ]);
    $englishDesign = $this->design->replicate();
    $englishDesign->name = 'English design';
    $englishDesign->language = 'en';
    $englishDesign->fields_config = [
        ['id' => 1, 'type' => 'student_name'], ['id' => 2, 'type' => 'course_name'],
        ['id' => 3, 'type' => 'evaluation'], ['id' => 4, 'type' => 'course_hours'],
    ];
    $englishDesign->save();

    $preview = $this->post(route('admin.students.certificates.generate'), [
        'design_id' => $this->design->id, 'english_design_id' => $englishDesign->id,
        'scope' => 'students', 'student_ids' => [$this->student->id],
    ]);
    $preview->assertOk()->assertSee('2026-00001')->assertSee('2026-00002')
        ->assertSee('طالب محمد آمن')->assertSee('Taleb Mohammad Amen')->assertSee('Good')->assertSee('60');
    expect(Certificate::count())->toBe(0);

    $token = array_key_last(session('certificate_previews'));
    $confirm = $this->post(route('admin.students.certificates.confirm'), ['preview_token' => $token]);
    $confirm->assertSessionHas('success');
    expect(Certificate::where('language', 'ar')->count())->toBe(1)
        ->and(Certificate::where('language', 'en')->count())->toBe(1)
        ->and(Certificate::where('language', 'en')->first()->snapshot['evaluation'])->toBe('Good');
});

it('issues every eligible course enrollment in a selected center', function () {
    $course2 = Course::create(['project_id' => $this->course->project_id, 'name_ar' => 'مقرر ثان', 'name_en' => 'Second']);
    foreach ([$this->course, $course2] as $course) {
        StudentEnrollment::create([
            'student_id' => $this->student->id, 'course_id' => $course->id,
            'period_id' => $this->period->id, 'enrollment_date' => '2026-01-01', 'status' => 'passed', 'is_certificate_eligible' => true,
        ]);
    }
    $preview = $this->post(route('admin.students.certificates.generate'), [
        'design_id' => $this->design->id, 'scope' => 'center', 'center_id' => $this->center->id,
    ]);
    $preview->assertOk()->assertSee('2026-00001')->assertSee('2026-00002');
    $token = array_key_last(session('certificate_previews'));
    $this->post(route('admin.students.certificates.confirm'), ['preview_token' => $token])->assertSessionHasNoErrors();
    expect(Certificate::count())->toBe(2);
});

it('rejects issuance when the matching enrollment is not eligible', function () {
    StudentEnrollment::create([
        'student_id' => $this->student->id, 'course_id' => $this->course->id,
        'period_id' => $this->period->id, 'enrollment_date' => '2026-01-01', 'status' => 'failed', 'is_certificate_eligible' => false,
    ]);

    issueSafetyCertificate($this)->assertSessionHasErrors('student_ids');
    expect(Certificate::count())->toBe(0);
});

it('prevents a second active certificate for the same enrollment', function () {
    $enrollment = StudentEnrollment::create([
        'student_id' => $this->student->id, 'course_id' => $this->course->id,
        'period_id' => $this->period->id, 'enrollment_date' => '2026-01-01', 'status' => 'passed', 'is_certificate_eligible' => true,
    ]);

    issueSafetyCertificate($this)->assertSessionHasNoErrors();
    issueSafetyCertificate($this)->assertSessionHasErrors('student_ids');

    expect(Certificate::where('enrollment_id', $enrollment->id)->count())->toBe(1);
});

it('never reuses a cancelled certificate number or deletes its record', function () {
    $enrollment = StudentEnrollment::create([
        'student_id' => $this->student->id, 'course_id' => $this->course->id,
        'period_id' => $this->period->id, 'enrollment_date' => '2026-01-01', 'status' => 'passed', 'is_certificate_eligible' => true,
    ]);
    CertificateNumberSequence::updateOrCreate(['year' => 2026], ['last_number' => 1]);
    $cancelled = Certificate::create([
        'certificate_number' => '2026-00001', 'design_id' => $this->design->id,
        'student_id' => $this->student->id, 'enrollment_id' => $enrollment->id,
        'barcode_hash' => hash('sha256', 'cancelled'), 'issue_date' => now(), 'cancelled_at' => now(),
    ]);

    issueSafetyCertificate($this)->assertSessionHasNoErrors();

    expect($cancelled->fresh())->not->toBeNull()
        ->and(Certificate::where('certificate_number', '2026-00002')->exists())->toBeTrue();
});

it('renders issued snapshot values after source records change', function () {
    StudentEnrollment::create([
        'student_id' => $this->student->id, 'course_id' => $this->course->id,
        'period_id' => $this->period->id, 'enrollment_date' => '2026-01-01', 'status' => 'passed', 'is_certificate_eligible' => true,
    ]);
    issueSafetyCertificate($this)->assertSessionHasNoErrors();
    $certificate = Certificate::latest('id')->first();

    $this->student->update(['first_name_ar' => 'اسم معدل']);
    $this->course->update(['name_ar' => 'مقرر معدل']);

    $this->get(route('admin.students.certificates.preview', $certificate))
        ->assertOk()
        ->assertSee('طالب آمن', false)
        ->assertSee('مقرر السلامة', false)
        ->assertDontSee('اسم معدل', false);
});

it('does not mutate verification state when the public QR link is opened', function () {
    $certificate = Certificate::create([
        'certificate_number' => '2026-00999', 'design_id' => $this->design->id,
        'student_id' => $this->student->id, 'barcode_hash' => hash('sha256', 'verify'),
        'issue_date' => now(), 'is_verified' => false,
    ]);

    $this->get('/verify-certificate/'.$certificate->barcode_hash)->assertOk();

    expect($certificate->fresh()->is_verified)->toBeFalse()
        ->and($certificate->fresh()->verified_at)->toBeNull();
});

it('refuses to delete a design that has issued certificates', function () {
    Certificate::create([
        'certificate_number' => '2026-00888', 'design_id' => $this->design->id,
        'student_id' => $this->student->id, 'barcode_hash' => hash('sha256', 'design'),
        'issue_date' => now(),
    ]);

    $this->delete(route('admin.students.certificates.designs.destroy', $this->design))
        ->assertSessionHas('error');

    expect($this->design->fresh())->not->toBeNull()
        ->and(Certificate::where('certificate_number', '2026-00888')->exists())->toBeTrue();
});

it('requires delete permission to cancel a certificate', function () {
    $certificate = Certificate::create([
        'certificate_number' => '2026-00777', 'design_id' => $this->design->id,
        'student_id' => $this->student->id, 'barcode_hash' => hash('sha256', 'permission'),
        'issue_date' => now(),
    ]);
    $this->actingAs(User::factory()->create(['type' => 'employee']));

    $this->post(route('admin.students.certificates.cancel', $certificate))->assertForbidden();

    expect($certificate->fresh()->cancelled_at)->toBeNull();
});
