<?php

namespace App\Http\Controllers;

use App\Models\Book;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class BookController extends Controller
{
    public function stream(Book $book, Request $request): BinaryFileResponse
    {
        return $this->pdfResponse($book, $request->query('lang'), 'inline');
    }

    public function download(Book $book, Request $request): BinaryFileResponse
    {
        return $this->pdfResponse($book, $request->query('lang'), 'attachment');
    }

    private function pdfResponse(Book $book, mixed $language, string $disposition): BinaryFileResponse
    {
        if ($language !== null) {
            abort_unless(is_string($language), 404);
            $translation = $book->availableTranslations()[$language] ?? null;
            abort_unless($translation, 404);

            $fullPath = resource_path($translation['pdf']);
            $title = $translation['title'];
        } else {
            abort_unless($book->pdf_path && Storage::disk('public')->exists($book->pdf_path), 404, 'PDF file not found on disk.');

            $fullPath = Storage::disk('public')->path($book->pdf_path);
            $title = $book->title;
        }

        $filename = $title
            ? str_replace(['/', '\\'], '-', $title) . '.pdf'
            : basename($fullPath);

        // BinaryFileResponse supplies the correct length for full and partial responses.
        return response()->download($fullPath, $filename, [
            'Content-Type' => 'application/pdf',
            'Cache-Control' => 'private, no-cache, no-transform',
        ], $disposition)->setPrivate();
    }
}
