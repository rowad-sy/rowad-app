<?php

use App\Imports\Students\Sheets\StudentsSheetImport;
use App\Imports\Students\StudentFullImport;
use App\Models\Admin\Student\Student;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('full import preserves a missing student gender as unknown', function () {
    $parent = new StudentFullImport;
    $sheet = new StudentsSheetImport($parent);

    $sheet->collection(collect([
        collect([
            'student_code' => 'STU-UNKNOWN-GENDER',
            'first_name_ar' => 'طالب',
            'last_name_ar' => 'تجريبي',
            'gender' => '',
            'status' => 'active',
        ]),
    ]));

    expect(Student::where('student_code', 'STU-UNKNOWN-GENDER')->value('gender'))->toBeNull();
});
