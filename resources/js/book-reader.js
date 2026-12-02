const libraryTimeout = 20_000;
const documentTimeout = 45_000;
const pageTimeout = 20_000;

function withTimeout(promise, milliseconds) {
    let timer;
    const timeout = new Promise((_, reject) => {
        timer = setTimeout(() => reject(new Error('PDF reader timed out')), milliseconds);
    });

    return Promise.race([promise, timeout]).finally(() => clearTimeout(timer));
}

async function renderPage(page, canvas) {
    const { width, height } = page.getViewport({ scale: 1 });
    // Keep the page sharp on phones without allocating an oversized canvas on iOS.
    const scale = Math.min(2, 1600 / width, 2048 / height, Math.sqrt(2_400_000 / (width * height)));
    const viewport = page.getViewport({ scale });
    canvas.width = Math.ceil(viewport.width);
    canvas.height = Math.ceil(viewport.height);

    const renderTask = page.render({ canvas, viewport });
    try {
        await withTimeout(renderTask.promise, pageTimeout);
    } catch (error) {
        renderTask.cancel();
        throw error;
    } finally {
        page.cleanup();
    }
}

export function mountBookReader(reader) {
    const { bookReader: url } = reader.dataset;
    const status = reader.querySelector('[data-reader-status]');
    const controls = reader.querySelector('[data-reader-controls]');
    const canvas = reader.querySelector('[data-reader-canvas]');
    const pageInput = reader.querySelector('[data-reader-page]');
    const previous = reader.querySelector('[data-reader-previous]');
    const next = reader.querySelector('[data-reader-next]');
    const retry = reader.querySelector('[data-reader-retry]');
    let engine;
    let loadingTask;
    let pdf;
    let activePage = 1;
    let requestedPage = 1;
    let busy = false;

    async function showPage(number) {
        if (busy || (pdf && (number < 1 || number > pdf.numPages))) return;

        busy = true;
        requestedPage = number;
        controls.setAttribute('aria-busy', 'true');
        retry.hidden = true;
        status.textContent = pdf ? `جارٍ عرض الصفحة ${number}…` : 'جارٍ تحميل الكتاب…';

        try {
            if (!pdf) {
                engine ??= await withTimeout(import('./pdf-engine.js'), libraryTimeout);
                loadingTask = engine.openPdf(url);
                pdf = await withTimeout(loadingTask.promise, documentTimeout);
                number = Math.min(number, pdf.numPages);
            }

            const page = await withTimeout(pdf.getPage(number), pageTimeout);
            await renderPage(page, canvas);

            activePage = number;
            pageInput.value = number;
            pageInput.max = pdf.numPages;
            previous.disabled = number === 1;
            next.disabled = number === pdf.numPages;
            status.textContent = `الصفحة ${number} من ${pdf.numPages}`;
            canvas.setAttribute('aria-label', status.textContent);
            canvas.hidden = false;
            controls.hidden = false;
        } catch {
            void loadingTask?.destroy().catch(() => {});
            loadingTask = null;
            pdf = null;
            canvas.hidden = true;
            canvas.width = 0;
            canvas.height = 0;
            controls.hidden = true;
            retry.hidden = false;
            status.textContent = 'تعذّر عرض الكتاب داخل الصفحة. أعد المحاولة أو افتح ملف PDF أو حمّله.';
        } finally {
            controls.removeAttribute('aria-busy');
            busy = false;
        }
    }

    retry.addEventListener('click', () => {
        if (engine) {
            void showPage(requestedPage);
        } else {
            window.location.reload();
        }
    });
    previous.addEventListener('click', () => showPage(activePage - 1));
    next.addEventListener('click', () => showPage(activePage + 1));
    controls.addEventListener('submit', (event) => {
        event.preventDefault();
        if (Number.isInteger(pageInput.valueAsNumber)) showPage(pageInput.valueAsNumber);
    });

    if (!('IntersectionObserver' in window)) {
        void showPage(1);
        return;
    }

    const observer = new IntersectionObserver(([entry]) => {
        if (entry.isIntersecting) {
            observer.disconnect();
            void showPage(1);
        }
    }, { rootMargin: '200px' });
    observer.observe(reader);
}
