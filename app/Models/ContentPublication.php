<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ContentPublication extends Model
{
    public const PUBLISH_STATUSES = [
        'draft' => 'Draft',
        'scheduled' => 'Scheduled',
        'published' => 'Published',
        'failed' => 'Failed',
    ];

    protected $fillable = [
        'platform',
        'social_account_id',
        'scheduled_at',
        'publish_status',
        'caption',
        'hashtags',
        'cta',
    ];

    protected function casts(): array
    {
        return [
            'hashtags' => 'array',
            'scheduled_at' => 'datetime',
        ];
    }

    public function scopeForOrganization(Builder $query, int $organizationId): Builder
    {
        return $query->whereHas('content.brand', fn ($brand) => $brand->where('organization_id', $organizationId));
    }

    public function content(): BelongsTo
    {
        return $this->belongsTo(Content::class);
    }

    public function socialAccount(): BelongsTo
    {
        return $this->belongsTo(SocialAccount::class);
    }
}
