<?php

namespace App\Http\Controllers;

use App\Models\Book;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class BookController extends Controller
{
    public function stream(Book $book): BinaryFileResponse
    {
        return $this->pdfResponse($book, 'inline');
    }

    public function download(Book $book): BinaryFileResponse
    {
        return $this->pdfResponse($book, 'attachment');
    }

    private function pdfResponse(Book $book, string $disposition): BinaryFileResponse
    {
        if (!$book->pdf_path || !Storage::disk('public')->exists($book->pdf_path)) {
            abort(404, 'PDF file not found on disk.');
        }

        $fullPath = Storage::disk('public')->path($book->pdf_path);
        $filename = $book->title
            ? str_replace(['/', '\\'], '-', $book->title) . '.pdf'
            : basename($fullPath);

        // BinaryFileResponse supplies the correct length for full and partial responses.
        return response()->download($fullPath, $filename, [
            'Content-Type' => 'application/pdf',
            'Cache-Control' => 'private, no-cache, no-transform',
        ], $disposition)->setPrivate();
    }
}
