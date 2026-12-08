// Trix rich-text editor for text_block sections and CMS pages. Loaded only
// on the pages that need it (see @vite('resources/js/editor.js')).
import 'trix';
import 'trix/dist/trix.css';

// No file/image attachments: there is no media library yet, and the server
// sanitizer strips <img>/<figure> anyway. Block drops/pastes of files.
document.addEventListener('trix-file-accept', (event) => event.preventDefault());
