{{-- What happens to links to the old URL when a page's URL is changed. --}}
{{ app(\App\Plugins\SeoTools\Redirects::class)->areOn() ? 'If you change it, SEO Tools leads visitors from the old URL to the new one.' : 'Changing it breaks existing links to the old URL.' }}
