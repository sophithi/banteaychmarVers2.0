import { getDocument, GlobalWorkerOptions } from 'pdfjs-dist';
import workerUrl from 'pdfjs-dist/build/pdf.worker.min.mjs?url';

GlobalWorkerOptions.workerSrc = workerUrl;

async function renderPage(pdf, number) {
    const page = await pdf.getPage(number);
    try {
        const { width, height } = page.getViewport({ scale: 1 });
        const viewport = page.getViewport({ scale: 960 / Math.max(width, height) });
        const canvas = document.createElement('canvas');
        canvas.width = Math.ceil(viewport.width);
        canvas.height = Math.ceil(viewport.height);
        canvas.setAttribute('aria-hidden', 'true');
        await page.render({ canvas, viewport }).promise;
        return canvas;
    } finally {
        page.cleanup();
    }
}

export async function renderCover(placeholder, source) {
    const item = placeholder.closest('.cert-item');
    const link = placeholder.closest('a');
    const pager = item?.querySelector('.cert-pager');
    const details = placeholder.closest('.stored-file')?.querySelector('[data-file-info]');
    const task = getDocument({
        url: source ?? link.href,
        isEvalSupported: false,
        stopAtErrors: true,
    });
    let pdf, canvas;
    try {
        pdf = await task.promise;
        if (details) details.textContent = `${pdf.numPages} ទំព័រ`;
        canvas = await renderPage(pdf, 1);
        placeholder.replaceWith(canvas);
    } catch (error) {
        await task.destroy();
        throw error;
    }
    if (!pager || pdf.numPages < 2) return task.destroy();

    const error = item.querySelector('.cert-error');
    const current = pager.querySelector('[data-current]');
    const buttons = pager.querySelectorAll('button');
    let number = 1;
    pager.querySelector('[data-total]').textContent = pdf.numPages;
    pager.hidden = false;

    pager.addEventListener('click', async event => {
        const button = event.target.closest('button');
        if (!button || pager.hasAttribute('aria-busy')) return;
        const next = number + Number(button.dataset.step);
        if (next < 1 || next > pdf.numPages) return;
        pager.setAttribute('aria-busy', 'true');
        error.hidden = true;
        try {
            const replacement = await renderPage(pdf, next);
            canvas.replaceWith(replacement);
            canvas = replacement;
            number = next;
            current.textContent = number;
            link.hash = 'page=' + number;
            buttons[0].disabled = number === 1;
            buttons[1].disabled = number === pdf.numPages;
        } catch {
            error.hidden = false;
        } finally {
            pager.removeAttribute('aria-busy');
        }
    });
    window.addEventListener('pagehide', event => {
        if (!event.persisted) task.destroy();
    });
}
