<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Organization extends Model
{
    protected $fillable = ['name', 'slug', 'timezone'];

    public function brands(): HasMany
    {
        return $this->hasMany(Brand::class);
    }
}