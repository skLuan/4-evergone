{{--
    Analítica: solo producción. Con GTM, GA4 se configura dentro de GTM; cargar los dos aquí
    contaría cada visita dos veces.
--}}
@if ($gtm = config('site.analytics.gtm'))
    <script>(function(w,d,s,l,i){w[l]=w[l]||[];w[l].push({'gtm.start':new Date().getTime(),event:'gtm.js'});var f=d.getElementsByTagName(s)[0],j=d.createElement(s);j.async=true;j.src='https://www.googletagmanager.com/gtm.js?id='+i;f.parentNode.insertBefore(j,f);})(window,document,'script','dataLayer',@js($gtm));</script>
@elseif ($ga4 = config('site.analytics.ga4'))
    <script async src="https://www.googletagmanager.com/gtag/js?id={{ $ga4 }}"></script>
    <script>window.dataLayer=window.dataLayer||[];function gtag(){dataLayer.push(arguments);}gtag('js',new Date());gtag('config',@js($ga4));</script>
@endif
