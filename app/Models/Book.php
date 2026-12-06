<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

use Illuminate\Support\Facades\Storage;

class Book extends Model
{
    use HasFactory;

    protected $fillable = [
        'title',
        'slug',
        'description',
        'edition',
        'pages_count',
        'dimensions',
        'publisher',
        'published_at',
        'cover_path',
        'pdf_path',
        'views_count',
        'downloads_count',
    ];

    protected $casts = [
        'published_at' => 'date',
        'pages_count' => 'integer',
        'views_count' => 'integer',
        'downloads_count' => 'integer',
    ];

    /**
     * Get the public storage URL for the book PDF file.
     */
    public function getPdfUrlAttribute(): string
    {
        if (!$this->pdf_path) {
            return '';
        }

        return asset('storage/' . $this->pdf_path);
    }

    public function availableTranslations(): array
    {
        return array_filter($this->translationEntries(), fn (array $translation) => $translation['file'] && is_file($translation['file']));
    }

    public function translationEntries(): array
    {
        $entries = array_map(
            fn (array $entry) => $entry + ['file' => resource_path($entry['pdf'])],
            config('book_translations.books', [])[$this->slug] ?? [],
        );

        foreach ($this->translations as $translation) {
            $entries[$translation->locale] = [
                'language' => $translation->language,
                'title' => $translation->title,
                'translator' => $translation->translator,
                'file' => $translation->pdf_path
                    ? Storage::disk('public')->path($translation->pdf_path)
                    : ($entries[$translation->locale]['file'] ?? null),
            ];
        }

        return $entries;
    }

    public function translations(): HasMany
    {
        return $this->hasMany(BookTranslation::class);
    }

    /**
     * Get the messages sent to the author for this book.
     */
    public function messages(): HasMany
    {
        return $this->hasMany(BookMessage::class);
    }
}
