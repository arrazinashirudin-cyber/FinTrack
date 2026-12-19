<script>
    (function () {
        var key = 'fintrack-theme';

        function preference() {
            try {
                var saved = localStorage.getItem(key);
                return ['light', 'dark', 'system'].indexOf(saved) !== -1 ? saved : 'system';
            } catch (e) {
                return 'system';
            }
        }

        function apply(pref, animate) {
            var prefersReducedMotion = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;

            if (animate && !prefersReducedMotion) {
                document.documentElement.classList.add('fintrack-theme-transition');
                window.setTimeout(function () {
                    document.documentElement.classList.remove('fintrack-theme-transition');
                }, 260);
            }

            var isDark = pref === 'dark' || (pref === 'system' && window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches);
            document.documentElement.classList.toggle('dark', isDark);
            document.documentElement.setAttribute('data-theme', pref);
        }

        window.FinTrackTheme = {
            get: preference,
            apply: apply,
            set: function (pref) {
                try {
                    localStorage.setItem(key, pref);
                } catch (e) {}
                apply(pref, true);
                window.dispatchEvent(new CustomEvent('fintrack-theme-change', { detail: pref }));
            },
        };

        apply(preference());

        if (window.matchMedia) {
            window.matchMedia('(prefers-color-scheme: dark)').addEventListener('change', function () {
                if (preference() === 'system') {
                    apply('system', true);
                }
            });
        }
    })();
</script>
