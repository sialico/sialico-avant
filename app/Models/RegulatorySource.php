<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class RegulatorySource extends Model
{
    protected $table = 'regulatory_sources';

    protected $fillable = [
        'country_id','region','authority','program','source_type','title','summary','url','language',
        'scope_level','state_code','last_checked_at','tags','is_active','api_endpoint'
    ];

    protected $casts = [
        'last_checked_at' => 'date',
        'tags' => 'array',
        'is_active' => 'boolean',
    ];

    public function country(): BelongsTo
    {
        return $this->belongsTo(Country::class);
    }

    public function updates(): HasMany
    {
        return $this->hasMany(RegulationUpdate::class, 'regulatory_source_id');
    }
}
