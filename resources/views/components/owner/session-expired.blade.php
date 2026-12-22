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
    <div class="w-full max-w-md rounded-bq-panel bg-bq-surface p-5 shadow-bq sm:p-6">
        <span class="grid size-12 place-items-center rounded-bq-control bg-bq-primary-light text-bq-primary" aria-hidden="true"><x-owner.icon name="lock" class="size-6" /></span>
        <h2 id="session-expired-title" class="mt-4 text-xl font-bold text-bq-ink">Sesi Anda telah berakhir</h2>
        <p class="mt-1">Demi keamanan, Anda keluar setelah lama tidak aktif. Perubahan terakhir belum tersimpan.</p>
        <div class="mt-5 flex flex-col-reverse gap-2 sm:flex-row sm:justify-end">
            <a href="{{ route('login') }}" class="bq-btn bq-btn-secondary" id="btn-session-expired-login">Masuk lagi</a>
            <button type="button" x-on:click="window.location.reload()" class="bq-btn bq-btn-primary" id="btn-session-expired-reload">Muat ulang halaman</button>
        </div>
    </div>
</div>
