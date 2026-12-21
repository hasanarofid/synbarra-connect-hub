<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SocialAccount extends Model
{
    public const PLATFORMS = [
        'instagram' => 'Instagram', 'facebook' => 'Facebook Page', 'threads' => 'Threads',
        'linkedin' => 'LinkedIn Company Page', 'tiktok' => 'TikTok', 'youtube' => 'YouTube',
    ];

    protected $fillable = ['brand_id', 'platform', 'account_name', 'handle', 'profile_url', 'is_active'];

    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }

    public function brand(): BelongsTo
    {
        return $this->belongsTo(Brand::class);
    }
}