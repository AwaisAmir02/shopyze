import './bootstrap';
import { initAllSortables } from './sortable-list';
import { initMediaPicker } from './media-picker';

document.addEventListener('DOMContentLoaded', () => {
    initAllSortables();
    initMediaPicker();
});
