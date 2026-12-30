for (const field of document.querySelectorAll('[data-media-field]')) {
    const input = field.querySelector('input[type=file]');
    const remove = field.querySelector('[data-remove]');
    const current = field.querySelector('.file-preview img, video.file-preview');
    const info = field.querySelector('[data-file-info]');
    const pending = field.querySelector('.pending-file');
    const preview = pending.querySelector('[data-selection-preview]');
    let objectUrl;

    if (current) {
        const video = current instanceof HTMLVideoElement;
        const describe = () => {
            const width = video ? current.videoWidth : current.naturalWidth;
            const height = video ? current.videoHeight : current.naturalHeight;
            if (width && height) info.textContent = `${width} × ${height} px`;
        };
        current.addEventListener(video ? 'loadedmetadata' : 'load', describe);
        describe();
    }

    function showSelection() {
        const file = input.files[0];
        preview.replaceChildren();
        if (objectUrl) URL.revokeObjectURL(objectUrl);
        objectUrl = null;
        pending.hidden = !file;
        if (remove) remove.disabled = !!file;
        if (!file) return;

        const size = file.size >= 1048576 ? (file.size / 1048576).toFixed(1) + ' MB' : Math.ceil(file.size / 1024) + ' KB';
        pending.querySelector('[data-selection-name]').textContent = `${file.name} · ${size}`;
        if (!input.accept.split(',').includes(file.type)) return;

        objectUrl = URL.createObjectURL(file);
        if (file.type === 'application/pdf') {
            const cover = document.createElement('span');
            cover.textContent = 'PDF';
            preview.append(cover);
            const url = objectUrl;
            if (file.size <= 8 * 1024 * 1024) {
                import('./certificate-preview.js')
                    .then(({ renderCover }) => cover.isConnected && renderCover(cover, url))
                    .catch(() => { /* Keep the PDF label if no preview is available. */ });
            }
        } else {
            const media = document.createElement(file.type.startsWith('video/') ? 'video' : 'img');
            if (media instanceof HTMLVideoElement) {
                media.controls = true;
                media.playsInline = true;
                media.preload = 'metadata';
                media.setAttribute('aria-label', file.name);
            } else {
                media.alt = '';
            }
            media.src = objectUrl;
            preview.append(media);
        }
    }

    input.addEventListener('change', showSelection);
    pending.querySelector('[data-clear-file]').addEventListener('click', () => {
        if (input.disabled) return;
        input.value = '';
        input.dispatchEvent(new Event('change', { bubbles: true }));
        input.focus();
    });
    if (remove) {
        input.disabled = remove.checked;
        remove.addEventListener('change', () => { input.disabled = remove.checked; });
    }
    showSelection();
    field.classList.add('media-ready');
}
