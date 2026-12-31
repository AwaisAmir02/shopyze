// Trix rich-text editor for text_block sections and CMS pages. Loaded only
// on the pages that need it (see @vite('resources/js/editor.js')).
import 'trix';
import 'trix/dist/trix.css';

// Images come only from the store's media library, through the "Image"
// toolbar button below. Files dropped or pasted into the editor are refused:
// they would never be uploaded, and the server sanitizer (App\Support\RichText)
// keeps an <img> only when its src is this store's own /storage/uploads/ path.
document.addEventListener('trix-file-accept', (event) => event.preventDefault());

const IMAGE_ICON = '<svg width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><rect x="3" y="4" width="18" height="16" rx="2"/><circle cx="9" cy="10" r="2"/><path d="m21 16-5-5-9 9"/></svg>';

document.addEventListener('trix-initialize', (event) => {
    const editorElement = event.target;
    const toolbar = editorElement.toolbarElement;
    if (!toolbar || toolbar.querySelector('[data-library-image]')) return;

    const group = document.createElement('span');
    group.className = 'trix-button-group trix-button-group--library';
    const button = document.createElement('button');
    button.type = 'button';
    button.className = 'trix-button';
    button.dataset.libraryImage = '';
    button.title = 'Insert an image from the media library';
    button.tabIndex = -1;
    button.innerHTML = IMAGE_ICON;
    button.style.display = 'inline-flex';
    button.style.alignItems = 'center';
    button.style.justifyContent = 'center';
    group.append(button);
    (toolbar.querySelector('.trix-button-row') ?? toolbar).insertBefore(group, toolbar.querySelector('.trix-button-group-spacer'));

    button.addEventListener('click', () => {
        if (!window.ShopyzeMedia) return;
        window.ShopyzeMedia.open((asset) => {
            const attachment = new window.Trix.Attachment({
                url: asset.url,
                href: null,
                contentType: asset.mime,
                width: asset.width ?? undefined,
                height: asset.height ?? undefined,
            });
            editorElement.editor.insertAttachment(attachment);
            editorElement.focus();
        });
    });
});

// "120 / 300" under an editor with a limit: what a shopper sees counts, as in App\Support\RichText::plainText().
const countText = (event) => {
    const counter = document.querySelector(`[data-text-count="${CSS.escape(event.target.getAttribute('input'))}"]`);
    if (!counter) return;
    const length = event.target.editor.getDocument().toString().replace(/\uFFFC/g, ' ').trim().replace(/\s+/g, ' ').length;
    counter.hidden = false;
    counter.textContent = `${length} / ${counter.dataset.max}`;
    counter.toggleAttribute('data-over', length > Number(counter.dataset.max));
};
document.addEventListener('trix-initialize', countText);
document.addEventListener('trix-change', countText);
