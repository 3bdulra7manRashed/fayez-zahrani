@props(['book'])

@php
    $streamUrl = route('books.stream', $book, absolute: false);
    $buttonClass = 'inline-flex min-h-11 items-center justify-center rounded-lg px-3 text-sm font-bold focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary';
    $secondaryClass = $buttonClass . ' border border-border bg-white text-primary hover:bg-background disabled:cursor-default disabled:opacity-50';
@endphp

<div wire:ignore data-book-reader="{{ $streamUrl }}" class="my-6 rounded-2xl border border-border bg-slate-50 p-4 md:p-6">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <h2 class="text-base font-bold text-text-primary md:text-lg">تصفح الكتاب مباشرة</h2>
        <div class="flex flex-wrap gap-2">
            <a href="{{ $streamUrl }}" target="_blank" rel="noopener" aria-label="فتح PDF في تبويب جديد" class="{{ $secondaryClass }} gap-1.5">
                فتح PDF <span aria-hidden="true">↗</span>
            </a>
            <a href="{{ route('books.download', $book, absolute: false) }}" class="{{ $buttonClass }} bg-primary text-white hover:bg-primary-hover">
                تحميل PDF
            </a>
        </div>
    </div>

    <p data-reader-status role="status" class="mt-4 text-sm text-text-secondary">
        يمكنك فتح ملف PDF أو تحميله إذا لم تظهر المعاينة.
    </p>
    <button type="button" data-reader-retry hidden class="{{ $secondaryClass }} mt-3">إعادة المحاولة</button>

    <form data-reader-controls hidden class="my-3">
        <div class="flex flex-wrap items-center gap-2">
            <button type="button" data-reader-previous class="{{ $secondaryClass }}">السابقة</button>
            <button type="button" data-reader-next class="{{ $secondaryClass }}">التالية</button>
            <label for="reader-page" class="text-sm font-bold text-text-primary">رقم الصفحة</label>
            <input id="reader-page" data-reader-page type="number" inputmode="numeric" min="1" step="1" required
                class="min-h-11 w-18 rounded-lg border border-border bg-white px-2 text-center text-sm text-text-primary focus-visible:outline-2 focus-visible:outline-primary">
            <button type="submit" class="{{ $secondaryClass }}">انتقال</button>
        </div>
    </form>

    <canvas data-reader-canvas hidden role="img" class="mx-auto mt-3 block h-auto w-full max-w-[52rem] rounded-lg bg-white ring-1 ring-border"></canvas>
</div>
