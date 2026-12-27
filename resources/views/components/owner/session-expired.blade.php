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
    x-on:session-expired.window="buka = true"
    x-show="buka"
    x-cloak
    style="display: none;"
    class="fixed inset-0 z-[130] flex items-center justify-center bg-bq-ink/50 p-4"
    role="dialog"
    aria-modal="true"
    aria-labelledby="session-expired-title"
>
    <div class="grid w-full max-w-110 justify-items-center rounded-bq-overlay bg-bq-surface p-6 text-center shadow-bq">
        <x-ui.rings icon="lock" />
        <h2 id="session-expired-title" class="mt-4 text-xl leading-7 font-bold tracking-tight text-bq-ink">Sesi Anda telah berakhir</h2>
        <p class="mt-1.5 text-bq-form text-pretty text-bq-text-muted">Demi keamanan, Anda keluar setelah lama tidak aktif. Perubahan terakhir belum tersimpan.</p>
        <div class="mt-6 grid w-full gap-2 sm:grid-cols-2">
            <button type="button" x-on:click="window.location.reload()" class="bq-btn bq-btn-secondary" id="btn-session-expired-reload">Muat ulang halaman</button>
            <a href="{{ route('login') }}" class="bq-btn bq-btn-primary max-sm:order-first" id="btn-session-expired-login">Masuk lagi</a>
        </div>
    </div>
</div>
