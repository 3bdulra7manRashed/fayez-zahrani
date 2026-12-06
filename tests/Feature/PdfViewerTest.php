<?php

namespace Tests\Feature;

use App\Livewire\BookShow;
use App\Livewire\DownloadButton;
use App\Models\Book;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class PdfViewerTest extends TestCase
{
    use RefreshDatabase;

    public function test_pdf_url_attribute_returns_correct_asset_url_when_path_is_set(): void
    {
        $book = Book::factory()->create([
            'pdf_path' => 'books/sample.pdf',
        ]);

        $this->assertStringContainsString('storage/books/sample.pdf', $book->pdf_url);
    }

    public function test_pdf_url_attribute_returns_empty_string_when_path_is_null(): void
    {
        $book = Book::factory()->create([
            'pdf_path' => null,
        ]);

        $this->assertEquals('', $book->pdf_url);
    }

    public function test_book_show_page_renders_pdf_viewer_when_pdf_exists(): void
    {
        Storage::fake('public')->put('books/test.pdf', '%PDF-1.4');
        $book = Book::factory()->create([
            'title' => 'كتاب اختبار المعاينة',
            'slug' => 'test-pdf-view',
            'pdf_path' => 'books/test.pdf',
        ]);

        $this->get(route('book.show', $book->slug))
            ->assertStatus(200)
            ->assertSee('تصفح الكتاب مباشرة', false)
            ->assertSee('data-book-reader="' . route('books.stream', $book->id, absolute: false) . '"', false)
            ->assertSee('data-reader-viewport', false)
            ->assertSee('href="' . route('books.stream', $book->id, absolute: false) . '"', false)
            ->assertSee('href="' . route('books.download', $book->id, absolute: false) . '"', false)
            ->assertDontSee('docs.google.com/viewer');
    }

    public function test_book_show_page_renders_fallback_when_no_pdf(): void
    {
        $book = Book::factory()->create([
            'title' => 'كتاب بدون ملف',
            'slug' => 'book-without-pdf',
            'pdf_path' => null,
        ]);

        Livewire::test(BookShow::class, ['slug' => $book->slug])
            ->assertSee('ملف الـ PDF غير متاح حالياً');
    }

    public function test_indonesian_translation_is_available_in_the_existing_book_reader(): void
    {
        Storage::fake('public')->put('books/arabic.pdf', '%PDF-1.4');
        $book = Book::factory()->create([
            'slug' => 'almtny-swrh-alfth',
            'title' => 'علمتني سورة الفتح',
            'pdf_path' => 'books/arabic.pdf',
        ]);

        $this->get(route('book.show', $book->slug))
            ->assertOk()
            ->assertSee('ترجمات الكتاب')
            ->assertSee('Surah Al Fath Mengajarkanku')
            ->assertSee('Faisal Reza Saputra')
            ->assertSee('data-book-reader="' . route('books.stream', $book, absolute: false) . '"', false);

        $this->get(route('book.show', ['slug' => $book->slug, 'lang' => 'id']))
            ->assertOk()
            ->assertSee('قراءة النسخة العربية')
            ->assertSee('data-book-reader="' . route('books.stream', ['book' => $book, 'lang' => 'id'], absolute: false) . '"', false);
    }

    public function test_translation_can_be_streamed_in_ranges_and_downloaded(): void
    {
        $book = Book::factory()->create(['slug' => 'allmtni_alft7', 'pdf_path' => null]);
        $parameters = ['book' => $book, 'lang' => 'id'];
        $file = resource_path('book-translations/surah-al-fath-mengajarkanku.pdf');

        $this->get(route('books.stream', $parameters), ['Range' => 'bytes=0-7'])
            ->assertStatus(206)
            ->assertHeader('Content-Type', 'application/pdf')
            ->assertHeader('Content-Range', 'bytes 0-7/' . filesize($file));

        $this->get(route('books.download', $parameters))
            ->assertOk()
            ->assertDownload('Surah Al Fath Mengajarkanku.pdf');

        $this->get(route('books.stream', ['book' => $book, 'lang' => 'fr']))->assertNotFound();
        $otherBook = Book::factory()->create();
        $this->get(route('books.download', ['book' => $otherBook, 'lang' => 'id']))->assertNotFound();
    }

    public function test_book_show_page_renders_fallback_when_saved_pdf_is_missing(): void
    {
        Storage::fake('public');
        $book = Book::factory()->create(['pdf_path' => 'books/missing.pdf']);

        $this->get(route('book.show', $book->slug))
            ->assertOk()
            ->assertSee('ملف الـ PDF غير متاح حالياً')
            ->assertDontSee('data-book-reader=');
    }

    public function test_download_route_returns_pdf_file(): void
    {
        Storage::fake('public');

        $pdfFile = UploadedFile::fake()->create('sample.pdf', 50, 'application/pdf');
        $storedPath = $pdfFile->store('books', 'public');

        $book = Book::factory()->create([
            'title' => 'كتاب التحميل',
            'pdf_path' => $storedPath,
        ]);

        $response = $this->get(route('books.download', $book->id));

        $response->assertStatus(200);
        $response->assertHeader('content-type', 'application/pdf');
    }

    public function test_download_route_returns_404_when_pdf_file_missing(): void
    {
        Storage::fake('public');

        $book = Book::factory()->create([
            'pdf_path' => 'books/non_existent.pdf',
        ]);

        $response = $this->get(route('books.download', $book->id));

        $response->assertStatus(404);
    }

    public function test_download_button_increments_count_and_redirects_to_download_route(): void
    {
        Storage::fake('public');

        $pdfFile = UploadedFile::fake()->create('sample.pdf', 50, 'application/pdf');
        $storedPath = $pdfFile->store('books', 'public');

        $book = Book::factory()->create([
            'pdf_path' => $storedPath,
            'downloads_count' => 5,
        ]);

        Livewire::test(DownloadButton::class, ['book' => $book])
            ->call('download')
            ->assertRedirect(route('books.download', $book->id));

        $this->assertEquals(6, $book->fresh()->downloads_count);
    }

    public function test_stream_pdf_route_returns_inline_pdf(): void
    {
        Storage::fake('public');

        $pdfFile = UploadedFile::fake()->create('sample.pdf', 50, 'application/pdf');
        $storedPath = $pdfFile->store('books', 'public');

        $book = Book::factory()->create([
            'title' => 'كتاب المعاينة المباشرة',
            'pdf_path' => $storedPath,
        ]);

        $response = $this->get(route('books.stream', $book->id));

        $response->assertStatus(200);
        $response->assertHeader('content-type', 'application/pdf');
        $response->assertHeader('content-disposition');
        $this->assertStringContainsString('inline', $response->headers->get('content-disposition'));
    }

    public function test_stream_pdf_route_returns_404_when_no_pdf(): void
    {
        Storage::fake('public');

        $book = Book::factory()->create([
            'pdf_path' => 'books/missing.pdf',
        ]);

        $this->get(route('books.stream', $book->id))
            ->assertStatus(404);
    }

    public function test_pdf_routes_support_byte_ranges_and_head_requests(): void
    {
        Storage::fake('public')->put('books/range.pdf', '%PDF-1.4 range test');
        $book = Book::factory()->create(['title' => 'كتاب الاختبار', 'pdf_path' => 'books/range.pdf']);

        foreach (['books.stream' => 'inline', 'books.download' => 'attachment'] as $name => $disposition) {
            $url = route($name, $book);

            $this->head($url)
                ->assertOk()
                ->assertHeader('Accept-Ranges', 'bytes')
                ->assertHeader('Content-Length', '19');

            $response = $this->get($url, ['Range' => 'bytes=0-3'])
                ->assertStatus(206)
                ->assertHeader('Content-Type', 'application/pdf')
                ->assertHeader('Content-Range', 'bytes 0-3/19')
                ->assertHeader('Content-Length', '4');

            $this->assertStringStartsWith($disposition, $response->headers->get('Content-Disposition'));
            $this->assertStringContainsString('filename*=utf-8', strtolower($response->headers->get('Content-Disposition')));
        }
    }
}
