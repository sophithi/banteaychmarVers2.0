function fillVideoPicker(picker, titles) {
    picker.replaceChildren(...titles.map((title, index) =>
        new Option(`${index + 1} / ${titles.length} · ${title}`, index)
    ));
}

const intro = document.querySelector('.intro-videos');
const navigation = intro?.querySelector('.intro-navigation');
if (navigation) {
    const player = intro.querySelector('.intro-player');
    const picker = navigation.querySelector('[data-video-picker]');
    const clips = [player.firstElementChild.cloneNode(true),
        ...[...intro.querySelectorAll('template')].map(template => template.content.firstElementChild)];
    const titles = clips.map(clip => clip.getAttribute('aria-label') || clip.title);
    fillVideoPicker(picker, titles);

    function selectClip(index) {
        picker.selectedIndex = (index + clips.length) % clips.length;
        player.querySelector('video')?.pause();
        player.replaceChildren(clips[picker.selectedIndex].cloneNode(true));
        intro.querySelector('#intro-title').textContent = titles[picker.selectedIndex];
    }

    picker.addEventListener('change', () => selectClip(picker.selectedIndex));
    navigation.querySelectorAll('[data-move]').forEach(button => {
        button.addEventListener('click', () => selectClip(picker.selectedIndex + Number(button.dataset.move)));
    });
    navigation.hidden = false;
}

const gallery = document.querySelector('.activity-grid');

for (const media of document.querySelectorAll('.activities .activity-preview :is(.activity-photo, video)')) {
    const sizePreview = () => {
        const width = media.naturalWidth || media.videoWidth;
        const height = media.naturalHeight || media.videoHeight;
        if (width && height) {
            media.closest('.activity-card').style.setProperty('--ratio', Math.max(.5, Math.min(2, width / height)));
        }
    };
    sizePreview();
    media.addEventListener(media.tagName === 'VIDEO' ? 'loadedmetadata' : 'load', sizePreview, {once: true});
}

// Seek only the silent card preview. The full player still starts at the beginning.
function loadPreview(clip) {
    clip.addEventListener('loadedmetadata', () => {
        const duration = clip.duration;
        if (!Number.isFinite(duration) || duration <= 0) return;
        const seconds = Math.floor(duration);
        const label = clip.parentElement.querySelector('.activity-duration');
        label.textContent = Math.floor(seconds / 60) + ':' + String(seconds % 60).padStart(2, '0');
        label.hidden = false;
        clip.currentTime = Math.min(duration / 3, 5);
    }, {once: true});
    clip.addEventListener('seeked', () => { clip.classList.add('ready'); }, {once: true});
    clip.preload = 'metadata';
}

// Reuse the frame already loaded for the card instead of requesting another video.
function snapshot(source, maxSize) {
    const width = source?.videoWidth || source?.naturalWidth;
    const height = source?.videoHeight || source?.naturalHeight;
    if (!width || !height || source.readyState < 2) return null;
    const scale = Math.min(1, maxSize / Math.max(width, height));
    const canvas = document.createElement('canvas');
    canvas.width = Math.max(1, Math.round(width * scale));
    canvas.height = Math.max(1, Math.round(height * scale));
    const ctx = canvas.getContext('2d');
    if (!ctx) return null;
    ctx.drawImage(source, 0, 0, canvas.width, canvas.height);
    return canvas;
}

function thumbnail(card) {
    const button = document.createElement('button');
    button.type = 'button';
    button.title = card.querySelector('.activity-title').textContent;
    button.setAttribute('aria-label', card.querySelector('a').getAttribute('aria-label'));
    const photo = card.querySelector('.activity-photo');
    const preview = snapshot(photo || card.querySelector('video.ready'), 160);
    if (preview) {
        button.append(preview);
    } else if (photo) {
        const img = photo.cloneNode();
        img.alt = '';
        button.append(img);
    }
    if (card.dataset.media === 'video') button.append(card.querySelector('.activity-icon').cloneNode(true));
    return button;
}

