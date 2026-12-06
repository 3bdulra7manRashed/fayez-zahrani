@php
    $form = $locale ?? 'new';
    $active = old('translation_form') === $form;
    $inputClass = 'mt-1 block w-full rounded-lg border border-border bg-white px-3 py-2 text-sm text-text-primary focus-visible:outline-2 focus-visible:outline-primary';
@endphp

<form method="POST" enctype="multipart/form-data" class="mt-4 space-y-4"
    action="{{ $locale ? route('admin.books.translations.update', [$book, $locale]) : route('admin.books.translations.store', $book) }}">
    @csrf
    @if($locale)
        @method('PUT')
    @endif
    <input type="hidden" name="translation_form" value="{{ $form }}">

    @if($active && $errors->translation->any())
        <ul role="alert" class="list-inside list-disc rounded-lg bg-red-50 p-3 text-sm text-danger">
            @foreach($errors->translation->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    @endif

    <div class="grid gap-4 md:grid-cols-2">
        @unless($locale)
            <label class="text-sm font-semibold text-text-primary">
                اللغة
                <select name="translation[locale]" required class="{{ $inputClass }}">
                    <option value="">اختر اللغة</option>
                    @foreach($languages as $code => $label)
                        <option value="{{ $code }}" @selected($active && old('translation.locale') === $code)>{{ $label }}</option>
                    @endforeach
                </select>
            </label>
        @endunless
        <label class="text-sm font-semibold text-text-primary">
            عنوان الترجمة
            <input name="translation[title]" type="text" dir="auto" required maxlength="255" value="{{ $active ? old('translation.title') : ($translation['title'] ?? '') }}" class="{{ $inputClass }}">
        </label>
        <label class="text-sm font-semibold text-text-primary">
            اسم المترجم (اختياري)
            <input name="translation[translator]" type="text" dir="auto" maxlength="255" value="{{ $active ? old('translation.translator') : ($translation['translator'] ?? '') }}" class="{{ $inputClass }}">
        </label>
        <label class="text-sm font-semibold text-text-primary">
            {{ ($translation['file'] ?? null) && is_file($translation['file']) ? 'استبدال ملف PDF (اختياري)' : 'ملف الترجمة PDF' }}
            <input name="translation[pdf]" type="file" accept="application/pdf,.pdf" @required(!($translation['file'] ?? null) || !is_file($translation['file'])) class="{{ $inputClass }}">
            <span class="mt-1 block text-xs font-normal text-text-secondary">حتى 60 ميجابايت</span>
        </label>
    </div>

    <button type="submit" class="min-h-11 rounded-lg bg-primary px-5 text-sm font-bold text-white hover:bg-primary-hover focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary">
        حفظ الترجمة
    </button>
</form>
