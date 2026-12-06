<?php

namespace Tests\Feature;

use App\Models\Book;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class BookTranslationManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_publish_and_replace_a_translation(): void
    {
        $disk = Storage::fake('public');
        $book = Book::factory()->create();
        $url = route('admin.books.translations.store', $book);

        $this->post($url)->assertRedirect(route('admin.login'));
        $this->actingAs(User::factory()->create());
        $this->get(route('admin.books.edit', $book))->assertOk()->assertSee('إضافة ترجمة');

        $data = ['locale' => 'en', 'title' => 'Lessons from Al Fath', 'translator' => 'Translator'];
        $this->post($url, ['translation' => $data + ['pdf' => $this->pdf()]])
            ->assertSessionDoesntHaveErrors(null, null, 'translation')
            ->assertRedirect(route('admin.books.edit', $book));
        $translation = $book->translations()->sole();
        $disk->assertExists($translation->pdf_path);
        $this->post($url, ['translation' => $data + ['pdf' => $this->pdf()]])->assertSessionHasErrors('translation.locale', null, 'translation');

        $parameters = ['book' => $book, 'lang' => 'en'];
        $this->get(route('book.show', $book->slug))->assertOk()->assertSee('Lessons from Al Fath');
        $this->get(route('books.download', $parameters))->assertDownload('Lessons from Al Fath.pdf');

        $this->put(route('admin.books.translations.update', [$book, 'en']), ['translation' => ['title' => 'Revised Translation', 'pdf' => $this->pdf()]])
            ->assertRedirect(route('admin.books.edit', $book));
        $disk->assertMissing($translation->pdf_path);
        $disk->assertExists($translation->fresh()->pdf_path);
        $this->get(route('books.download', $parameters))->assertDownload('Revised Translation.pdf');
    }

    public function test_admin_can_edit_bundled_translation_metadata_without_uploading_another_file(): void
    {
        $book = Book::factory()->create(['slug' => 'almtny-swrh-alfth']);
        $this->actingAs(User::factory()->create());
        $this->get(route('admin.books.edit', $book))->assertOk()->assertSee('Surah Al Fath Mengajarkanku');

        $this->put(route('admin.books.translations.update', [$book, 'id']), ['translation' => ['title' => 'Surah Al Fath Mengajarkanku', 'translator' => 'Faisal Reza Saputra']])
            ->assertRedirect(route('admin.books.edit', $book));

        $this->get(route('books.stream', ['book' => $book, 'lang' => 'id']), ['Range' => 'bytes=0-7'])->assertStatus(206);
    }

    private function pdf(): UploadedFile
    {
        return new UploadedFile(resource_path('book-translations/surah-al-fath-mengajarkanku.pdf'), 'translation.pdf', 'application/pdf', test: true);
    }
}
