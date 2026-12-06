@props(['book', 'language' => null, 'heading' => 'تصفح الكتاب مباشرة'])

@php
    $routeParameters = ['book' => $book];
    if ($language !== null) {
        $routeParameters['lang'] = $language;
    }
    $streamUrl = route('books.stream', $routeParameters, absolute: false);
    $buttonClass = 'inline-flex min-h-11 items-center justify-center rounded-lg px-3 text-sm font-bold focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary';
    $secondaryClass = $buttonClass . ' border border-border bg-white text-primary hover:bg-background';
@endphp

<div wire:ignore data-book-reader="{{ $streamUrl }}" class="my-6 rounded-2xl border border-border bg-slate-50 p-4 md:p-6">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <h2 class="flex items-center gap-2 text-base font-bold text-text-primary md:text-lg">
            <span aria-hidden="true">📖</span> {{ $heading }}
        </h2>
        <a href="{{ route('books.download', $routeParameters, absolute: false) }}" class="{{ $buttonClass }} bg-primary text-white hover:bg-primary-hover">
            تحميل النسخة PDF
        </a>
    </div>

    <p data-reader-status role="status" class="mt-3 text-sm text-text-secondary empty:hidden"></p>
    <div class="flex flex-wrap gap-2">
        <button type="button" data-reader-retry hidden class="{{ $secondaryClass }} mt-3">إعادة المحاولة</button>
        <a href="{{ $streamUrl }}" data-reader-direct target="_blank" rel="noopener"
            aria-label="فتح PDF في تبويب جديد" class="{{ $secondaryClass }} mt-3 gap-1.5">
            فتح PDF <span aria-hidden="true">↗</span>
        </a>
    </div>

    <div data-reader-frame hidden class="relative mt-4 h-[550px] overflow-hidden rounded-xl border border-border bg-slate-200 md:h-[750px]">
        <div data-reader-viewport dir="ltr" tabindex="0" role="region" aria-label="صفحات الكتاب"
            class="absolute inset-0 overflow-auto focus-visible:outline-2 focus-visible:-outline-offset-2 focus-visible:outline-primary">
            <div class="pdfViewer"></div>
        </div>
    </div>
</div>
