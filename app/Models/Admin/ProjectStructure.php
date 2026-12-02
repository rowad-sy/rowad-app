<?php

namespace App\Models\Admin;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ProjectStructure extends Model
{
    protected $fillable = ['uuid', 'project_id', 'name', 'description', 'created_by'];

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function versions(): HasMany
    {
        return $this->hasMany(ProjectStructureVersion::class, 'structure_id')->orderByDesc('version_number');
    }

    public function latestVersion(): ?ProjectStructureVersion
    {
        return $this->versions()->first();
    }

    public function publishedVersion(): ?ProjectStructureVersion
    {
        return $this->versions()->where('status', 'published')->first();
    }
}
