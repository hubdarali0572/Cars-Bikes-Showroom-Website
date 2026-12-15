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

    <style scoped>

/* clients */

.clients-marquee {
    overflow: hidden;
    -webkit-mask-image: linear-gradient(to right, transparent, #000 6%, #000 94%, transparent);
    mask-image: linear-gradient(to right, transparent, #000 6%, #000 94%, transparent);
}

.clients-track {
    display: flex;
    align-items: stretch;
    width: max-content;
    padding: 1rem 0 2rem;
    animation: clients-scroll 50s linear infinite;
}

/* stop when the mouse is over the marquee */
.clients-marquee:hover .clients-track {
    animation-play-state: paused;
}

/* right to left: start at 0, end shifted left by half */
@keyframes clients-scroll {
    from { transform: translateX(0); }
    to   { transform: translateX(-50%); }
}

@media (prefers-reduced-motion: reduce) {
    .clients-track { animation: none; }
    .clients-marquee { overflow-x: auto; }
}

/* gallerys */
.gallery-mask {
    -webkit-mask-image: linear-gradient(to right, transparent, #000 5%, #000 95%, transparent);
    mask-image: linear-gradient(to right, transparent, #000 5%, #000 95%, transparent);
}

/* extra padding so the hover shadow is not clipped */
.marquee {
    overflow: hidden;
    padding: 1.75rem 0 2.5rem;
}
.marquee-track {
    display: flex;
    align-items: flex-start; /* cards keep their own height, no stretching */
    width: max-content;
}
.marquee-right { animation: marquee-right 45s linear infinite; }
.marquee-left  { animation: marquee-left 45s linear infinite; }
.marquee:hover .marquee-track { animation-play-state: paused; }

@keyframes marquee-left {
    from { transform: translateX(0); }
    to   { transform: translateX(-50%); }
}
@keyframes marquee-right {
    from { transform: translateX(-50%); }
    to   { transform: translateX(0); }
}

/* entrance animation (runs on load and when the filter changes) */
.gallery-enter {
    opacity: 0;
    animation: gallery-in 0.8s cubic-bezier(0.22, 1, 0.36, 1) forwards;
}
@keyframes gallery-in {
    from { opacity: 0; transform: translateY(28px); }
    to   { opacity: 1; transform: translateY(0); }
}

/* card: neutral background (no white ever shows), layered shadow on hover */
.gallery-card {
    background: linear-gradient(180deg, #e5e7eb, #cbd5e1);
    box-shadow:
        0 1px 2px rgba(2, 16, 28, 0.06),
        0 8px 20px -8px rgba(2, 16, 28, 0.18);
    transition:
        transform 0.5s cubic-bezier(0.22, 1, 0.36, 1),
        box-shadow 0.5s ease;
}
.gallery-card:hover,
.gallery-card:focus-visible {
    transform: translateY(-10px) scale(1.03);
    box-shadow:
        0 0 0 1px rgba(8, 112, 189, 0.25),
        0 12px 24px -8px rgba(2, 16, 28, 0.3),
        0 30px 60px -18px rgba(8, 112, 189, 0.45);
}

.gallery-img {
    display: block;
    width: 100%;
    height: 100%;
    object-fit: cover;
}

/* shine sweep */
.gallery-shine {
    background: linear-gradient(
        115deg,
        transparent 35%,
        rgba(255, 255, 255, 0.45) 50%,
        transparent 65%
    );
    transform: translateX(-120%);
    transition: transform 0.9s ease;
}
.gallery-card:hover .gallery-shine {
    transform: translateX(120%);
}

@media (prefers-reduced-motion: reduce) {
    .marquee-track { animation: none; }
    .gallery-enter { animation: none; opacity: 1; }
    .gallery-card, .gallery-shine { transition: none; }
}
</style>
</head>
<body class="ps-body">
    @inertia
</body>
</html>
