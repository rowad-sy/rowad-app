<?php

namespace App\Models\Admin\Student;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Certificate extends Model
{
    protected $table = 'certificates';

    protected $fillable = [
        'certificate_number', 'language', 'design_id', 'student_id', 'enrollment_id', 'signatory_set_id',
        'barcode_hash', 'issue_date', 'is_verified', 'verified_at', 'cancelled_at', 'snapshot',
    ];

    protected function casts(): array
    {
        return [
            'issue_date' => 'date',
            'is_verified' => 'boolean',
            'verified_at' => 'datetime',
            'cancelled_at' => 'datetime',
            'snapshot' => 'array',
        ];
    }

    public function design(): BelongsTo
    {
        return $this->belongsTo(CertificateDesign::class, 'design_id');
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    public function enrollment(): BelongsTo
    {
        return $this->belongsTo(StudentEnrollment::class, 'enrollment_id');
    }

    public function signatorySet(): BelongsTo
    {
        return $this->belongsTo(CertificateSignatorySet::class, 'signatory_set_id');
    }

    /*
     * اسم المقرر للعرض: تسجيل الشهادة ← مجموعة توقيعها ← مقرر التصميم،
     * وإن لم يوجد أي سياق والتسجيل الوحيد للطالب معروف نستخدمه.
     */
    public function resolvedCourseName(): ?string
    {
        $name = $this->snapshot['course_name_ar'] ?? $this->snapshot['course_name'] ?? $this->enrollment?->course?->name_ar
            ?? $this->signatorySet?->course?->name_ar
            ?? $this->design?->course?->name_ar;

        if ($name) {
            return $name;
        }

        if (! $this->enrollment_id && ! $this->signatory_set_id && ! $this->design?->course_id) {
            $enrollment = $this->student?->enrollments()->get();
            if ($enrollment->count() === 1) {
                return $enrollment->first()?->course?->name_ar;
            }
        }

        return null;
    }

    public function snapshotValue(string $key, mixed $fallback = null): mixed
    {
        $snapshot = $this->snapshot;

        return is_array($snapshot) && array_key_exists($key, $snapshot)
            ? $snapshot[$key]
            : $fallback;
    }

    public function studentName(): string
    {
        return $this->snapshotValue('student_name_ar', $this->snapshotValue('student_name', trim(($this->student?->first_name_ar ?? '').' '.($this->student?->last_name_ar ?? ''))));
    }

    public function outputLanguages(): array
    {
        $languages = $this->snapshotValue('output_languages');
        if (is_array($languages) && $languages !== []) {
            return array_values(array_intersect(['ar', 'en'], $languages));
        }

        return [$this->language === 'en' ? 'en' : 'ar'];
    }

    public function localizedSnapshotValue(string $key, string $language, mixed $fallback = null): mixed
    {
        return $this->snapshotValue("{$key}_{$language}", $this->snapshotValue($key, $fallback));
    }

    public function signerName(string $role): string
    {
        return $this->snapshotValue("{$role}_name_ar", $this->snapshotValue("{$role}_name", $this->signatorySet?->signerFor($role)?->name_ar ?? ''));
    }

    public function signaturePath(string $role): string
    {
        return (string) ($this->snapshotValue("{$role}_signature_path", $this->signatorySet?->signerFor($role)?->signature_path ?? '') ?? '');
    }
}
