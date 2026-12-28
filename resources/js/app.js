import './bootstrap';
import { initAllSortables } from './sortable-list';
import { initMediaPicker } from './media-picker';
import { initClientMenu } from './client-menu';

document.addEventListener('DOMContentLoaded', () => {
    initAllSortables();
    initMediaPicker();
    initClientMenu();
});
