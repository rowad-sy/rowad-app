<?php

use App\Models\Admin\Center;
use App\Models\Admin\Project;
use App\Models\Admin\Student\Certificate;
use App\Models\Admin\Student\CertificateDesign;
use App\Models\Admin\Student\CertificateNumberSequence;
use App\Models\Admin\Student\CertificateSignatorySet;
use App\Models\Admin\Student\CertificateSigner;
use App\Models\Admin\Student\Course;
use App\Models\Admin\Student\Period;
use App\Models\Admin\Student\Student;
use App\Models\Admin\Student\StudentEnrollment;
use App\Models\User;
use App\Support\Certificates\UnifiedCertificateTemplate;

beforeEach(function () {
    $this->actingAs(User::factory()->create(['type' => 'super-admin']));
    $this->center = Center::create(['name' => 'مارع', 'address' => 'عنوان', 'phone' => '01']);
    $this->project = Project::create(['name' => 'معهد الرواد للتطوير الإداري والابتكار', 'description' => 'اختبار']);
    $this->course = Course::create([
        'project_id' => $this->project->id, 'name_ar' => 'الخياطة', 'name_en' => 'Sewing', 'training_hours' => 60,
    ]);
    $this->period = Period::create([
        'project_id' => $this->project->id, 'name_ar' => 'الثالثة', 'year' => 2026,
        'start_date' => '2026-09-15', 'end_date' => '2026-12-16', 'is_active' => true,
    ]);
    $this->student = Student::create([
        'student_code' => 'UNI-1', 'first_name_ar' => 'وراد', 'father_name' => 'محمد', 'last_name_ar' => 'حافظ',
        'first_name_en' => 'Warad', 'father_name_en' => 'Mohammad', 'last_name_en' => 'Hafez',
        'center_id' => $this->center->id, 'project_id' => $this->project->id,
        'gender' => 'female', 'status' => 'active', 'enrollment_date' => '2026-09-15',
    ]);
    $this->enrollment = StudentEnrollment::create([
        'student_id' => $this->student->id, 'course_id' => $this->course->id, 'period_id' => $this->period->id,
        'enrollment_date' => '2026-09-15', 'status' => 'passed', 'grade' => 75, 'is_certificate_eligible' => true,
    ]);
    $signers = collect([
        ['code' => 'I-1', 'name_ar' => 'فاتن محيميد', 'name_en' => 'Faten Mhaimid', 'role' => 'instructor'],
        ['code' => 'O-1', 'name_ar' => 'مهند الخطيب', 'name_en' => 'Muhannad Al-Khatib', 'role' => 'center_manager'],
        ['code' => 'P-1', 'name_ar' => 'نداء الطويل', 'name_en' => 'Nidaa Al-Taweel', 'role' => 'project_manager'],
    ])->map(fn ($data) => CertificateSigner::create($data));
    $this->set = CertificateSignatorySet::create([
        'name' => 'مارع - خياطة', 'course_id' => $this->course->id, 'period_id' => $this->period->id,
        'center_id' => $this->center->id, 'instructor_signer_id' => $signers[0]->id,
        'center_manager_signer_id' => $signers[1]->id, 'project_manager_signer_id' => $signers[2]->id,
    ]);
    $this->enrollment->update(['signatory_set_id' => $this->set->id, 'instructor_signer_id' => $signers[0]->id]);
    $this->design = CertificateDesign::create([
        'name' => 'القالب الموحّد', 'language' => 'bi', 'engine' => 'unified', 'year' => 2026,
        'fields_config' => UnifiedCertificateTemplate::fields(),
        'signatures_config' => UnifiedCertificateTemplate::signatures(),
    ]);
});

it('previews two languages with one provisional number and confirms one certificate record', function () {
    $preview = $this->post(route('admin.students.certificates.generate'), [
        'design_id' => $this->design->id, 'scope' => 'students', 'student_ids' => [$this->student->id],
        'output_languages' => ['ar', 'en'], 'project_name_ar' => 'مشروع مخصص', 'project_name_en' => 'Custom Project',
        'course_dates_ar' => 'خلال الربع الأخير من 2026', 'course_dates_en' => 'During Q4 2026',
    ]);

    $preview->assertOk()
        ->assertSee('2026-00001')
        ->assertSee('وراد محمد حافظ')
        ->assertSee('Warad Mohammad Hafez')
        ->assertSee('مشروع مخصص')
        ->assertSee('During Q4 2026')
        ->assertSee('التقدير: جيد')
        ->assertSee('Grade: Good')
        ->assertSee('عدد ساعات الدورة: 60')
        ->assertSee('Course hours: 60')
        ->assertSee('branding/logo.png')
        ->assertSee('branding/unified-certificate-background.png')
        ->assertSee("printCertificates('ar')", false)
        ->assertSee("printCertificates('en')", false)
        ->assertSee('.certificate-page, .certificate-page * { visibility:visible !important; }', false);
    expect(Certificate::count())->toBe(0)
        ->and(CertificateNumberSequence::currentNumber(2026))->toBe(0);

    $token = array_key_last(session('certificate_previews'));
    $this->post(route('admin.students.certificates.confirm'), ['preview_token' => $token])->assertSessionHasNoErrors();

    $certificate = Certificate::sole();
    expect($certificate->language)->toBe('bi')
        ->and($certificate->certificate_number)->toBe('2026-00001')
        ->and($certificate->snapshot['output_languages'])->toBe(['ar', 'en'])
        ->and($certificate->snapshot['project_name_ar'])->toBe('مشروع مخصص')
        ->and($certificate->snapshot['course_dates_en'])->toBe('During Q4 2026')
        ->and(CertificateNumberSequence::currentNumber(2026))->toBe(1);
});

