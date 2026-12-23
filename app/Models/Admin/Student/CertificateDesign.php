<?php

namespace App\Models\Admin\Student;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CertificateDesign extends Model
{
    protected $table = 'certificate_designs';

    protected $fillable = [
        'name', 'language', 'engine', 'course_id', 'template_image', 'fields_config', 'signatures_config', 'font_family', 'year',
    ];

    protected function casts(): array
    {
        return [
            'fields_config' => 'array',
            'signatures_config' => 'array',
            'year' => 'integer',
        ];
    }

    public function course(): BelongsTo
    {
        return $this->belongsTo(Course::class);
    }

    public function certificates(): HasMany
    {
        return $this->hasMany(Certificate::class, 'design_id');
    }

    public function resolvedTemplateImage(): ?string
    {
        return $this->template_image ?: CertificateSetting::current()->default_template_image;
    }

    public function isUnified(): bool
    {
        return $this->engine === 'unified';
    }
}
