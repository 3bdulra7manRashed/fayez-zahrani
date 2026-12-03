import { AnnotationEditorType, AnnotationMode, getDocument, GlobalWorkerOptions, version } from 'pdfjs-dist/legacy/build/pdf.mjs';
import workerSrc from 'pdfjs-dist/legacy/build/pdf.worker.min.mjs?url';
import { EventBus, PDFViewer } from 'pdfjs-dist/legacy/web/pdf_viewer.mjs';
import 'pdfjs-dist/legacy/web/pdf_viewer.css';

const workerUrl = new URL(workerSrc, import.meta.url);
GlobalWorkerOptions.workerSrc = workerUrl.href;

const resources = import.meta.env.DEV
    ? new URL('/node_modules/pdfjs-dist/', workerUrl)
    : new URL(`../pdfjs/${version}/`, workerUrl);

export function openPdf(url) {
    return getDocument({
        url: new URL(url, document.baseURI).href,
        cMapUrl: new URL('cmaps/', resources).href,
        cMapPacked: true,
        standardFontDataUrl: new URL('standard_fonts/', resources).href,
        iccUrl: new URL('iccs/', resources).href,
        wasmUrl: new URL('wasm/', resources).href,
        // Fetch the ranges needed for visible pages without preloading the entire book.
        disableStream: true,
        disableAutoFetch: true,
        rangeChunkSize: 128 * 1024,
        canvasMaxAreaInBytes: 16 * 1024 * 1024,
    });
}

export function createViewer(container, eventBus, abortSignal) {
    return new PDFViewer({
        container,
        eventBus,
        abortSignal,
        annotationMode: AnnotationMode.DISABLE,
        annotationEditorMode: AnnotationEditorType.DISABLE,
        textLayerMode: 0,
        maxCanvasPixels: 2_400_000,
        maxCanvasDim: 2048,
        enableDetailCanvas: false,
        removePageBorders: true,
    });
}

export { EventBus };
