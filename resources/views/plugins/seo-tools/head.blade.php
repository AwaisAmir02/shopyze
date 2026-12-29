@foreach(\App\Plugins\SeoTools\SeoToolsPlugin::VERIFICATION_TAGS as $setting => $name)
@if($settings[$setting])
    <meta name="{{ $name }}" content="{{ $settings[$setting] }}">
@endif
@endforeach
