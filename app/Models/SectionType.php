<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SectionType extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'slug',
        'icon',
        'description',
        'fields_config',
        'preview_template',
        'is_active',
        'sort_order'
    ];

    protected $casts = [
        'fields_config' => 'array',
        'is_active' => 'boolean'
    ];

    // Relationships
    public function sections(): HasMany
    {
        return $this->hasMany(Section::class);
    }

    // Scopes
    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    public function scopeOrdered($query)
    {
        return $query->orderBy('sort_order');
    }

    // Accessors
    public function getFieldsAttribute(): array
    {
        return $this->fields_config ?? [];
    }

    // Methods
    public function getField(string $fieldName): ?array
    {
        return collect($this->fields)->firstWhere('name', $fieldName);
    }

    public function validateField(string $fieldName, $value): bool
    {
        $field = $this->getField($fieldName);

        if (!$field) {
            return false;
        }

        // Basic validation based on field type
        switch ($field['type'] ?? null) {
            case 'text':
            case 'textarea':
                return is_string($value);
            case 'number':
                return is_numeric($value);
            case 'email':
                return filter_var($value, FILTER_VALIDATE_EMAIL) !== false;
            case 'url':
                return filter_var($value, FILTER_VALIDATE_URL) !== false;
            case 'image':
                return is_string($value) && !empty($value);
            case 'boolean':
                return is_bool($value);
            default:
                return true;
        }
    }
}
