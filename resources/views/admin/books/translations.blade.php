@php
    $translations = $book->translationEntries();
    $languages = array_diff_key(config('book_translations.languages'), $translations);
@endphp

<section class="mt-6 rounded-xl border border-border bg-white p-6">
    <h2 class="mb-4 text-lg font-bold text-primary">ترجمات الكتاب</h2>

    @if(session('translation_status'))
        <p role="status" class="mb-4 rounded-lg bg-emerald-50 p-3 text-sm text-primary">{{ session('translation_status') }}</p>
    @endif

    @foreach($translations as $locale => $translation)
        <details class="mb-4 rounded-xl border border-border p-4" @if(old('translation_form') === $locale) open @endif>
            <summary class="cursor-pointer font-bold text-primary">تعديل الترجمة {{ $translation['language'] }}</summary>
            @include('admin.books.translation-form')
        </details>
    @endforeach

    @if($languages)
        <details class="rounded-xl border border-border p-4" @if(!$translations || old('translation_form') === 'new') open @endif>
            <summary class="cursor-pointer font-bold text-primary">إضافة ترجمة</summary>
            @include('admin.books.translation-form', ['locale' => null, 'translation' => null])
        </details>
    @endif
</section>
