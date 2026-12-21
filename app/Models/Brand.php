<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Brand extends Model
{
    protected $fillable = ['name', 'slug', 'description', 'website', 'logo_path', 'colors', 'tone_of_voice', 'target_audience', 'content_pillars', 'default_hashtags', 'default_cta'];

    protected $hidden = ['logo_path'];

    protected function casts(): array
    {
        return ['colors' => 'array', 'content_pillars' => 'array', 'default_hashtags' => 'array'];
    }

    public function socialAccounts(): HasMany
    {
        return $this->hasMany(SocialAccount::class);
    }

    public function contents(): HasMany
    {
        return $this->hasMany(Content::class);
    }

    public function mediaAssets(): HasMany
    {
        return $this->hasMany(MediaAsset::class);
    }
}