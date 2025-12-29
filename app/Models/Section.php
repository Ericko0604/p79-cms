<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;

class Section extends Model
{
    use HasFactory;

    protected $fillable = [
        'page_id',
        'section_type_id',
        'title',
        'content',
        'settings',
        'sort_order',
        'is_active'
    ];

    protected $casts = [
        'content' => 'array',
        'settings' => 'array',
        'is_active' => 'boolean'
    ];

    // Relationships
    public function page(): BelongsTo
    {
        return $this->belongsTo(Page::class);
    }

    public function sectionType(): BelongsTo
    {
        return $this->belongsTo(SectionType::class);
    }

    public function versions(): MorphMany
    {
        return $this->morphMany(ContentVersion::class, 'versionable');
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

    public function scopeForPage($query, $pageId)
    {
        return $query->where('page_id', $pageId);
    }

    // Accessors
    public function getTypeAttribute(): string
    {
        return $this->sectionType ? $this->sectionType->slug : '';
    }

    public function getIsPublishedAttribute(): bool
    {
        return $this->page && $this->page->is_published;
    }

    // Methods
    public function createVersion(string $description = null): ContentVersion
    {
        $latestVersion = $this->versions()->latest('version_number')->first();
        $nextVersionNumber = $latestVersion ? $latestVersion->version_number + 1 : 1;

        return $this->versions()->create([
            'version_number' => $nextVersionNumber,
            'content_snapshot' => $this->content,
            'settings_snapshot' => $this->settings,
            'created_by' => auth()->id(),
            'change_description' => $description,
            'created_at' => now()
        ]);
    }

    public function restoreVersion(int $versionNumber): bool
    {
        $version = $this->versions()->where('version_number', $versionNumber)->first();

        if (!$version) {
            return false;
        }

        // Create backup of current state
        $this->createVersion("Before restoring to version {$versionNumber}");

        // Restore from version
        return $this->update([
            'content' => $version->content_snapshot,
            'settings' => $version->settings_snapshot ?? []
        ]);
    }

    public function getLatestVersion(): ?ContentVersion
    {
        return $this->versions()->latest('version_number')->first();
    }

    public function validateContent(): array
    {
        $errors = [];

        if (!$this->sectionType) {
            $errors[] = 'Section type is required';
            return $errors;
        }

        $fields = $this->sectionType->fields;

        foreach ($fields as $field) {
            $fieldName = $field['name'];
            $value = $this->content[$fieldName] ?? null;

            // Check required fields
            if (($field['required'] ?? false) && empty($value)) {
                $errors[] = "Field '{$fieldName}' is required";
                continue;
            }

            // Validate field type
            if (!$this->sectionType->validateField($fieldName, $value)) {
                $errors[] = "Field '{$fieldName}' has invalid value";
            }
        }

        return $errors;
    }

    public function render(): string
    {
        // This would render the section based on its type and content
        // For now, return basic HTML
        $content = $this->content ?? [];

        switch ($this->type) {
            case 'hero':
                return $this->renderHero($content);
            case 'features':
                return $this->renderFeatures($content);
            case 'about':
                return $this->renderAbout($content);
            case 'services':
                return $this->renderServices($content);
            case 'testimonials':
                return $this->renderTestimonials($content);
            case 'contact':
                return $this->renderContact($content);
            default:
                return '<div class="section">' . ($this->title ?? 'Untitled Section') . '</div>';
        }
    }

    private function renderHero(array $content): string
    {
        return '<section class="hero">' .
               '<h1>' . ($content['title'] ?? '') . '</h1>' .
               '<p>' . ($content['subtitle'] ?? '') . '</p>' .
               '</section>';
    }

    private function renderFeatures(array $content): string
    {
        return '<section class="features">' .
               '<h2>' . ($content['title'] ?? '') . '</h2>' .
               '<div class="features-grid">' .
               implode('', array_map(fn($feature) =>
                   '<div class="feature">' .
                   '<h3>' . ($feature['title'] ?? '') . '</h3>' .
                   '<p>' . ($feature['description'] ?? '') . '</p>' .
                   '</div>', $content['features'] ?? [])) .
               '</div></section>';
    }

    private function renderAbout(array $content): string
    {
        return '<section class="about">' .
               '<h2>' . ($content['title'] ?? '') . '</h2>' .
               '<p>' . ($content['description'] ?? '') . '</p>' .
               '</section>';
    }

    private function renderServices(array $content): string
    {
        return '<section class="services">' .
               '<h2>' . ($content['title'] ?? '') . '</h2>' .
               '<div class="services-grid">' .
               implode('', array_map(fn($service) =>
                   '<div class="service">' .
                   '<h3>' . ($service['title'] ?? '') . '</h3>' .
                   '<p>' . ($service['description'] ?? '') . '</p>' .
                   '</div>', $content['services'] ?? [])) .
               '</div></section>';
    }

    private function renderTestimonials(array $content): string
    {
        return '<section class="testimonials">' .
               '<h2>' . ($content['title'] ?? '') . '</h2>' .
               '<div class="testimonials-grid">' .
               implode('', array_map(fn($testimonial) =>
                   '<div class="testimonial">' .
                   '<p>"' . ($testimonial['content'] ?? '') . '"</p>' .
                   '<cite>' . ($testimonial['author'] ?? '') . '</cite>' .
                   '</div>', $content['testimonials'] ?? [])) .
               '</div></section>';
    }

    private function renderContact(array $content): string
    {
        return '<section class="contact">' .
               '<h2>' . ($content['title'] ?? '') . '</h2>' .
               '<p>' . ($content['description'] ?? '') . '</p>' .
               '<a href="' . ($content['wa_link'] ?? '#') . '" class="wa-button">Hubungi via WhatsApp</a>' .
               '</section>';
    }
}
