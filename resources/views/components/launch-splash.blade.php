<div id="fintrack-splash" role="status" aria-label="{{ __('common.splash_preparing') }}">
    <span class="sr-only" aria-live="polite">{{ __('common.splash_preparing') }}</span>

    <div class="fintrack-splash__logo" aria-hidden="true">
        <img src="{{ asset('images/fintrack-mark-light.svg') }}" alt="" class="fintrack-splash__mark">
        <span class="fintrack-splash__wordmark">FinTrack</span>
    </div>

    <div class="fintrack-splash__loading" aria-hidden="true"></div>
</div>

<script>
    (function () {
        var splash = document.getElementById('fintrack-splash');

        if (!splash || !document.documentElement.classList.contains('fintrack-splash-active')) {
            return;
        }

        var mark = splash.querySelector('.fintrack-splash__mark');
        var loading = splash.querySelector('.fintrack-splash__loading');
        var status = splash.querySelector('.sr-only');
        var prefersReducedMotion = !window.matchMedia || window.matchMedia('(prefers-reduced-motion: reduce)').matches;
        var pageReady = document.readyState !== 'loading';
        var logoReady = mark.complete;
        var revealComplete = prefersReducedMotion;

        function markPageReady() {
            pageReady = true;
            loading.classList.add('fintrack-splash__loading--ready');
            status.textContent = @js(__('common.splash_ready'));
            hideSplashWhenReady();
        }

        function markLogoReady() {
            logoReady = true;
            hideSplashWhenReady();
        }

        function hideSplashWhenReady() {
            if (!pageReady || !logoReady || !revealComplete) {
                return;
            }

            try {
                window.sessionStorage.setItem('fintrack-splash-seen', '1');
            } catch (error) {}

            document.documentElement.classList.remove('fintrack-splash-active');
            document.documentElement.classList.add('fintrack-splash-seen');
            splash.classList.add('fintrack-splash-leaving');
            splash.addEventListener('transitionend', function () {
                splash.remove();
            }, { once: true });
        }

        if (!pageReady) {
            document.addEventListener('DOMContentLoaded', function () {
                markPageReady();
            }, { once: true });
        } else {
            markPageReady();
        }

        if (!revealComplete) {
            mark.addEventListener('animationend', function (event) {
                if (event.target === mark) {
                    revealComplete = true;
                    hideSplashWhenReady();
                }
            }, { once: true });
        }

        if (!mark.complete) {
            mark.addEventListener('load', markLogoReady, { once: true });
            mark.addEventListener('error', markLogoReady, { once: true });
        }

        hideSplashWhenReady();
    })();
</script>
