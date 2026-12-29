{{-- Each service's own base code, which also counts this page view, and what it does with AdTrackingPlugin::shopEvent(). --}}
@if($plugin->tracks(request()))
@if($id = $settings['meta_pixel_id'])
    <script>
        !function(f,b,e,v,n,t,s){if(f.fbq)return;n=f.fbq=function(){n.callMethod?n.callMethod.apply(n,arguments):n.queue.push(arguments)};if(!f._fbq)f._fbq=n;n.push=n;n.loaded=!0;n.version='2.0';n.queue=[];t=b.createElement(e);t.async=!0;t.src=v;s=b.getElementsByTagName(e)[0];s.parentNode.insertBefore(t,s)}(window,document,'script','https://connect.facebook.net/en_US/fbevents.js');
        fbq('set', 'autoConfig', false, @js($id)); // no button clicks or page contents, only what is sent here
        fbq('init', @js($id));
        fbq('track', 'PageView');
        document.addEventListener('plugin:ad-tracking', function (e) {
            var event = e.detail.meta;
            if (event) fbq('track', event[0], event[1], event[2] ? { eventID: event[2] } : {});
        });
    </script>
@endif
@if($id = $settings['google_analytics_id'])
    <script async src="https://www.googletagmanager.com/gtag/js?id={{ $id }}"></script>
    <script>
        window.dataLayer = window.dataLayer || [];
        function gtag(){dataLayer.push(arguments);}
        gtag('js', new Date());
        gtag('config', @js($id));
        document.addEventListener('plugin:ad-tracking', function (e) {
            var event = e.detail.google;
            if (event) gtag('event', event[0], event[1]);
        });
    </script>
@endif
@if($id = $settings['tiktok_pixel_id'])
    <script>
        !function(w,d,t){w.TiktokAnalyticsObject=t;var ttq=w[t]=w[t]||[];ttq.methods=["page","track","identify","instances","debug","on","off","once","ready","alias","group","enableCookie","disableCookie","holdConsent","revokeConsent","grantConsent"],ttq.setAndDefer=function(t,e){t[e]=function(){t.push([e].concat(Array.prototype.slice.call(arguments,0)))}};for(var i=0;i<ttq.methods.length;i++)ttq.setAndDefer(ttq,ttq.methods[i]);ttq.instance=function(t){for(var e=ttq._i[t]||[],n=0;n<ttq.methods.length;n++)ttq.setAndDefer(e,ttq.methods[n]);return e},ttq.load=function(e,n){var r="https://analytics.tiktok.com/i18n/pixel/events.js";ttq._i=ttq._i||{},ttq._i[e]=[],ttq._i[e]._u=r,ttq._t=ttq._t||{},ttq._t[e]=+new Date,ttq._o=ttq._o||{},ttq._o[e]=n||{};n=document.createElement("script");n.type="text/javascript",n.async=!0,n.src=r+"?sdkid="+e+"&lib="+t;e=document.getElementsByTagName("script")[0];e.parentNode.insertBefore(n,e)}}(window,document,'ttq');
        ttq.load(@js($id));
        ttq.page();
        document.addEventListener('plugin:ad-tracking', function (e) {
            var event = e.detail.tiktok;
            if (event) ttq.track(event[0], event[1], event[2] ? { event_id: event[2] } : {});
        });
    </script>
@endif
@endif