it('selects both unified output languages by default on the issuance form', function () {
    $this->get(route('admin.students.certificates.issue', [
        'design_id' => $this->design->id,
        'student_ids' => [$this->student->id],
    ]))->assertOk()
        ->assertSee('id="langAr" checked', false)
        ->assertSee('id="langEn" checked', false);
});

it('provides positionable defaults for the logo static wording evaluation and course hours', function () {
    $fields = collect(UnifiedCertificateTemplate::fields());

    expect($fields->pluck('type'))->toContain('logo', 'evaluation', 'course_hours')
        ->and($fields->where('type', 'text')->pluck('key'))->toContain(
            'certificate_number_label',
            'certificate_intro',
            'attendance_intro',
            'office_manager_label',
            'project_manager_label',
            'instructor_label',
        )
        ->and($fields->firstWhere('type', 'logo')['y_mm'])->toBe(14.0)
        ->and($fields->firstWhere('type', 'barcode'))->toMatchArray([
            'x_mm' => 9.0, 'y_mm' => 168.0, 'width_mm' => 22.0, 'height_mm' => 22.0,
        ])
        ->and($fields->firstWhere('type', 'evaluation')['x_mm'])->toBe(151.0)
        ->and($fields->firstWhere('type', 'course_hours')['x_mm'])->toBe(91.0);
});

it('defaults the automatic evaluation to good when the enrollment has no grade', function () {
    $this->enrollment->update(['grade' => null]);

    $this->post(route('admin.students.certificates.generate'), [
        'design_id' => $this->design->id, 'scope' => 'students', 'student_ids' => [$this->student->id],
        'output_languages' => ['ar', 'en'],
    ])->assertOk()->assertSee('التقدير: جيد')->assertSee('Grade: Good');
});

it('uses period dates and project as defaults and can export either language', function () {
    $preview = $this->post(route('admin.students.certificates.generate'), [
        'design_id' => $this->design->id, 'scope' => 'students', 'student_ids' => [$this->student->id],
        'output_languages' => ['ar', 'en'],
    ]);
    $preview->assertOk()->assertSee('من تاريخ 2026-09-15 إلى تاريخ 2026-12-16')->assertSee('From 2026-09-15 to 2026-12-16');
    $token = array_key_last(session('certificate_previews'));
    $this->post(route('admin.students.certificates.confirm'), ['preview_token' => $token]);
    $certificate = Certificate::sole();

    $this->get(route('admin.students.certificates.print-batch', ['ids' => $certificate->id, 'language' => 'ar']))
        ->assertOk()->assertSee('وراد محمد حافظ')->assertDontSee('Warad Mohammad Hafez');
    $this->get(route('admin.students.certificates.print-batch', ['ids' => $certificate->id, 'language' => 'en']))
        ->assertOk()->assertSee('Warad Mohammad Hafez')->assertDontSee('وراد محمد حافظ');
});

it('omits English output and keeps Arabic when English certificate data is incomplete', function () {
    $this->student->update(['father_name_en' => null]);

    $preview = $this->post(route('admin.students.certificates.generate'), [
        'design_id' => $this->design->id, 'scope' => 'students', 'student_ids' => [$this->student->id],
        'output_languages' => ['ar', 'en'],
    ])->assertOk()->assertSee('أُصدرت العربية فقط لـ: UNI-1')->assertDontSee('Warad Mohammad Hafez');

    $token = array_key_last(session('certificate_previews'));
    $this->post(route('admin.students.certificates.confirm'), ['preview_token' => $token])->assertRedirect();
    $certificate = Certificate::sole();

    expect($certificate->snapshot['output_languages'])->toBe(['ar'])
        ->and($certificate->snapshot['english_output_omitted'])->toBeTrue();
});

it('rejects English-only output when required English certificate data is incomplete', function () {
    $this->student->update(['father_name_en' => null]);

    $this->post(route('admin.students.certificates.generate'), [
        'design_id' => $this->design->id, 'scope' => 'students', 'student_ids' => [$this->student->id],
        'output_languages' => ['en'],
    ])->assertSessionHasErrors('student_ids');

    expect(Certificate::count())->toBe(0);
});

it('can hide optional project and date fields in the saved snapshot', function () {
    $this->post(route('admin.students.certificates.generate'), [
        'design_id' => $this->design->id, 'scope' => 'students', 'student_ids' => [$this->student->id],
        'output_languages' => ['ar'], 'hide_project' => 1, 'hide_course_dates' => 1,
    ]);
    $token = array_key_last(session('certificate_previews'));
    $this->post(route('admin.students.certificates.confirm'), ['preview_token' => $token]);

    expect(Certificate::sole()->snapshot['project_name_ar'])->toBeNull()
        ->and(Certificate::sole()->snapshot['course_dates_ar'])->toBeNull();
});
