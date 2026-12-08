{{--
    Renders resolved sections (App\Services\Storefront\SectionRenderer) in
    order. Shared by the homepage and CMS pages. A hero_slider is skipped
    here: the including view renders it full-width in the 'hero' slot.
    Expects $sections, $tenant and (optionally) $wishlistProductIds.
--}}
@php($wishlistProductIds = $wishlistProductIds ?? [])
@foreach($sections as $section)
    @switch($section['type'])
        @case('hero_slider')
            {{-- rendered separately via @yield('hero'), full-bleed --}}
            @break

        @case('product_carousel')
            <x-storefront.product-carousel :title="$section['title']" :subtitle="$section['subtitle']" :products="$section['data']['products']" :wishlist-product-ids="$wishlistProductIds" />
            @break

        @case('category_showcase')
            <x-storefront.category-showcase :title="$section['title']" :subtitle="$section['subtitle']" :items="$section['data']['items']" />
            @break

        @case('tabbed_product_group')
            <x-storefront.tabbed-product-group :title="$section['title']" :subtitle="$section['subtitle']" :tabs="$section['data']['tabs']" :wishlist-product-ids="$wishlistProductIds" />
            @break

        @case('testimonials')
            <x-storefront.testimonials-carousel :title="$section['title']" :subtitle="$section['subtitle']" :testimonials="$section['data']['testimonials']" />
            @break

        @case('image_gallery')
            <x-storefront.image-gallery :title="$section['title']" :subtitle="$section['subtitle']" :images="$section['data']['images']" />
            @break

        @case('text_block')
            <x-storefront.text-block :title="$section['title']" :subtitle="$section['subtitle']" :html="$section['data']['html']" />
            @break

        @case('image_text')
            <x-storefront.image-text :title="$section['title']" :subtitle="$section['subtitle']" :data="$section['data']" />
            @break

        @case('video')
            <x-storefront.video-embed :title="$section['title']" :subtitle="$section['subtitle']" :src="$section['data']['src']" :caption="$section['data']['caption']" />
            @break

        @case('divider')
            <x-storefront.divider :style="$section['data']['style']" :size="$section['data']['size']" />
            @break

        @case('seo_block')
            <x-storefront.seo-block :tenant="$tenant" />
            @break
    @endswitch
@endforeach
