<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" dir="{{ \App\Support\Locales::direction() }}" translate="no"
    class="overflow-x-hidden">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="{{ __('ui.public.home_description') }}">
    <meta name="robots" content="index, follow">
    <meta name="google" content="notranslate">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">

    <title inertia>{{ config('app.name', 'Technofog Digital Drive') }}</title>

    {{-- Favicon: Technofog logo --}}
    <link rel="icon" type="image/png" href="/images/technofog-logo2.png">
    <link rel="shortcut icon" type="image/png" href="/images/technofog-logo2.png">
    <link rel="apple-touch-icon" href="/images/technofog-logo2.png">

    {{-- Apply theme before paint to avoid flash of incorrect theme --}}
    <script>
        (function () {
            try {
                var theme = localStorage.getItem('theme');
                if (theme === 'dark' || (!theme && window.matchMedia('(prefers-color-scheme: dark)').matches)) {
                    document.documentElement.classList.add('dark');
                } else {
                    document.documentElement.classList.remove('dark');
                }
            } catch (e) { }
        })();
    </script>

    <!-- Fonts are self-hosted (see resources/css/fonts.css) to avoid a
         render-blocking third-party stylesheet on first paint. -->

    <!-- Scripts -->
    @routes
    @vite(['resources/js/app.js', "resources/js/Pages/{$page['component']}.vue"])
    @inertiaHead
</head>

<body class="font-sans antialiased overflow-x-hidden">
    @inertia
</body>

</html>
