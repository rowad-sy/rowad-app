<?php

namespace App\Imports\Students\Sheets;

use App\Imports\Students\StudentFullImport;
use App\Models\Admin\Student\Course;
use App\Models\Admin\Student\Period;
use App\Models\Admin\Student\StudentEnrollment;
use App\Models\Admin\Student\CertificateSigner;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\ToCollection;
use Maatwebsite\Excel\Concerns\WithHeadingRow;
use Maatwebsite\Excel\Concerns\WithTitle;

class EnrollmentsSheetImport implements ToCollection, WithHeadingRow, WithTitle
{
    public function __construct(protected StudentFullImport $parent) {}

    public function title(): string
    {
        return 'enrollments';
    }

    public function headingRow(): int
    {
        return 1;
    }

    public function collection(Collection $rows): void
    {
        foreach ($rows as $row) {
            $studentCode = $row['student_code'] ?? null;
            if (! $studentCode || ! isset($this->parent->studentMap[$studentCode])) {
                continue;
            }

            $course = null;
            if (! empty($row['course_name_ar'])) {
                $course = Course::where('name_ar', $row['course_name_ar'])->first();
            }

            $period = null;
            if (! empty($row['period_name_ar'])) {
                $period = Period::where('name_ar', $row['period_name_ar'])->first();
            }

            // course_id هو NOT NULL في الجدول — تخطّي الصف بدل الانكسار إذا كان المقرر غير موجود
            if (! $course) {
                continue;
            }
            $courseUpdates = [];
            if (! empty($row['course_name_en'])) {
                $courseUpdates['name_en'] = trim((string) $row['course_name_en']);
            }
            if (is_numeric($row['training_hours'] ?? null) && (int) $row['training_hours'] > 0) {
                $courseUpdates['training_hours'] = (int) $row['training_hours'];
            }
            if ($courseUpdates) {
                $course->update($courseUpdates);
            }

            $signatorySetId = $this->parent->resolveSetId($row['signatory_set_name'] ?? null);
            $instructorCode = trim((string) ($row['instructor_signer_code'] ?? ''));
            $instructorId = $instructorCode === '' ? null : CertificateSigner::role('instructor')
                ->where('code', $instructorCode)->value('id');
            if (! $instructorId && preg_match('/^SGN-(\d+)$/', $instructorCode, $match)) {
                $instructorId = CertificateSigner::role('instructor')->whereKey((int) $match[1])->value('id');
            }

            $enrollment = StudentEnrollment::where('student_id', $this->parent->studentMap[$studentCode])
                ->where('course_id', $course?->id)
                ->where('period_id', $period?->id)
                ->first();

            if ($enrollment) {
                // Re-imports can add/fix the signatory mapping without duplicating enrollment.
                $updates = [];
                if ($signatorySetId && $enrollment->signatory_set_id !== $signatorySetId) {
                    $updates['signatory_set_id'] = $signatorySetId;
                }
                if ($instructorId && $enrollment->instructor_signer_id !== $instructorId) {
                    $updates['instructor_signer_id'] = $instructorId;
                }
                if ($updates) {
                    $enrollment->update($updates);
                }
            } else {
                StudentEnrollment::create([
                    'student_id' => $this->parent->studentMap[$studentCode],
                    'course_id' => $course?->id,
                    'period_id' => $period?->id,
                    'signatory_set_id' => $signatorySetId,
                    'instructor_signer_id' => $instructorId,
                    'enrollment_date' => $this->resolveDate($row['enrollment_date'] ?? null, $period),
                    'status' => $row['status'] ?? 'enrolled',
                    'grade' => $row['grade'] ?? null,
                    'is_certificate_eligible' => filter_var($row['is_certificate_eligible'] ?? false, FILTER_VALIDATE_BOOLEAN),
                ]);
            }
        }
    }

    /*
     * enrollment_date عمود NOT NULL — نفضّل قيمة الملف، ثم تاريخ بداية الفترة، ثم اليوم الحالي.
     */
    private function resolveDate(mixed $value, ?Period $period): string
    {
        $parsed = $this->parseDate($value);
        if ($parsed) {
            return $parsed;
        }

        if ($period?->start_date) {
            return $period->start_date->format('Y-m-d');
        }

        return now()->toDateString();
    }

    private function parseDate(mixed $value): ?string
    {
        if ($value === null || $value === '' || $value === 0 || $value === '0') {
            return null;
        }

        if ($value instanceof \DateTimeInterface) {
            return $value->format('Y-m-d');
        }

        if (is_numeric($value)) {
            $num = (float) $value;
            if ($num > 30000 && $num < 60000) {
                return Carbon::create(1899, 12, 30)->addDays(floor($num))->format('Y-m-d');
            }

            return null;
        }

        try {
            $parsed = Carbon::parse(trim((string) $value));

            return $parsed->isValid() ? $parsed->format('Y-m-d') : null;
        } catch (\Exception $e) {
            return null;
        }
    }
}
