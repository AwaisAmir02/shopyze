/* SEO Tools: the search result preview follows the title and description as they are typed. */
const form = document.querySelector('[data-search-appearance]');
const title = form.elements.title;
const description = form.elements.description;

function preview() {
    const { autoTitle, autoDescription, titleSuffix } = form.dataset;
    form.querySelector('[data-preview-title]').textContent = (title.value.trim() || autoTitle) + titleSuffix;
    form.querySelector('[data-preview-description]').textContent = description.value.trim() || autoDescription;
}

title.addEventListener('input', preview);
description.addEventListener('input', preview);
preview();
