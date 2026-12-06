<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Book;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use RuntimeException;
use Throwable;

class BookTranslationController extends Controller
{
    public function store(Request $request, Book $book): RedirectResponse
    {
        return $this->save($request, $book);
    }

    public function update(Request $request, Book $book, string $locale): RedirectResponse
    {
        abort_unless(isset($book->translationEntries()[$locale]), 404);

        return $this->save($request, $book, $locale);
    }

    private function save(Request $request, Book $book, ?string $locale = null): RedirectResponse
    {
        $languages = config('book_translations.languages');
        $creating = $locale === null;
        $rules = [
            'translation.title' => ['required', 'string', 'max:255', 'not_regex:/[\r\n]/'],
            'translation.translator' => ['nullable', 'string', 'max:255'],
            'translation.pdf' => [Rule::requiredIf($locale === null || !isset($book->availableTranslations()[$locale])), 'nullable', 'file', 'mimes:pdf', 'max:61440'],
        ];

        if ($creating) {
            $rules['translation.locale'] = ['required', 'string', Rule::in(array_keys(array_diff_key($languages, $book->translationEntries())))];
        }

        $data = $request->validateWithBag('translation', $rules, [
            'translation.locale.required' => 'اختر لغة الترجمة.',
            'translation.locale.in' => 'اختر لغة متاحة للكتاب.',
            'translation.title.required' => 'أدخل عنوان الترجمة.',
            'translation.title.max' => 'عنوان الترجمة يجب ألا يتجاوز 255 حرفًا.',
            'translation.title.not_regex' => 'اكتب عنوان الترجمة في سطر واحد.',
            'translation.translator.max' => 'اسم المترجم يجب ألا يتجاوز 255 حرفًا.',
            'translation.pdf.required' => 'ارفع ملف الترجمة.',
            'translation.pdf.mimes' => 'يجب أن يكون ملف الترجمة بصيغة PDF.',
            'translation.pdf.max' => 'حجم الملف يجب ألا يتجاوز 60 ميجابايت.',
        ])['translation'];

        $locale ??= $data['locale'];
        $disk = Storage::disk('public');
        $file = $request->file('translation.pdf');
        $newPath = $file?->store('books/translations', 'public');
        if ($file && !$newPath) {
            report(new RuntimeException('Failed to store book translation PDF.'));

            return back()->withInput()->withErrors(['translation.pdf' => 'تعذّر حفظ الملف. حاول مرة أخرى.'], 'translation');
        }

        try {
            $oldPath = DB::transaction(function () use ($book, $locale, $languages, $data, $newPath, $creating) {
                $lockedBook = Book::query()->lockForUpdate()->findOrFail($book->id);
                $translation = $lockedBook->translations()->firstOrNew(['locale' => $locale]);
                if ($creating && $translation->exists) {
                    throw ValidationException::withMessages(['translation.locale' => 'الترجمة موجودة بالفعل.'])->errorBag('translation');
                }
                $oldPath = $translation->pdf_path;
                $translation->fill([
                    'language' => $languages[$locale],
                    'title' => $data['title'],
                    'translator' => $data['translator'] ?? null,
                    'pdf_path' => $newPath ?? $oldPath,
                ])->save();

                return $oldPath;
            });
        } catch (Throwable $exception) {
            if ($newPath) {
                $disk->delete($newPath);
            }

            throw $exception;
        }

        if ($newPath && $oldPath) {
            $disk->delete($oldPath);
        }

        return redirect()->route('admin.books.edit', $book)->with('translation_status', 'تم حفظ الترجمة.');
    }
}
