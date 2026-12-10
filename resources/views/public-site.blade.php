<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" dir="{{ \App\Support\Locales::direction() }}" class="ps-html" translate="no">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="index, follow">
    <meta name="google" content="notranslate">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <title inertia>Technofog Digital Drive</title>

    <script>
        (function () {
            try {
                document.documentElement.classList.remove('dark');
            } catch (e) {}
        })();
    </script>

    <link rel="icon" type="image/jpeg" href="/images/technofog-logo2.png">
    <link rel="shortcut icon" type="image/jpeg" href="/images/technofog-logo2.png">
    <link rel="apple-touch-icon" href="/images/technofog-logo2.png">

    @routes
    @vite(['resources/js/public.js', "resources/js/Pages/{$page['component']}.vue"])
    @inertiaHead
</head>
<body class="ps-body">
    @inertia
</body>
</html>
