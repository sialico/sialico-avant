<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class RegulationUpdate extends Model
{
    use HasFactory;

    protected $fillable = [
        'regulatory_source_id',
        'country_id',
        'authority',
        'title',
        'summary',
        'url',
        'language',
        'published_at',
        'hash',
        'status',
        'topic_tags',
        'regulation_type',
        'product_category',
        'additives',
    ];

    protected $casts = [
        'published_at' => 'datetime',
        'topic_tags' => 'array',
        'additives' => 'array',
    ];

    public function source()
    {
        return $this->belongsTo(RegulatorySource::class, 'regulatory_source_id');
    }
}
