{{-- What the store's plugins add to the <head>, then what the last request had for their scripts (Plugin::shopEvent). Prints nothing when there is nothing. --}}
@php $storePlugins = app(\App\Plugins\StorePlugins::class); @endphp
@foreach($storePlugins->on() as $plugin)
@if($plugin->headView())
@include($plugin->headView(), ['settings' => $storePlugins->settings($plugin)])
@endif
@endforeach
@if($pluginEvents = session('plugin_events'))
    <script>
@foreach($pluginEvents as $key => $detail)
        document.dispatchEvent(new CustomEvent(@js("plugin:{$key}"), { detail: @js($detail) }));
@endforeach
    </script>
@endif
