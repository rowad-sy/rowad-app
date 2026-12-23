<?php

namespace App\Models\Admin\Student;

use Illuminate\Database\Eloquent\Model;

class CertificateSetting extends Model
{
    protected $fillable = ['default_template_image'];

    public static function current(): self
    {
        return static::firstOrCreate([]);
    }
}
