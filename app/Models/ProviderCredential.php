<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ProviderCredential extends Model
{
    public const PROVIDERS = [
        'facebook' => ['name' => 'Meta / Facebook Page', 'type' => 'oauth', 'portal' => 'https://developers.facebook.com/apps/', 'id_label' => 'Meta App ID'],
        'instagram' => ['name' => 'Instagram Login', 'type' => 'oauth', 'portal' => 'https://developers.facebook.com/apps/', 'id_label' => 'Instagram App ID'],
        'threads' => ['name' => 'Threads', 'type' => 'oauth', 'portal' => 'https://developers.facebook.com/apps/', 'id_label' => 'Threads App ID'],
        'youtube' => ['name' => 'Google / YouTube', 'type' => 'oauth', 'portal' => 'https://console.cloud.google.com/', 'id_label' => 'OAuth Client ID'],
        'linkedin' => ['name' => 'LinkedIn Company Page', 'type' => 'oauth', 'portal' => 'https://www.linkedin.com/developers/apps', 'id_label' => 'Client ID'],
        'tiktok' => ['name' => 'TikTok', 'type' => 'oauth', 'portal' => 'https://developers.tiktok.com/', 'id_label' => 'Client Key'],
        'gemini' => ['name' => 'Google Gemini', 'type' => 'ai', 'portal' => 'https://aistudio.google.com/apikey'],
        'openai' => ['name' => 'OpenAI', 'type' => 'ai', 'portal' => 'https://platform.openai.com/api-keys'],
    ];

    protected $fillable = ['client_id', 'client_secret', 'api_key', 'model'];

    protected $hidden = ['client_secret', 'api_key'];

    protected function casts(): array
    {
        return ['client_secret' => 'encrypted', 'api_key' => 'encrypted'];
    }
}