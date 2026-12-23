<?php

use App\Imports\Students\ImportPreflight;
use App\Imports\Students\StudentFullImport;
use App\Models\Admin\Center;
use App\Models\Admin\Project;
use App\Models\Admin\Student\CertificateSigner;
use App\Models\Admin\Student\Course;
use App\Models\Admin\Student\Period;
use App\Models\Admin\Student\Student;
use App\Models\Admin\Student\StudentEnrollment;
use Maatwebsite\Excel\Facades\Excel;

const VOCATIONAL_BILINGUAL_FILE = 'C:/xampp/htdocs/rowad-app/outputs/certificate-import-mahan-2026-12/استيراد شهادات المهن - الدورة الثالثة 2026 - ثنائي اللغة.xlsx';

it('preflights and imports the bilingual vocational workbook end to end', function () {
    $project = Project::create(['name' => 'معهد الرواد للتدريب والتأهيل المهني', 'description' => '']);
    foreach (['مارع', 'عفرين', 'سلقين'] as $name) {
        Center::create(['name' => $name, 'address' => '', 'phone' => '']);
    }
    foreach (['خياطة', 'صوف و كروشيه', 'كوافيرة', 'تطريز واكسسوار'] as $name) {
        Course::create(['project_id' => $project->id, 'name_ar' => $name]);
    }
    Period::create([
        'project_id' => $project->id, 'name_ar' => 'الثالثة', 'year' => 2026,
        'start_date' => '2026-09-19', 'end_date' => '2026-12-31', 'is_active' => true,
    ]);

    expect(ImportPreflight::check(VOCATIONAL_BILINGUAL_FILE))->toBe([]);
    Excel::import(new StudentFullImport(), VOCATIONAL_BILINGUAL_FILE);

    expect(Student::count())->toBe(136)
        ->and(Student::whereNotNull('first_name_en')->count())->toBe(136)
        ->and(Student::whereNotNull('father_name_en')->where('father_name_en', '!=', '')->count())->toBe(99)
        ->and(StudentEnrollment::count())->toBe(149)
        ->and(StudentEnrollment::whereNull('instructor_signer_id')->count())->toBe(0)
        ->and(CertificateSigner::whereNotNull('name_en')->count())->toBe(12)
        ->and(Course::whereNotNull('name_en')->count())->toBe(4);
})->skip(! is_file(VOCATIONAL_BILINGUAL_FILE), 'bilingual vocational workbook is not present');
