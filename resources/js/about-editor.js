import Quill from 'quill';
import 'quill/dist/quill.snow.css';

const plain = document.querySelector('#about-text');
const format = document.querySelector('#about-format');
const editor = new Quill('#about-editor', {
    theme: 'snow',
    formats: ['bold', 'list', 'align'],
    modules: { toolbar: [['bold'], [{list: 'bullet'}, {list: 'ordered'}], [{align: []}], ['clean']] },
});
editor.root.setAttribute('aria-labelledby', 'about-label');
let ops;
try { ops = JSON.parse(format.value); } catch { ops = null; }
if (Array.isArray(ops) && ops.every(op => typeof op?.insert === 'string')) {
    editor.setContents(ops.map(({insert, attributes}) => ({
        insert,
        attributes: {
            ...(attributes?.bold === true && {bold: true}),
            ...(['bullet', 'ordered'].includes(attributes?.list) && {list: attributes.list}),
            ...(['center', 'right', 'justify'].includes(attributes?.align) && {align: attributes.align}),
        },
    })));
}
if (editor.getText().trim() !== plain.value.trim()) editor.setText(plain.value);
plain.hidden = true;
plain.style.display = 'none';
const sync = () => {
    plain.value = editor.getText().slice(0, -1);
    format.value = JSON.stringify(editor.getContents().ops);
};
editor.on('text-change', sync);
sync();
format.disabled = false;

const picker = document.querySelector('.about-picker input');
const preview = document.querySelector('#about-preview');
picker.addEventListener('change', () => {
    for (const img of preview.children) URL.revokeObjectURL(img.src);
    preview.replaceChildren();
    for (const file of picker.files) {
        const img = new Image();
        img.src = URL.createObjectURL(file);
        img.alt = file.name;
        preview.append(img);
    }
});
