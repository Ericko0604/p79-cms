<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class ContentVersion extends Model
{
    use HasFactory;

    public $timestamps = false;

    protected $fillable = [
        'versionable_type',
        'versionable_id',
        'version_number',
        'content_snapshot',
        'settings_snapshot',
        'created_by',
        'change_description',
        'created_at'
    ];

    protected $casts = [
        'content_snapshot' => 'array',
        'settings_snapshot' => 'array',
        'created_at' => 'datetime'
    ];

    // Relationships
    public function versionable(): MorphTo
    {
        return $this->morphTo();
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    // Scopes
    public function scopeLatest($query)
    {
        return $query->orderBy('version_number', 'desc');
    }

    public function scopeForModel($query, Model $model)
    {
        return $query->where('versionable_type', get_class($model))
                    ->where('versionable_id', $model->getKey());
    }

    // Accessors
    public function getChangesAttribute(): array
    {
        // This would compare with previous version
        // For now, return empty array
        return [];
    }

    public function getFormattedCreatedAtAttribute(): string
    {
        return $this->created_at->format('d M Y H:i');
    }

    public function getCreatorNameAttribute(): string
    {
        return $this->creator ? $this->creator->name : 'System';
    }

    // Methods
    public function restore(): bool
    {
        if (!$this->versionable) {
            return false;
        }

        // Create current backup before restoring
        $this->versionable->createVersion("Restored to version {$this->version_number}");

        // Restore content and settings
        $updateData = ['content' => $this->content_snapshot];

        if ($this->settings_snapshot) {
            $updateData['settings'] = $this->settings_snapshot;
        }

        return $this->versionable->update($updateData);
    }

    public function compareWith(ContentVersion $otherVersion): array
    {
        // Compare content snapshots and return differences
        $current = $this->content_snapshot ?? [];
        $other = $otherVersion->content_snapshot ?? [];

        $changes = [];

        // Find added/changed fields
        foreach ($current as $key => $value) {
            if (!isset($other[$key])) {
                $changes['added'][$key] = $value;
            } elseif ($other[$key] !== $value) {
                $changes['changed'][$key] = [
                    'from' => $other[$key],
                    'to' => $value
                ];
            }
        }

        // Find removed fields
        foreach ($other as $key => $value) {
            if (!isset($current[$key])) {
                $changes['removed'][$key] = $value;
            }
        }

        return $changes;
    }
}
