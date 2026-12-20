<?php

namespace App\Models\Admin;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ProjectStructureVersion extends Model
{
    public const STATUSES = ['draft', 'published', 'archived'];

    protected $fillable = [
        'uuid', 'structure_id', 'version_number', 'status', 'editor_type', 'effective_from',
        'change_notes', 'suggested_locations', 'design_config', 'canvas_data', 'created_by', 'published_by', 'published_at',
    ];

    protected function casts(): array
    {
        return ['effective_from' => 'date', 'published_at' => 'datetime', 'suggested_locations' => 'array', 'design_config' => 'array', 'canvas_data' => 'array'];
    }

    public function structure(): BelongsTo
    {
        return $this->belongsTo(ProjectStructure::class, 'structure_id');
    }

    public function nodes(): HasMany
    {
        return $this->hasMany(ProjectStructureNode::class, 'version_id')
            ->orderBy('sort_order')->orderBy('id');
    }

    public function rootNodes(): HasMany
    {
        return $this->nodes()->whereNull('parent_id');
    }

    public function centers(): BelongsToMany
    {
        return $this->belongsToMany(Center::class, 'project_structure_version_center', 'version_id', 'center_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
