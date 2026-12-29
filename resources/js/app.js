import './bootstrap';
import { initAllSortables } from './sortable-list';
import { initMediaPicker } from './media-picker';
import { initClientMenu } from './client-menu';
import { initBuyForms } from './buy-forms';

document.addEventListener('DOMContentLoaded', () => {
    initAllSortables();
    initMediaPicker();
    initClientMenu();
    initBuyForms();
});
