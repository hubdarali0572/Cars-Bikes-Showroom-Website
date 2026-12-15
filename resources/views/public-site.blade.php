<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" dir="{{ \App\Support\Locales::direction() }}"
    class="ps-html" translate="no">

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
            } catch (e) { }
        })();
    </script>

    <link rel="icon" type="image/jpeg" href="/images/technofog-logo2.png">
    <link rel="shortcut icon" type="image/jpeg" href="/images/technofog-logo2.png">
    <link rel="apple-touch-icon" href="/images/technofog-logo2.png">

    @routes
    @vite(['resources/js/public.js', "resources/js/Pages/{$page['component']}.vue"])
    @inertiaHead

    <style scoped>
        /* clients  home page*/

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
            from {
                transform: translateX(0);
            }

            to {
                transform: translateX(-50%);
            }
        }

        @media (prefers-reduced-motion: reduce) {
            .clients-track {
                animation: none;
            }

            .clients-marquee {
                overflow-x: auto;
            }
        }

        /* gallerys home page */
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
            align-items: flex-start;
            /* cards keep their own height, no stretching */
            width: max-content;
        }

        .marquee-right {
            animation: marquee-right 45s linear infinite;
        }

        .marquee-left {
            animation: marquee-left 45s linear infinite;
        }

        .marquee:hover .marquee-track {
            animation-play-state: paused;
        }

        @keyframes marquee-left {
            from {
                transform: translateX(0);
            }

            to {
                transform: translateX(-50%);
            }
        }

        @keyframes marquee-right {
            from {
                transform: translateX(-50%);
            }

            to {
                transform: translateX(0);
            }
        }

        /* entrance animation (runs on load and when the filter changes) */
        .gallery-enter {
            opacity: 0;
            animation: gallery-in 0.8s cubic-bezier(0.22, 1, 0.36, 1) forwards;
        }

        @keyframes gallery-in {
            from {
                opacity: 0;
                transform: translateY(28px);
            }

            to {
                opacity: 1;
                transform: translateY(0);
            }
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
            background: linear-gradient(115deg,
                    transparent 35%,
                    rgba(255, 255, 255, 0.45) 50%,
                    transparent 65%);
            transform: translateX(-120%);
            transition: transform 0.9s ease;
        }

        .gallery-card:hover .gallery-shine {
            transform: translateX(120%);
        }

        @media (prefers-reduced-motion: reduce) {
            .marquee-track {
                animation: none;
            }

            .gallery-enter {
                animation: none;
                opacity: 1;
            }

            .gallery-card,
            .gallery-shine {
                transition: none;
            }
        }

        .gx-row:hover .marquee-track {
            animation-play-state: paused;
        }

        .gx-row:hover .gx-card:not(:hover) {
            filter: saturate(0.4) brightness(0.85);
        }

        .gx-card {
            cursor: default;
            perspective: 900px;
            transition: filter 0.4s;
        }

        .gx-inner {
            transform: translateY(var(--lift, 0)) rotateX(var(--rx, 0deg)) rotateY(var(--ry, 0deg));
            transition: transform 0.25s ease-out, box-shadow 0.4s;
            background: linear-gradient(135deg, #bae6fd, #e2e8f0 45%, #0870bd);
            box-shadow: 0 12px 24px -18px rgba(2, 16, 28, 0.6);
        }

        .gx-card:hover .gx-inner {
            --lift: -6px;
            background: conic-gradient(from var(--gx-angle), #38bdf8, #0870bd, #02101c, #fbbf24, #38bdf8);
            animation: gx-spin 3s linear infinite;
            box-shadow: 0 18px 28px -14px rgba(8, 112, 189, 0.8);
        }

        @property --gx-angle {
            syntax: "<angle>";
            initial-value: 0deg;
            inherits: false;
        }

        @keyframes gx-spin {
            to {
                --gx-angle: 360deg;
            }
        }

        .gx-shine {
            position: absolute;
            top: 0;
            bottom: 0;
            left: -60%;
            width: 40%;
            pointer-events: none;
            transform: skewX(-20deg);
            background: linear-gradient(90deg, transparent, rgba(255, 255, 255, 0.35), transparent);
        }

        .gx-card:hover .gx-shine {
            left: 130%;
            transition: left 0.9s ease;
        }

        @media (prefers-reduced-motion: reduce) {
            .gx-card * {
                transition: none !important;
            }

            .gx-inner {
                transform: none;
                animation: none !important;
            }
        }

        /* client pages */

        /* Pause scrolling while reading a card */
        .clients-marquee:hover .clients-track {
            animation-play-state: paused;
        }

        .client-card {
            overflow: hidden;
            background: #e2e8f0;
            box-shadow: 0 12px 30px -20px rgba(2, 16, 28, 0.45);
            transition: transform 0.45s cubic-bezier(0.2, 0.8, 0.2, 1), box-shadow 0.45s;
        }

        .client-card:hover {
            transform: translateY(-10px);
            box-shadow: 0 26px 40px -22px rgba(8, 112, 189, 0.7);
        }

        .card-border {
            position: absolute;
            inset: -60%;
            background: conic-gradient(transparent 0 55%, #38bdf8, #0870bd, #02101c, transparent 90%);
            opacity: 0;
            transition: opacity 0.4s;
        }

        .client-card:hover .card-border {
            opacity: 1;
            animation: spin 3s linear infinite;
        }

        .card-spotlight {
            position: absolute;
            inset: 0;
            pointer-events: none;
            background: radial-gradient(220px circle at var(--x, 50%) var(--y, 50%), rgba(8, 112, 189, 0.14), transparent 70%);
            opacity: 0;
            transition: opacity 0.3s;
        }

        .client-card:hover .card-spotlight {
            opacity: 1;
        }

        .card-shine {
            position: absolute;
            top: 0;
            bottom: 0;
            left: -75%;
            width: 50%;
            pointer-events: none;
            transform: skewX(-20deg);
            background: linear-gradient(90deg, transparent, rgba(56, 189, 248, 0.18), transparent);
        }

        .client-card:hover .card-shine {
            left: 130%;
            transition: left 0.9s ease;
        }

        .logo-ring {
            position: absolute;
            inset: -4px;
            border-radius: 9999px;
            border: 2px dashed #0870bd;
            opacity: 0.35;
        }

        .client-card:hover .logo-ring {
            opacity: 1;
            animation: spin 6s linear infinite;
        }

        .star {
            display: inline-block;
        }

        .client-card:hover .star {
            animation: pop 0.45s ease both;
        }

        @keyframes spin {
            to {
                transform: rotate(360deg);
            }
        }

        @keyframes pop {
            50% {
                transform: translateY(-4px) scale(1.35) rotate(12deg);
            }
        }

        @media (prefers-reduced-motion: reduce) {

            .client-card,
            .client-card * {
                animation: none !important;
                transition: none !important;
            }
        }


        @property --angle {
            syntax: "<angle>";
            initial-value: 0deg;
            inherits: false;
        }

        .faq-item {
            background: #e2e8f0;
            box-shadow: 0 8px 22px -18px rgba(2, 16, 28, 0.45);
            transition: transform 0.4s, box-shadow 0.4s;
        }

        .faq-item:hover,
        .faq-item.is-open {
            background: conic-gradient(from var(--angle), #bae6fd, #0870bd, #02101c, #38bdf8, #bae6fd);
            animation: border-spin 4s linear infinite;
            box-shadow: 0 22px 38px -22px rgba(8, 112, 189, 0.7);
        }

        .faq-item:hover {
            transform: translateY(-3px);
        }

        .faq-spotlight {
            position: absolute;
            inset: 0;
            pointer-events: none;
            background: radial-gradient(240px circle at var(--x, 50%) var(--y, 50%), rgba(8, 112, 189, 0.13), transparent 70%);
            opacity: 0;
            transition: opacity 0.3s;
        }

        .faq-item:hover .faq-spotlight {
            opacity: 1;
        }

        .faq-shine {
            position: absolute;
            top: 0;
            bottom: 0;
            left: -50%;
            width: 30%;
            pointer-events: none;
            transform: skewX(-20deg);
            background: linear-gradient(90deg, transparent, rgba(56, 189, 248, 0.18), transparent);
        }

        .faq-item:hover .faq-shine {
            left: 130%;
            transition: left 0.9s ease;
        }

        .title-shimmer {
            background: linear-gradient(90deg, #0870bd, #02101c, #38bdf8, #0870bd);
            background-size: 300% 100%;
            -webkit-background-clip: text;
            background-clip: text;
            color: transparent;
            animation: shimmer 6s linear infinite;
        }

        .blob {
            animation: float 10s ease-in-out infinite alternate;
        }

        .blob-alt {
            animation-delay: -5s;
        }

        @keyframes border-spin {
            to {
                --angle: 360deg;
            }
        }

        @keyframes shimmer {
            to {
                background-position: -300% 0;
            }
        }

        @keyframes float {
            to {
                transform: translate(60px, 50px) scale(1.15);
            }
        }

        @media (prefers-reduced-motion: reduce) {

            .faq-item,
            .faq-shine,
            .title-shimmer,
            .blob {
                animation: none !important;
                transition: none !important;
            }
        }
    </style>
</head>

<body class="ps-body">
    @inertia
</body>

</html>