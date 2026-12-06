<?php

namespace App\Livewire;

use App\Models\Book;
use Illuminate\Support\Facades\Storage;
use Livewire\Attributes\Locked;
use Livewire\Component;

class BookShow extends Component
{
    public Book $book;

    #[Locked]
    public ?string $readingLanguage = null;

    public function mount(string $slug): void
    {
        $this->book = Book::where('slug', $slug)->firstOrFail();
        $language = request()->query('lang');
        if (is_string($language) && isset($this->book->availableTranslations()[$language])) {
            $this->readingLanguage = $language;
        }
        $this->book->increment('views_count');
        $this->book->refresh();
    }

    public function render()
    {
        $cleanDescription = $this->book->description 
            ? \Illuminate\Support\Str::limit(trim(preg_replace('/\s+/', ' ', strip_tags($this->book->description))), 160)
            : 'تصفح وقراءة وتحميل كتاب ' . $this->book->title . ' مباشرة من مكتبة فايز بن سعيد الزهراني.';

        $coverUrl = $this->book->cover_path 
            ? asset('storage/' . $this->book->cover_path) 
            : asset('images/hero-logo.png');

        $translations = $this->book->availableTranslations();

        return view('livewire.book-show', [
            'cleanDescription' => $cleanDescription,
            'coverUrl' => $coverUrl,
            'hasPdf' => $this->book->pdf_path && Storage::disk('public')->exists($this->book->pdf_path),
            'translations' => $translations,
            'selectedTranslation' => $translations[$this->readingLanguage] ?? null,
        ])
            ->layout('components.layouts.app', [
                'title' => $this->book->title . ' - مكتبة فايز بن سعيد الزهراني',
                'description' => $cleanDescription,
                'meta_description' => $cleanDescription,
                'og_title' => $this->book->title . ' - مكتبة فايز بن سعيد الزهراني',
                'og_description' => $cleanDescription,
                'og_image' => $coverUrl,
                'og_type' => 'book',
                'canonical_url' => request()->url(),
            ])
            ->title($this->book->title . ' - مكتبة فايز بن سعيد الزهراني');
    }
}
