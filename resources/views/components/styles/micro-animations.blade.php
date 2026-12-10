<style>
    @keyframes azraFadeSlideIn {
        from {
            opacity: 0;
            transform: translateY(6px);
        }
        to {
            opacity: 1;
            transform: translateY(0);
        }
    }

    .azra-page-enter {
        animation: azraFadeSlideIn 220ms cubic-bezier(0.16, 1, 0.3, 1) both;
        will-change: opacity, transform;
    }

    main button:not(:disabled):active,
    main a[href]:active {
        transform: scale(0.985);
    }

    main button,
    main a[href] {
        transition: transform 120ms ease, background-color 150ms ease, border-color 150ms ease, color 150ms ease, box-shadow 150ms ease, opacity 150ms ease;
    }

    main .rounded-2xl.border,
    main .rounded-xl.border {
        transition: transform 180ms cubic-bezier(0.16, 1, 0.3, 1), box-shadow 180ms ease, border-color 180ms ease;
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

    @media (prefers-reduced-motion: reduce) {
        .azra-page-enter {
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
