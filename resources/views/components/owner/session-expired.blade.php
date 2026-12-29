{{-- Session expiry guard (BQ-112): an owner fetch that gets 419 or 401 opens this dialog instead of a generic failure. --}}
<script data-session-guard>
    (function () {
        if (window.bookquSessionGuardInstalled || typeof window.fetch !== 'function') {
            return;
        }
        window.bookquSessionGuardInstalled = true;

        const originalFetch = window.fetch.bind(window);
        const isSameOrigin = function (input) {
            try {
                const url = new URL(input instanceof Request ? input.url : String(input), window.location.href);
                return url.origin === window.location.origin;
            } catch (error) {
                return false;
            }
        };

        window.fetch = function (input, init) {
            return originalFetch(input, init).then(function (response) {
                if ((response.status === 419 || response.status === 401) && isSameOrigin(input)) {
                    window.dispatchEvent(new CustomEvent('session-expired'));
                }

                return response;
            });
        };
    })();
</script>

<div
    id="session-expired-dialog"
    x-data="{ buka: false }"
    x-on:session-expired.window="buka = true; setTimeout(() => $refs.login.focus(), 50)"
    x-on:keydown.tab.prevent="(document.activeElement === $refs.login ? $refs.reload : $refs.login).focus()"
    x-show="buka"
    x-cloak
    style="display: none;"
    class="bq-dialog-stage fixed inset-0 z-[130] flex items-center justify-center bg-bq-ink/50 p-4"
    role="dialog"
    aria-modal="true"
    aria-labelledby="session-expired-title"
>
    <div class="w-full max-w-110 overflow-clip rounded-bq-overlay bg-bq-surface text-center shadow-bq">
        <div class="grid h-36 place-items-center overflow-clip bg-bq-primary-light"><x-ui.rings icon="lock" /></div>
        <h2 id="session-expired-title" class="px-6 pt-5 text-xl leading-7 font-bold tracking-tight text-bq-ink">Sesi Anda telah berakhir</h2>
        <p class="mt-1.5 px-6 text-bq-form text-pretty text-bq-text-muted">Demi keamanan, Anda keluar setelah lama tidak aktif. Perubahan terakhir belum tersimpan.</p>
        <div class="grid gap-2 px-6 pt-5 pb-6 sm:grid-cols-2">
            <button type="button" x-on:click="window.location.reload()" class="bq-btn bq-btn-secondary" id="btn-session-expired-reload" x-ref="reload">Muat ulang halaman</button>
            <a href="{{ route('login') }}" class="bq-btn bq-btn-primary max-sm:order-first" id="btn-session-expired-login" x-ref="login">Masuk lagi</a>
        </div>
    </div>
</div>
