<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Content extends Model
{
    public const STATUSES = ['idea' => 'Idea', 'draft' => 'Draft', 'archived' => 'Archived'];

    protected $fillable = ['title', 'topic', 'product', 'objective', 'pillar', 'language', 'tone', 'status', 'hook', 'caption', 'hashtags', 'cta', 'image_prompt', 'video_script'];

    protected function casts(): array
    {
        return ['hashtags' => 'array'];
    }

    public function scopeForOrganization(Builder $query, int $organizationId): Builder
    {
        return $query->whereHas('brand', fn ($brand) => $brand->where('organization_id', $organizationId));
    }

    public function brand(): BelongsTo
    {
        return $this->belongsTo(Brand::class);
    }

    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'owner_id');
    }

    public function publications(): HasMany
    {
        return $this->hasMany(ContentPublication::class);
    }

    public function media(): BelongsToMany
    {
        return $this->belongsToMany(MediaAsset::class, 'content_media')->withPivot('sort_order')->withTimestamps()->orderByPivot('sort_order');
    }
}