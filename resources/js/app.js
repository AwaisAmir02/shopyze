import './bootstrap';
import { initAllSortables } from './sortable-list';
import { initMediaPicker } from './media-picker';
import { initClientMenu } from './client-menu';
import { initBuyForms } from './buy-forms';
import { initBulkSelect } from './bulk-select';
import { initLineCharts } from './line-chart';
import { initRepeatRows } from './repeat-rows';
import { initAdminSearch } from './admin-search';
import { initGoodsLists } from './goods-list';
import { initOrderForms } from './order-form';
import { initCountdowns } from './countdown';
import { initShowWhen, initCheckLists } from './form-options';

document.addEventListener('DOMContentLoaded', () => {
    initAllSortables();
    initMediaPicker();
    initClientMenu();
    initBuyForms();
    initBulkSelect();
    initLineCharts();
    initRepeatRows();
    initAdminSearch();
    initGoodsLists();
    initOrderForms();
    initCountdowns();
    initShowWhen();
    initCheckLists();
});
