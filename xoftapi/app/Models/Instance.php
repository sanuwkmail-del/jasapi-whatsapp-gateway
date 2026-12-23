<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class Instance extends Model
{
    protected $fillable = [
        'instance_code',
        'name',
        'api_token',
        'status',
        'phone_number',
        'webhook_url',
        'daily_limit',
    ];

    public function messageLogs(): HasMany
    {
        return $this->hasMany(MessageLog::class)->latest();
    }

    public function incomingMessages(): HasMany
    {
        return $this->hasMany(IncomingMessage::class)->latest();
    }

    /**
     * Generate a unique 10-digit instance code similar to gateway consoles.
     */
    public static function generateInstanceCode(): string
    {
        do {
            $code = '7100' . str_pad((string) random_int(100000, 999999), 6, '0', STR_PAD_LEFT);
        } while (static::where('instance_code', $code)->exists());

        return $code;
    }

    public static function generateApiToken(): string
    {
        return bin2hex(random_bytes(24));
    }

    public function sentTodayCount(): int
    {
        return $this->messageLogs()
            ->whereDate('created_at', today())
            ->whereIn('status', ['queued', 'sent'])
            ->count();
    }
}
