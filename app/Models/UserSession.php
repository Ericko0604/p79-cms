<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class UserSession extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'session_id',
        'ip_address',
        'user_agent',
        'last_activity',
        'device_info',
        'expires_at'
    ];

    protected $casts = [
        'last_activity' => 'datetime',
        'expires_at' => 'datetime',
        'device_info' => 'array'
    ];

    // Relationships
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    // Scopes
    public function scopeActive($query)
    {
        return $query->where('expires_at', '>', now());
    }

    public function scopeExpired($query)
    {
        return $query->where('expires_at', '<=', now());
    }

    public function scopeForUser($query, $userId)
    {
        return $query->where('user_id', $userId);
    }

    // Accessors
    public function getIsActiveAttribute(): bool
    {
        return $this->expires_at->isFuture();
    }

    public function getDeviceTypeAttribute(): string
    {
        $deviceInfo = $this->device_info ?? [];

        if (str_contains($this->user_agent ?? '', 'Mobile')) {
            return 'Mobile';
        } elseif (str_contains($this->user_agent ?? '', 'Tablet')) {
            return 'Tablet';
        } else {
            return 'Desktop';
        }
    }

    public function getBrowserAttribute(): string
    {
        $userAgent = $this->user_agent ?? '';

        if (str_contains($userAgent, 'Chrome')) {
            return 'Chrome';
        } elseif (str_contains($userAgent, 'Firefox')) {
            return 'Firefox';
        } elseif (str_contains($userAgent, 'Safari')) {
            return 'Safari';
        } elseif (str_contains($userAgent, 'Edge')) {
            return 'Edge';
        } else {
            return 'Unknown';
        }
    }

    // Methods
    public function extend(int $minutes = 120): void
    {
        $this->update([
            'expires_at' => now()->addMinutes($minutes),
            'last_activity' => now()
        ]);
    }

    public function invalidate(): void
    {
        $this->update(['expires_at' => now()]);
    }
}
