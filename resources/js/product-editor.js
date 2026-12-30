function updatePackSummaries(rows) {
    const packs = rows.map(row => ({
        row,
        amount: row.querySelector('[data-amount]').value,
        unit: row.querySelector('[data-unit]').value.trim(),
        count: row.querySelector('[data-case]').value,
    }));

    for (const {row, amount, unit, count} of packs) {
        const summary = row.querySelector('output');
        const size = amount && unit ? amount + ' ' + unit : '';
        const caseSize = count ? '1 កេស = ' + count + ' កញ្ចប់' : '';
        // A legacy row may describe the case itself, e.g. “10 packs” and 10 packs per case.
        const caseRow = count && Number(amount) === Number(count) && /^(កញ្ចប់|packs?|packets?)$/i.test(unit);
        summary.value = caseRow ? caseSize : [caseSize, size].filter(Boolean).join(' × ');
        summary.hidden = !summary.value;
        row.querySelector('.pack-warning').hidden = !caseRow || !packs.some(other =>
            other.row !== row && other.count === count && other.amount && other.unit);
    }
}

function preparePhoto(row, refresh) {
    const input = row.querySelector('input[type=file]');
    const preview = row.querySelector('[data-photo-preview]');
    const cancel = row.querySelector('[data-clear-photo]');
    const update = () => {
        const file = input.files[0];
        if (preview.src) URL.revokeObjectURL(preview.src);
        preview.removeAttribute('src');
        preview.hidden = cancel.hidden = !file;
        if (file) preview.src = URL.createObjectURL(file);
        row.querySelector('[data-photo-name]').textContent = file?.name ?? '';
        refresh();
    };
    input.addEventListener('change', update);
    cancel.addEventListener('click', () => {
        input.value = '';
        update();
        input.focus();
    });
    if (input.files.length) update();
}

for (const add of document.querySelectorAll('[data-add]')) {
    const list = document.getElementById(add.dataset.add);
    const photos = list.id === 'images';
    const order = row => row.querySelector('[data-order]');
    const activeRows = () => [...list.children].filter(row => !row.querySelector('[data-remove]').checked);
    const hasPhoto = row => row.querySelector('[data-replace]') || row.querySelector('input[type=file]').files.length;

    function refresh() {
        const active = activeRows();
        const cover = photos && active.find(hasPhoto);
        for (const [index, row] of active.entries()) {
            row.querySelectorAll('[data-position]').forEach(el => { el.textContent = index + 1; });
            row.querySelector('[data-move=up]').disabled = index === 0;
            row.querySelector('[data-move=down]').disabled = index === active.length - 1;
            if (photos) {
                row.querySelector('[data-cover]').hidden = row !== cover;
                row.querySelector('[data-move=first]').hidden = row === cover || !hasPhoto(row);
            }
        }
        if (!photos) updatePackSummaries(active);
    }

    function prepare(row) {
        row.querySelector('.child-order').hidden = true;
        order(row).type = 'hidden';
        row.querySelectorAll('[data-move]').forEach(button => { button.hidden = false; });
        const remove = row.querySelector('[data-remove]');
        function toggleRemoval() {
            if (remove.checked) {
                const description = row.querySelector('input[name$="[label]"], input[name$="[alt]"]').value;
                row.querySelectorAll('[data-position]').forEach(el => { el.textContent = description; });
            }
            // Keep the ID, flag and typed values available for undo after a validation error.
            for (const input of row.querySelectorAll('input:not([type=hidden]):not([data-remove])')) {
                if (input.type === 'file') input.disabled = remove.checked;
                else input.readOnly = remove.checked;
            }
            refresh();
        }
        remove.addEventListener('change', toggleRemoval);
        if (remove.checked) toggleRemoval();
        if (photos) preparePhoto(row, refresh);
    }

    const initial = [...list.children];
    // Restore the requested order if another field failed validation.
    initial.sort((a, b) => Number(order(a).value) - Number(order(b).value));
    list.append(...initial);
    initial.forEach(prepare);
    list.classList.add('media-ready');
    refresh();

    const numberRows = () => [...list.children].forEach((row, i) => { order(row).value = i; });
    list.addEventListener('click', event => {
        const move = event.target.closest('[data-move]')?.dataset.move;
        if (!move) return;
        const row = event.target.closest('.child');
        const active = activeRows();
        const index = active.indexOf(row);
        if (move === 'first') list.prepend(row);
        if (move === 'up') active[index - 1].before(row);
        if (move === 'down') active[index + 1].after(row);
        numberRows();
        refresh();
        row.querySelector('[data-move]:not([hidden]):enabled')?.focus({preventScroll: true});
        row.scrollIntoView({block: 'nearest'});
    });
    if (!photos) list.addEventListener('input', event => {
        if (event.target.matches('[data-amount], [data-unit], [data-case]')) updatePackSummaries(activeRows());
    });

    add.addEventListener('click', () => {
        const row = document.getElementById(list.id + '-template').content.firstElementChild.cloneNode(true);
        const index = list.children.length;
        row.querySelectorAll('input').forEach(input => {
            input.name = input.name.replace('ROW_INDEX', index);
        });
        const nextOrder = Math.max(-1, ...[...list.children].map(el => Number(order(el).value))) + 1;
        order(row).value = nextOrder;
        list.append(row);
        if (nextOrder > 999999) numberRows();
        prepare(row);
        refresh();
        row.querySelector('.photo-fields input, .pack-fields input').focus();
    });
}
