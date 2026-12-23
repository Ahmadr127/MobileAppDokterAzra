<style>
    @keyframes azraFadeSlideIn {
        from {
            opacity: 0;
        }
        to {
            opacity: 1;
        }
    }

    .azra-page-enter {
        animation: azraFadeSlideIn 180ms ease-out;
    }

    @keyframes azraShimmer {
        0% { background-position: 200% 0; }
        100% { background-position: -200% 0; }
    }

    .azra-skeleton {
        background: linear-gradient(90deg, #e2e8f0 25%, #f1f5f9 50%, #e2e8f0 75%);
        background-size: 200% 100%;
        animation: azraShimmer 1.4s ease-in-out infinite;
    }

    .azra-fade-in {
        animation: azraFadeSlideIn 200ms ease-out;
    }

    /* Card elevation & subtle shader highlight */
    main .rounded-2xl.border,
    main .rounded-xl.border {
        box-shadow:
            0 2px 8px -2px rgba(15, 23, 42, 0.06),
            0 1px 3px -1px rgba(15, 23, 42, 0.04),
            inset 0 1px 0 rgba(255, 255, 255, 0.75);
        transition: transform 180ms cubic-bezier(0.16, 1, 0.3, 1), box-shadow 200ms ease, border-color 180ms ease;
    }

    @media (hover: hover) {
        main .rounded-2xl.border:hover {
            box-shadow:
                0 10px 24px -8px rgba(0, 119, 116, 0.14),
                0 4px 10px -4px rgba(15, 23, 42, 0.06),
                inset 0 1px 0 rgba(255, 255, 255, 0.85);
        }
    }

    /* Button & pill shader / depth */
    main button:not(:disabled),
    main a[href].rounded-xl,
    main a[href].rounded-full,
    main a[href].rounded-lg {
        box-shadow:
            0 2px 5px -1px rgba(15, 23, 42, 0.08),
            0 1px 2px -1px rgba(15, 23, 42, 0.05),
            inset 0 1px 0 rgba(255, 255, 255, 0.18);
        transition: transform 120ms ease, background-color 150ms ease, border-color 150ms ease, color 150ms ease, box-shadow 160ms ease, opacity 150ms ease;
    }

    main button.bg-azra-pine:not(:disabled),
    main a[href].bg-azra-pine {
        box-shadow:
            0 6px 14px -3px rgba(0, 119, 116, 0.34),
            0 2px 5px -1px rgba(0, 119, 116, 0.18),
            inset 0 1px 0 rgba(255, 255, 255, 0.22);
    }

    @media (hover: hover) {
        main button:not(:disabled):hover,
        main a[href].rounded-xl:hover,
        main a[href].rounded-full:hover,
        main a[href].rounded-lg:hover {
            box-shadow:
                0 6px 14px -3px rgba(15, 23, 42, 0.12),
                0 2px 6px -2px rgba(15, 23, 42, 0.07);
        }

        main button.bg-azra-pine:not(:disabled):hover,
        main a[href].bg-azra-pine:hover {
            box-shadow:
                0 8px 18px -3px rgba(0, 119, 116, 0.42),
                0 3px 8px -2px rgba(0, 119, 116, 0.22),
                inset 0 1px 0 rgba(255, 255, 255, 0.25);
        }
    }

    main button:not(:disabled):active,
    main a[href]:active {
        transform: scale(0.98);
    }

    #azraTopProgress {
        position: fixed;
        top: 0;
        left: 0;
        height: 2.5px;
        width: 0%;
        background: linear-gradient(90deg, #007774, #10b981);
        z-index: 9999;
        opacity: 0;
        pointer-events: none;
        transition: width 260ms cubic-bezier(0.16, 1, 0.3, 1), opacity 180ms ease;
    }

    @media print {
        main .rounded-2xl.border,
        main .rounded-xl.border,
        main button,
        main a[href] {
            box-shadow: none !important;
        }
    }

    @media (prefers-reduced-motion: reduce) {
        .azra-page-enter,
        .azra-skeleton,
        .azra-fade-in {
            animation: none !important;
        }
        main button,
        main a[href],
        main .rounded-2xl.border,
        main .rounded-xl.border,
        #azraTopProgress {
            transition: none !important;
        }
        main button:not(:disabled):active,
        main a[href]:active {
            transform: none !important;
        }
    }
</style>

<script>
    (function () {
        if (window.__azraTopProgressInitialized) return;
        window.__azraTopProgressInitialized = true;

        function ensureBar() {
            let bar = document.getElementById('azraTopProgress');
            if (!bar && document.body) {
                bar = document.createElement('div');
                bar.id = 'azraTopProgress';
                document.body.appendChild(bar);
            }
            return bar;
        }

        function startProgress() {
            const bar = ensureBar();
            if (!bar) return;
            bar.style.opacity = '1';
            bar.style.width = '28%';
            requestAnimationFrame(() => {
                bar.style.width = '72%';
            });
        }

        function resetProgress() {
            const bar = document.getElementById('azraTopProgress');
            if (!bar) return;
            bar.style.opacity = '0';
            bar.style.width = '0%';
        }

        document.addEventListener('click', function (e) {
            const link = e.target.closest('a[href]');
            if (!link) return;
            if (e.metaKey || e.ctrlKey || e.shiftKey || e.altKey) return;
            const href = link.getAttribute('href') || '';
            if (!href || href.startsWith('#') || href.startsWith('javascript:') || link.getAttribute('target') === '_blank' || link.hasAttribute('download')) {
                return;
            }
            if (link.origin && link.origin !== window.location.origin) return;
            startProgress();
        });

        window.addEventListener('pageshow', resetProgress);
    })();
</script>
