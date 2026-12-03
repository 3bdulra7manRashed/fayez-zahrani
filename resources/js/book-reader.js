function withTimeout(promise, milliseconds) {
    let timer;
    const timeout = new Promise((_, reject) => {
        timer = setTimeout(() => reject(new Error('PDF reader timed out')), milliseconds);
    });

    return Promise.race([promise, timeout]).finally(() => clearTimeout(timer));
}

export function mountBookReader(reader) {
    const status = reader.querySelector('[data-reader-status]');
    const frame = reader.querySelector('[data-reader-frame]');
    const container = reader.querySelector('[data-reader-viewport]');
    const direct = reader.querySelector('[data-reader-direct]');
    const retry = reader.querySelector('[data-reader-retry]');
    let engine;

    async function loadBook() {
        retry.hidden = true;
        direct.hidden = true;
        status.textContent = 'جارٍ تحميل الكتاب…';
        frame.hidden = false;
        container.setAttribute('aria-busy', 'true');

        const lifecycle = new AbortController();
        let task;
        let viewer;

        function showError() {
            viewer?.setDocument(null);
            lifecycle.abort();
            void task?.destroy().catch(() => {});
            container.removeAttribute('aria-busy');
            frame.hidden = true;
            direct.hidden = false;
            retry.hidden = false;
            status.textContent = 'تعذّر عرض الكتاب داخل الصندوق. أعد المحاولة أو افتح ملف PDF.';
        }

        try {
            engine ??= await withTimeout(import('./pdf-engine.js'), 20_000);
            task = engine.openPdf(reader.dataset.bookReader);
            const book = await withTimeout(task.promise, 45_000);
            const events = new engine.EventBus();
            viewer = engine.createViewer(container, events, lifecycle.signal);

            events.on('pagesinit', () => {
                viewer.currentScaleValue = 'auto';
            }, { signal: lifecycle.signal });

            const firstPaint = new Promise((resolve, reject) => {
                function onFirstPaint({ error, cssTransform, isDetailView }) {
                    if (cssTransform || isDetailView) return;
                    events.off('pagerendered', onFirstPaint);
                    if (error) reject(error);
                    else resolve();
                }
                events.on('pagerendered', onFirstPaint, { signal: lifecycle.signal });
            });

            viewer.setDocument(book);
            await withTimeout(firstPaint, 20_000);
            container.removeAttribute('aria-busy');
            status.textContent = '';
            events.on('pagerendered', ({ error }) => {
                if (error) showError();
            }, { signal: lifecycle.signal });

            let width = container.clientWidth;
            const resize = new ResizeObserver(() => {
                if (container.clientWidth !== width) {
                    width = container.clientWidth;
                    viewer.currentScaleValue = 'auto';
                }
            });
            resize.observe(container);
            lifecycle.signal.addEventListener('abort', () => resize.disconnect(), { once: true });
        } catch {
            showError();
        }
    }

    retry.addEventListener('click', () => {
        if (engine) void loadBook();
        else window.location.reload();
    });

    if (!('IntersectionObserver' in window)) {
        void loadBook();
        return;
    }

    const observer = new IntersectionObserver(([entry]) => {
        if (entry.isIntersecting) {
            observer.disconnect();
            void loadBook();
        }
    }, { rootMargin: '200px' });
    observer.observe(reader);
}
