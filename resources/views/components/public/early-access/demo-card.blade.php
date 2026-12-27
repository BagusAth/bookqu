{{-- The way to the demo: an hour that is pressed, and what the owner gets from it. `first` is true where no white section stands above it. --}}
@props(['first' => false])

<section id="demo" aria-labelledby="demo-title" class="bg-bq-surface">
    <div @class(['mx-auto max-w-[1296px] px-4 pb-16 md:px-8 md:pb-24 xl:px-12', 'pt-16 md:pt-24' => $first])>
        <a href="{{ route('demo') }}" class="group grid items-center gap-x-12 gap-y-7 rounded-[28px] bg-bq-info-bg px-5 py-8 focus-visible:outline-3 focus-visible:outline-offset-3 focus-visible:outline-bq-primary md:p-12 lg:grid-cols-[minmax(0,1fr)_minmax(0,1.25fr)] lg:p-14">
            <div>
                <h2 id="demo-title" class="text-[30px] leading-[1.08] font-bold tracking-[-.035em] text-balance md:text-[42px]">Lihat satu booking berjalan</h2>
                <p class="mt-3 text-base md:text-lg">Dari HP pelanggan sampai ke jadwal Anda.</p>
                <span class="bq-btn bq-btn-primary mt-6 min-h-14 px-7 text-base group-hover:bg-bq-primary-hover max-sm:w-full">Coba demo</span>
            </div>
            <span aria-hidden="true" class="grid gap-6">
                <span class="lp-early-tap bq-num">
                    <span>18.00</span>
                    <span data-on>19.00<svg viewBox="0 0 48 56"><path d="M18 6a5 5 0 0110 0v18l12 3c4 1 6 4 5 8l-3 13c-1 4-4 6-8 6H22c-3 0-5-1-7-4L4 35c-3-4 2-9 6-6l8 6z" fill="var(--color-bq-surface)" stroke="var(--color-bq-ink)" stroke-width="3" stroke-linejoin="round" /></svg></span>
                    <span>20.00</span>
                </span>
                <span class="lp-early-booking lp-early-result bq-num"><b>19.00 &nbsp;Anda</b><span class="font-semibold text-bq-data-text">Lunas</span></span>
            </span>
        </a>
    </div>
</section>
