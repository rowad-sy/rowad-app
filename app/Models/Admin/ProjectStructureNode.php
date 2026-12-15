<?php

namespace App\Models\Admin;

use App\Models\Admin\Hr\JobPosition;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ProjectStructureNode extends Model
{
    public const TYPES = [
        'position' => 'منصب وظيفي',
        'group' => 'قسم أو مجموعة',
        'external' => 'جهة خارجية',
        'note' => 'ملاحظة تنظيمية',
    ];

    protected $fillable = [
        'uuid', 'version_id', 'parent_id', 'job_position_id', 'node_key', 'type',
        'title', 'required_count', 'sort_order', 'display_column', 'display_order', 'visual_config', 'notes', 'external_entity',
    ];

    protected function casts(): array
    {
        return ['visual_config' => 'array'];
    }

    public function version(): BelongsTo
    {
        return $this->belongsTo(ProjectStructureVersion::class, 'version_id');
    }

    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    public function children(): HasMany
    {
        return $this->hasMany(self::class, 'parent_id')->orderBy('sort_order')->orderBy('id');
    }

    public function jobPosition(): BelongsTo
    {
        return $this->belongsTo(JobPosition::class);
    }
}
