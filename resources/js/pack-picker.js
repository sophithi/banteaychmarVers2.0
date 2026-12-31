const picker = document.querySelector('.pack-picker');
const trigger = document.querySelector('[data-open-packs]');

if (picker?.showModal && trigger) {
    const select = picker.querySelector('select');
    const products = picker.querySelectorAll('[data-pack-product]');
    function showSelection() {
        for (const product of products) {
            product.hidden = product.dataset.packProduct !== select.value;
        }
    }
    select.addEventListener('change', showSelection);
    trigger.setAttribute('aria-haspopup', 'dialog');
    trigger.addEventListener('click', event => {
        if (event.ctrlKey || event.metaKey || event.shiftKey || event.altKey) return;
        event.preventDefault();
        showSelection();
        picker.showModal();
    });
}
