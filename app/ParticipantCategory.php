<?php

namespace Masso;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Catálogo de categorías de participante (Asistente, Speaker, Staff, etc.).
 */
class ParticipantCategory extends Model
{
    use SoftDeletes;

    public const DEFAULT_SLUG = 'asistente';
    public const DEFAULT_NAME = 'Asistente';

    protected $table = 'participant_categories';
    protected $primaryKey = 'id';

    protected $fillable = [
        'name',
        'slug',
        'description',
        'consumes_capacity_default',
        'is_active',
        'is_system',
        'position',
    ];

    protected $casts = [
        'consumes_capacity_default' => 'boolean',
        'is_active' => 'boolean',
        'is_system' => 'boolean',
        'position' => 'integer',
    ];

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    public function scopeOrdered($query)
    {
        return $query->orderBy('position')->orderBy('id');
    }

    public function enrolls()
    {
        return $this->hasMany(EventEnroll::class, 'participant_category_id', 'id');
    }
}
