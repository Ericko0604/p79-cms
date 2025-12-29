<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SystemLog extends Model
{
    use HasFactory;

    public $timestamps = false;

    protected $fillable = [
        'action',
        'model_type',
        'model_id',
        'user_id',
        'user_type',
        'old_values',
        'new_values',
        'description',
        'ip_address',
        'user_agent',
        'metadata',
        'created_at'
    ];

    protected $casts = [
        'old_values' => 'array',
        'new_values' => 'array',
        'metadata' => 'array',
        'created_at' => 'datetime'
    ];

    // Relationships
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    // Scopes
    public function scopeRecent($query, int $days = 7)
    {
        return $query->where('created_at', '>=', now()->subDays($days));
    }

    public function scopeByAction($query, string $action)
    {
        return $query->where('action', $action);
    }

    public function scopeByUser($query, $userId)
    {
        return $query->where('user_id', $userId);
    }

    public function scopeByModel($query, string $modelType, $modelId = null)
    {
        $query->where('model_type', $modelType);

        if ($modelId) {
            $query->where('model_id', $modelId);
        }

        return $query;
    }

    // Static methods for logging
    public static function log(string $action, string $description = null, array $metadata = []): self
    {
        return static::create([
            'action' => $action,
            'user_id' => auth()->id(),
            'user_type' => auth()->check() ? 'user' : 'system',
            'description' => $description,
            'ip_address' => request()->ip(),
            'user_agent' => request()->userAgent(),
            'metadata' => $metadata,
            'created_at' => now()
        ]);
    }

    public static function logModelChange(Model $model, string $action, array $oldValues = null, array $newValues = null, string $description = null): self
    {
        return static::create([
            'action' => $action,
            'model_type' => get_class($model),
            'model_id' => $model->getKey(),
            'user_id' => auth()->id(),
            'user_type' => auth()->check() ? 'user' : 'system',
            'old_values' => $oldValues,
            'new_values' => $newValues,
            'description' => $description,
            'ip_address' => request()->ip(),
            'user_agent' => request()->userAgent(),
            'created_at' => now()
        ]);
    }

    // Accessors
    public function getModelNameAttribute(): string
    {
        return class_basename($this->model_type);
    }

    public function getActionLabelAttribute(): string
    {
        return match($this->action) {
            'create' => 'Created',
            'update' => 'Updated',
            'delete' => 'Deleted',
            'login' => 'Logged In',
            'logout' => 'Logged Out',
            'publish' => 'Published',
            'unpublish' => 'Unpublished',
            'restore' => 'Restored',
            default => ucfirst($this->action)
        };
    }

    public function getUserNameAttribute(): string
    {
        return $this->user ? $this->user->name : 'System';
    }
}