if (gallery) {
    const cards = [...gallery.querySelectorAll('.activity-card')];
    const filters = document.querySelector('.activity-filters');
    const search = document.querySelector('[data-activity-search]');
    const empty = document.querySelector('[data-no-activities]');
    const viewer = document.querySelector('.activity-viewer');
    const frame = viewer.querySelector('.viewer-frame');
    const fullscreen = viewer.querySelector('[data-fullscreen]');
    const controls = viewer.querySelector('.viewer-navigation');
    const thumbs = viewer.querySelector('.viewer-thumbs');
    const media = viewer.querySelector('.viewer-media');
    const title = viewer.querySelector('h2');
    const position = viewer.querySelector('[data-position]');
    const arrows = viewer.querySelectorAll('[data-move]');
    let visible = [];
    let index = 0;
    let filter = 'all';

    const photoNav = gallery.closest('.production-photos')?.querySelector('.photo-navigation');
    if (photoNav) {
        const counter = photoNav.querySelector('span');
        const activePhoto = () => Math.round(gallery.scrollLeft / gallery.clientWidth);
        const updateCounter = () => {
            const label = `${activePhoto() + 1} / ${cards.length}`;
            if (counter.textContent !== label) counter.textContent = label;
        };
        photoNav.querySelectorAll('button').forEach(button => {
            button.addEventListener('click', () => {
                const next = (activePhoto() + Number(button.dataset.move) + cards.length) % cards.length;
                gallery.scrollTo({ left: next * gallery.clientWidth });
            });
        });
        gallery.addEventListener('scroll', updateCounter, { passive: true });
        updateCounter();
        photoNav.hidden = false;
    }

    const previews = gallery.querySelectorAll('.activity-preview video');
    if ('IntersectionObserver' in window) {
        const observer = new IntersectionObserver(entries => {
            for (const entry of entries) {
                if (!entry.isIntersecting) continue;
                observer.unobserve(entry.target);
                loadPreview(entry.target);
            }
        }, {rootMargin: '100px'});
        previews.forEach(clip => observer.observe(clip));
    } else previews.forEach(loadPreview);

    function filterCards() {
        const query = search?.value.trim().normalize().toLowerCase() || '';
        const counts = {all: 0, photo: 0, video: 0, text: 0};
        for (const card of cards) {
            const matches = card.querySelector('.activity-title').textContent.normalize().toLowerCase().includes(query);
            if (matches) {
                counts.all++;
                counts[card.dataset.media]++;
            }
            card.hidden = !matches || (filter !== 'all' && card.dataset.media !== filter);
        }
        for (const count of filters.querySelectorAll('button span')) {
            count.textContent = counts[count.parentElement.dataset.filter];
        }
        empty.hidden = counts[filter] > 0;
    }

    if (search && cards.length >= 6) {
        search.hidden = false;
        search.addEventListener('input', filterCards);
    }
    if (filters && cards.some(card => card.dataset.media === 'photo') && cards.some(card => card.dataset.media === 'video')) {
        for (const button of filters.querySelectorAll('button')) {
            button.append(document.createElement('span'));
        }
        filters.hidden = false;
        filters.addEventListener('click', event => {
            const selected = event.target.closest('[data-filter]');
            if (!selected) return;
            filter = selected.dataset.filter;
            for (const button of filters.querySelectorAll('button')) {
                button.setAttribute('aria-pressed', String(button === selected));
            }
            filterCards();
        });
    }
    if (filters) filterCards();

    function centerThumbnail() {
        const selected = thumbs.querySelector('[aria-current]');
        if (selected && thumbs.clientWidth) {
            thumbs.scrollLeft = selected.offsetLeft + (selected.offsetWidth - thumbs.clientWidth) / 2;
        }
    }

    // Rotation, fullscreen and late metadata can all resize the thumbnail strip.
    if ('ResizeObserver' in window) {
        new ResizeObserver(centerThumbnail).observe(thumbs);
    } else {
        window.addEventListener('resize', centerThumbnail);
    }

    function show(next) {
        index = (next + visible.length) % visible.length;
        const card = visible[index];
        title.textContent = card.querySelector('.activity-title').textContent;
        position.textContent = `${index + 1} / ${visible.length}`;
        media.querySelector('video')?.pause();
        const item = card.querySelector('template').content.firstElementChild.cloneNode(true);
        const fit = source => {
            const width = source?.videoWidth || source?.naturalWidth;
            const height = source?.videoHeight || source?.naturalHeight;
            viewer.style.setProperty('--aspect', width && height ? width / height : 16 / 9);
        };
        if (item.tagName === 'VIDEO' && !item.poster) {
            const poster = snapshot(card.querySelector('video.ready'), 720);
            if (poster) item.poster = poster.toDataURL('image/jpeg', .86);
        }
        fit(card.querySelector('video, .activity-photo'));
        item.addEventListener(item.tagName === 'VIDEO' ? 'loadedmetadata' : 'load', () => {
            if (item.isConnected) fit(item);
        }, {once: true});
        media.replaceChildren(item);
        if (!controls.hidden) {
            thumbs.querySelector('[aria-current]')?.removeAttribute('aria-current');
            const selected = thumbs.children[index];
            selected.setAttribute('aria-current', 'true');
            centerThumbnail();
        }
    }

    gallery.addEventListener('click', event => {
        const link = event.target.closest('.activity-card')?.querySelector('.activity-preview');
        if (!link || !viewer.showModal || event.ctrlKey || event.metaKey || event.shiftKey || event.altKey) return;
        if (!window.getSelection()?.isCollapsed && !event.target.closest('a')) return;
        event.preventDefault();
        intro?.querySelector('video')?.pause();
        const current = link.closest('.activity-card');
        visible = cards.filter(card => !card.hidden && card.querySelector('template'));
        controls.hidden = position.hidden = visible.length < 2;
        if (!controls.hidden) thumbs.replaceChildren(...visible.map(thumbnail));
        link.focus({preventScroll: true});
        viewer.showModal();
        show(visible.indexOf(current));
    });
    thumbs.addEventListener('click', event => {
        const button = event.target.closest('button');
        if (button && !button.hasAttribute('aria-current')) show([...thumbs.children].indexOf(button));
    });
    arrows.forEach(button => button.addEventListener('click', () => show(index + Number(button.dataset.move))));
    let start;
    media.addEventListener('touchstart', event => {
        start = event.touches.length === 1 ? event.touches[0] : null;
        if (start && event.target.matches('video') && start.clientY > event.target.getBoundingClientRect().bottom - 65) {
            start = null;
        }
    }, {passive: true});
    media.addEventListener('touchend', event => {
        if (!start || visible.length < 2) return;
        const dx = event.changedTouches[0].clientX - start.clientX;
        const dy = event.changedTouches[0].clientY - start.clientY;
        start = null;
        if (Math.abs(dx) > Math.max(48, Math.abs(dy) * 1.5)) show(index + (dx < 0 ? 1 : -1));
    });
    viewer.addEventListener('keydown', event => {
        if (event.target.closest('video') || visible.length < 2) return;
        if (['ArrowLeft', 'ArrowRight'].includes(event.key)) event.preventDefault();
        if (event.key === 'ArrowLeft') show(index - 1);
        if (event.key === 'ArrowRight') show(index + 1);
    });
    if (document.fullscreenEnabled && frame.requestFullscreen) {
        fullscreen.hidden = false;
        fullscreen.addEventListener('click', async () => {
            try {
                if (document.fullscreenElement) await document.exitFullscreen();
                else await frame.requestFullscreen();
            } catch {
                fullscreen.hidden = true;
            }
        });
        frame.addEventListener('fullscreenchange', () => {
            fullscreen.setAttribute('aria-label', document.fullscreenElement ? 'ចាកចេញពីពេញអេក្រង់' : 'ពេញអេក្រង់');
        });
    }
    viewer.querySelector('[data-close]').addEventListener('click', () => viewer.close());
    viewer.addEventListener('click', event => {
        if (event.target === viewer) viewer.close();
    });
    viewer.addEventListener('close', () => {
        if (document.fullscreenElement === frame) document.exitFullscreen();
        media.querySelector('video')?.pause();
        media.replaceChildren();
        thumbs.replaceChildren();
    });
}
