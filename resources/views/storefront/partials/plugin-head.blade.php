{{-- What the store's plugins add to the <head>. Prints nothing when none do. --}}
@php $storePlugins = app(\App\Plugins\StorePlugins::class); @endphp
@foreach($storePlugins->on() as $plugin)
@if($plugin->headView())
@include($plugin->headView(), ['settings' => $storePlugins->settings($plugin)])
@endif
@endforeach
