{{-- This page in the other language, for stores that have two. $class: how the link looks. --}}
@foreach(\App\Support\StoreLanguage::choices() as $code => $url)
@continue($code === \App\Support\StoreLanguage::current())
<a href="{{ $url }}" lang="{{ $code }}" hreflang="{{ $code }}" dir="{{ \App\Support\StoreLanguage::ALL[$code][1] }}" class="{{ $class }}">{{ \App\Support\StoreLanguage::ALL[$code][0] }}</a>
@endforeach
