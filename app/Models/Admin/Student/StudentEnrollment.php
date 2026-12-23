<?php

namespace App\Models\Admin\Student;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class StudentEnrollment extends Model
{
    protected $table = 'student_enrollments';

    protected $fillable = [
        'student_id', 'course_id', 'period_id', 'signatory_set_id', 'instructor_signer_id',
        'enrollment_date', 'status', 'grade', 'is_certificate_eligible',
    ];

    protected function casts(): array
    {
        return [
            'enrollment_date' => 'date',
            'grade' => 'decimal:2',
            'is_certificate_eligible' => 'boolean',
        ];
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    public function course(): BelongsTo
    {
        return $this->belongsTo(Course::class);
    }

    public function period(): BelongsTo
    {
        return $this->belongsTo(Period::class);
    }

    public function signatorySet(): BelongsTo
    {
        return $this->belongsTo(CertificateSignatorySet::class, 'signatory_set_id');
    }

    public function instructorSigner(): BelongsTo
    {
        return $this->belongsTo(CertificateSigner::class, 'instructor_signer_id');
    }

    public function grades(): HasMany
    {
        return $this->hasMany(StudentSubjectGrade::class, 'student_enrollment_id');
    }
}
