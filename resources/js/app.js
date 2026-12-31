import './activities.js';
import './pack-picker.js';
import { handleVideoUpload } from './video-upload.js';
import './admin-media.js';
import './product-editor.js';
if (document.querySelector('#about-editor')) import('./about-editor.js');

const refreshCaptcha = document.querySelector('[data-refresh-captcha]');
refreshCaptcha?.addEventListener('click', async event => {
    event.preventDefault();
    if (refreshCaptcha.hasAttribute('aria-disabled')) return;
    const form = refreshCaptcha.closest('form');
    const submit = form.querySelector('button');
    const feedback = form.querySelector('#captcha-feedback');
    refreshCaptcha.setAttribute('aria-disabled', 'true');
    submit.disabled = true;
    feedback.textContent = '';
    try {
        const response = await fetch(refreshCaptcha.dataset.refreshCaptcha, {
            method: 'POST',
            headers: {'Accept': 'application/json', 'X-CSRF-TOKEN': form.elements._token.value},
            body: new URLSearchParams({captcha_id: form.elements.captcha_id.value}),
        });
        if (!response.ok) throw new Error();
        const {id, image} = await response.json();
        form.elements.captcha_id.value = id;
        form.querySelector('.captcha-challenge img').src = image;
        form.elements.captcha.value = '';
        form.elements.captcha.focus();
    } catch {
        feedback.textContent = 'មិនអាចប្ដូរលេខបានទេ។ សូមផ្ទុកទំព័រឡើងវិញ។';
    } finally {
        refreshCaptcha.removeAttribute('aria-disabled');
        submit.disabled = false;
    }
});

const pdfCovers = document.querySelectorAll('[data-preview-pdf]');
if (pdfCovers.length && 'IntersectionObserver' in window) {
    const observer = new IntersectionObserver(entries => {
        for (const { isIntersecting, target } of entries) {
            if (!isIntersecting) continue;
            observer.unobserve(target);
            import('./certificate-preview.js')
                .then(({ renderCover }) => renderCover(target))
                .catch(() => {
                    // Keep the original PDF link available if rendering is unsupported.
                });
        }
    }, { rootMargin: '250px' });
    pdfCovers.forEach(cover => observer.observe(cover));
}

const menu = document.querySelector('.menu');
if (menu) {
    const links = document.getElementById(menu.getAttribute('aria-controls'));
    const isOpen = () => menu.getAttribute('aria-expanded') === 'true';
    const toggleMenu = open => {
        menu.setAttribute('aria-expanded', String(open));
        links.classList.toggle('open', open);
    };
    const closeOutside = event => {
        if (isOpen() && !menu.contains(event.target) && !links.contains(event.target)) {
            toggleMenu(false);
        }
    };

    menu.addEventListener('click', () => toggleMenu(!isOpen()));
    // The admin header has a separate site link between the toggle and the menu.
    menu.addEventListener('keydown', event => {
        if (event.key !== 'Tab' || event.shiftKey || !isOpen()) return;
        const first = links.querySelector('a:not(.admin-brand)');
        if (first) {
            event.preventDefault();
            first.focus();
        }
    });
    links.addEventListener('click', event => {
        if (isOpen() && event.target.closest('a')) toggleMenu(false);
    });
    document.addEventListener('click', closeOutside);
    document.addEventListener('focusin', closeOutside);
    document.addEventListener('keydown', event => {
        if (event.key === 'Escape' && isOpen()) {
            toggleMenu(false);
            menu.focus();
        }
    });
    window.matchMedia('(min-width: 1100px)').addEventListener('change', () => toggleMenu(false));
}

const story = document.querySelector('.story-gallery');
if (story) {
    const slides = story.querySelector('.story-slides');
    const controls = story.querySelector('.story-controls');
    const dots = story.querySelectorAll('.story-dots span');
    const status = story.querySelector('[data-slide-status]');
    const total = slides.children.length;
    const current = () => Math.round(slides.scrollLeft / slides.clientWidth);
    let active = -1;

    function updateSlide() {
        const index = current();
        if (index === active || !slides.children[index]) return;
        active = index;
        dots.forEach((dot, i) => dot.classList.toggle('active', i === index));
        status.textContent = `រូបភាពទី ${index + 1} / ${total} · ${slides.children[index].alt}`;
    }

    function moveSlide(step) {
        const next = (current() + step + total) % total;
        slides.scrollTo({ left: next * slides.clientWidth });
    }

    controls.querySelectorAll('button').forEach(button => {
        button.addEventListener('click', () => moveSlide(Number(button.dataset.shift)));
    });
    story.addEventListener('keydown', event => {
        if (event.key !== 'ArrowLeft' && event.key !== 'ArrowRight') return;
        event.preventDefault();
        moveSlide(event.key === 'ArrowLeft' ? -1 : 1);
    });
    slides.addEventListener('scroll', updateSlide, { passive: true });
    controls.hidden = false;
    updateSlide();
}

const gallery = document.querySelector('.product-gallery');
gallery?.querySelector('.thumbs')?.addEventListener('click', event => {
    const button = event.target.closest('button');
    if (!button) return;
    const photo = button.querySelector('img');
    const main = gallery.querySelector('#main-photo');
    main.dataset.pack = photo.dataset.pack;
    main.src = photo.src;
    main.alt = photo.alt;
    main.closest('a').href = photo.src;
    gallery.querySelectorAll('.thumbs button').forEach(item => item.setAttribute('aria-pressed', String(item === button)));
});

document.addEventListener('submit', event => {
    const form = event.target;
    let message = form.dataset.confirm;
    const replacing = [...form.querySelectorAll('[data-replace]:enabled')].some(input => input.files.length ||
        (input.name === 'video' && form.elements.video_url?.value));
    if (replacing || form.querySelector('[data-remove]:checked') || form.querySelector('select[name=status]')?.value === 'archived') {
        message = 'តើអ្នកចង់រក្សាទុកការកែប្រែ រួមទាំងការលុប ការជំនួស ឬការផ្លាស់ទៅបណ្ណសារដែរឬទេ?';
    }
    if (message && !window.confirm(message)) {
        event.preventDefault();
        return;
    }
    handleVideoUpload(event);
});
