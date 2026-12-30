const video = document.querySelector('input[data-upload-url]');

function validateVideo() {
    const file = video.files[0];
    const max = Number(video.dataset.maxMb);
    let message = '';
    if (file && file.size > max * 1024 * 1024) {
        message = `វីដេអូនេះមានទំហំ ${(file.size / 1024 / 1024).toFixed(1)} MB។ ទំហំអតិបរមាគឺ ${max} MB។`;
    } else if (file && video.form.elements.video_url.value.trim()) {
        message = 'សូមជ្រើសរើសឯកសារវីដេអូ ឬបញ្ចូលតំណវីដេអូ តែមួយប៉ុណ្ណោះ។';
    }
    video.setCustomValidity(message);
}

video?.addEventListener('change', () => {
    validateVideo();
    video.reportValidity();
});
video?.form.elements.video_url.addEventListener('input', validateVideo);

const cover = video?.form.elements.path;
cover?.addEventListener('change', () => {
    cover.setCustomValidity(cover.files[0]?.size > 5 * 1024 * 1024
        ? 'សូមជ្រើសរើសរូបថត ឬរូបគម្របដែលមានទំហំមិនលើសពី 5 MB។' : '');
    cover.reportValidity();
});

export async function handleVideoUpload(event) {
    const form = event.target;
    if (event.defaultPrevented || !video || form !== video.form) return;
    const file = video.files[0];
    const chunkSize = Number(video.dataset.chunkBytes);
    if (!file || file.size <= chunkSize) return;
    event.preventDefault();
    if (form.hasAttribute('aria-busy')) return;

    const panel = form.querySelector('[data-upload-progress]');
    const progress = panel.querySelector('progress');
    const status = panel.querySelector('[role="status"]');
    const error = form.querySelector('[data-upload-error]');
    const button = form.querySelector('button[type="submit"]');
    const token = document.createElement('input');
    token.type = 'hidden';
    token.name = 'video_upload';
    let message = 'មិនអាចបង្ហោះវីដេអូបានទេ។ សូមពិនិត្យការតភ្ជាប់ ហើយចុចរក្សាទុកម្ដងទៀត។';

    try {
        form.setAttribute('aria-busy', 'true');
        button.disabled = true;
        video.disabled = true;
        error.hidden = true;
        panel.hidden = false;
        progress.value = 0;
        status.textContent = 'កំពុងបង្ហោះវីដេអូ 0%';
        const url = new URL(video.dataset.uploadUrl);
        url.searchParams.set('total', file.size);
        for (let offset = 0; offset < file.size; offset += chunkSize) {
            const chunk = file.slice(offset, offset + chunkSize);
            url.searchParams.set('offset', offset);
            if (token.value) url.searchParams.set('upload', token.value);
            const response = await fetch(url, {
                method: 'POST',
                body: chunk,
                headers: {
                    Accept: 'application/json',
                    'Content-Type': 'application/octet-stream',
                    'X-CSRF-TOKEN': form.elements._token.value,
                },
            });
            if (response.status === 401 || response.status === 419) {
                message = 'សូមចូលគណនីម្ដងទៀត រួចបង្ហោះវីដេអូឡើងវិញ។';
            } else if (response.status === 413) {
                message = 'ទំហំវីដេអូដែលផ្ញើម្ដងៗលើសកម្រិតម៉ាស៊ីនមេ។ សូមជ្រើសរើសឯកសារតូចជាងនេះ ឬប្រើតំណ YouTube ឬ Vimeo។';
            }
            const id = response.headers.get('Upload-Id');
            const next = Number(response.headers.get('Upload-Offset'));
            if (response.status !== 204 || !id || (token.value && token.value !== id) || next !== offset + chunk.size) {
                throw new Error();
            }
            token.value = id;
            progress.value = Math.floor(next / file.size * 100);
            status.textContent = `កំពុងបង្ហោះវីដេអូ ${progress.value}%`;
        }
        // Submit the original form with the private upload token instead of sending the video again.
        form.append(token);
        form.submit();
    } catch {
        error.textContent = message;
        error.hidden = false;
    } finally {
        token.remove();
        panel.hidden = true;
        video.disabled = false;
        button.disabled = false;
        form.removeAttribute('aria-busy');
    }
}
