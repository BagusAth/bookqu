<?php

namespace App\Http\Controllers\Owner;

use App\Actions\Booking\CompleteBookings;
use App\Actions\Booking\CreateWalkInBooking;
use App\Actions\Booking\ExportOwnerBookings;
use App\Actions\Booking\GetOwnerBookingPage;
use App\Actions\Booking\GetOwnerBookingPanel;
use App\Actions\Booking\ListOwnerRescheduleSlots;
use App\Actions\Booking\ListWalkInSlots;
use App\Actions\Booking\RescheduleBooking;
use App\Actions\Booking\UpdateBookingStatus;
use App\Actions\CustomerAccess\ReplaceCustomerLink;
use App\Actions\CustomerAccess\RequestManagementDelivery;
use App\Domain\Payment\PaymentState;
use App\Http\Controllers\Controller;
use App\Http\Requests\Booking\CompleteBookingsRequest;
use App\Http\Requests\Booking\CreateWalkInBookingPageRequest;
use App\Http\Requests\Booking\ExportOwnerBookingsRequest;
use App\Http\Requests\Booking\ListOwnerBookingsRequest;
use App\Http\Requests\Booking\RescheduleBookingRequest;
use App\Http\Requests\Booking\StoreWalkInBookingRequest;
use App\Http\Requests\Booking\UpdateBookingStatusRequest;
use App\Models\Booking;
use App\Models\TenantMember;
use App\Traits\ResolvesOwnerTenant;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class OwnerBookingController extends Controller
{
    use ResolvesOwnerTenant;

    /**
     * Halaman daftar booking.
     */
    public function index(ListOwnerBookingsRequest $request, GetOwnerBookingPage $page): View
    {
        $member = $request->attributes->get('tenant_member');

        return view('owner.bookings', $page->execute(
            $this->resolveTenant(),
            $member instanceof TenantMember ? $member : null,
            $request->filters(),
            $request->integer('panel'),
        ));
    }

    /**
     * Catat booking: a page of its own. A slot or a customer from another page arrives in the address
     * and only fills the form; everything is checked again when the form is sent.
     */
    public function create(CreateWalkInBookingPageRequest $request): View
    {
        return view('owner.bookings-create', ['prefill' => $request->validated()]);
    }

    public function panel(Request $request, int $booking, GetOwnerBookingPanel $panel): JsonResponse
    {
        $tenant = $this->resolveTenant() ?? abort(404);
        $member = $request->attributes->get('tenant_member');
        abort_unless($member instanceof TenantMember, 403);

        return response()->json($panel->execute($tenant, $booking, $member));
    }

    public function export(ExportOwnerBookingsRequest $request, ExportOwnerBookings $export): StreamedResponse
    {
        return $export->execute($request->tenant(), $request->filters(), $request->memberMay('bookings.cancel'));
    }

    /**
     * FS-010: Update status booking oleh owner.
     * Transisi status yang diizinkan:
     *   paid    → completed | cancelled
     *   pending → paid | completed | cancelled
     */
    public function updateStatus(UpdateBookingStatusRequest $request, $booking, UpdateBookingStatus $updateBookingStatus)
    {
        $booking = $this->ownBooking($booking);

        $validated = $request->validated();
        $statusBaru = $validated['status'];

        $result = $updateBookingStatus->execute(
            $booking, $statusBaru, 'owner', $validated['reason'] ?? null, settlementMethod: $validated['metode'] ?? PaymentState::METODE_CASH,
        );

        if (! $result['success']) {
            return back()->withInput()->withErrors([
                'error' => $result['error'],
            ]);
        }

        $label = match ($statusBaru) {
            'paid' => 'lunas / dikonfirmasi',
            'completed' => 'selesai',
            'cancelled' => 'dibatalkan',
            'no_show' => 'tidak datang',
            default => $statusBaru,
        };

        return back()->with('sukses', "Booking atas nama {$booking->namapelanggan} ditandai sebagai {$label}.");
    }

    /**
     * Kirim ulang link kelola booking ke email pelanggan.
     */
    public function resendLink(Booking $booking, RequestManagementDelivery $delivery): RedirectResponse
    {
        $tenant = $this->resolveTenant() ?? abort(404);
        abort_unless((int) $booking->idtenant === (int) $tenant->id, 404);
        if (! $delivery->execute($booking, 'owner_resend')) {
            return back()->withErrors(['email' => 'Email pelanggan belum tercatat.']);
        }

        return back()->with('sukses', 'Link booking dijadwalkan untuk dikirim ulang.');
    }

    /**
     * Security replacement of a leaked link (FR-MANAGE-010).
     */
    public function replaceLink(Booking $booking, ReplaceCustomerLink $replaceLink): RedirectResponse
    {
        $tenant = $this->resolveTenant() ?? abort(404);
        abort_unless((int) $booking->idtenant === (int) $tenant->id, 404);
        if (! $replaceLink->execute($booking)) {
            return back()->withErrors(['email' => 'Email pelanggan belum tercatat, jadi link baru tidak bisa dikirim.']);
        }

        return back()->with('sukses', 'Link lama sudah tidak berlaku. Link baru dijadwalkan untuk dikirim ke pelanggan.');
    }

    /**
     * Bulk completion (FR-BOOKING-025): selected rows, or every ended session still paid.
     */
    public function completeMany(CompleteBookingsRequest $request, CompleteBookings $completeBookings): RedirectResponse
    {
        $tenant = $this->resolveTenant() ?? abort(404, 'Tenant tidak ditemukan.');
        $data = $request->validated();

        $result = ($data['all_ended'] ?? false)
            ? $completeBookings->completeEnded($tenant, 'owner', limit: CompleteBookings::REQUEST_LIMIT)
            : $completeBookings->execute($tenant, array_map('intval', $data['ids'] ?? []), 'owner');
        if ($result['completed'] === 0 && $result['skipped'] === 0) {
            return back()->with('sukses', 'Tidak ada sesi lewat yang perlu ditutup.');
        }

        $message = "{$result['completed']} booking ditandai selesai.";
        if ($result['skipped'] > 0) {
            $message .= " {$result['skipped']} dilewati karena belum selesai sesinya, sedang minta refund atau pembatalan, atau statusnya sudah berubah.";
        }
        if (($data['all_ended'] ?? false) && $result['completed'] + $result['skipped'] === CompleteBookings::REQUEST_LIMIT) {
            $message .= ' Maksimal 500 sesi diproses per pengiriman. Periksa daftar untuk booking yang masih perlu ditutup.';
        }

        return back()->with('sukses', $message);
    }

    /**
     * Walk-in booking creation by owner (directly from Calendar / Booking module)
     */
    public function walkinStore(StoreWalkInBookingRequest $request, CreateWalkInBooking $createWalkInBooking, ListWalkInSlots $walkInSlots): JsonResponse|RedirectResponse
    {
        $tenant = $this->resolveTenant() ?? abort(404, 'Tenant tidak ditemukan.');
        $validated = $request->validated();

        $booking = $createWalkInBooking->execute($tenant, $validated);

        if (! $booking) {
            $scheduleIds = $request->scheduleIds();
            $message = count($scheduleIds) === 1
                ? 'Slot waktu yang dipilih tidak tersedia atau sudah terisi.'
                : 'Salah satu jam yang dipilih tidak tersedia atau sudah terisi. Tidak ada jam yang tersimpan.';
            if ($request->expectsJson()) {
                return response()->json([
                    'message' => $message,
                    'alternatives' => $walkInSlots->alternatives($tenant, $scheduleIds, (int) ($validated['peserta'] ?? 1)),
                ], 409);
            }

            return back()->withInput()->withErrors(['idschedule' => $message]);
        }

        $notice = [
            'code' => $booking->booking_code,
            'panelUrl' => route('owner.bookings.panel', $booking->id),
            'href' => route('owner.bookings', ['panel' => $booking->id]),
        ];
        $message = "Booking atas nama {$booking->namapelanggan} dicatat.";
        if ($request->expectsJson()) {
            $request->session()->flash('sukses', $message);
            $request->session()->flash('walkin_booking', $notice);

            return response()->json($notice, 201);
        }

        return back()->with('sukses', $message)->with('walkin_booking', $notice);
    }

    /**
     * Dapatkan daftar slot jadwal yang tersedia untuk reschedule booking ini oleh Owner.
     */
    public function getAvailableSlots(Request $request, $booking, ListOwnerRescheduleSlots $slots)
    {
        $tenant = $this->resolveTenant();
        if (! $booking instanceof Booking) {
            $booking = Booking::findOrFail($booking);
        }

        if (! $tenant || $booking->idtenant !== $tenant->id) {
            return response()->json(['success' => false, 'message' => 'Booking tidak ditemukan.'], 404);
        }

        $tanggal = $request->validate(['tanggal' => ['nullable', 'date_format:Y-m-d']])['tanggal'] ?? null;
        $date = $tanggal ? Carbon::parse($tanggal)->toDateString() : Carbon::today()->toDateString();

        return response()->json(['success' => true] + $slots->execute($tenant, $booking, $date));
    }

    /**
     * Reschedule / Ubah Jadwal Booking oleh Owner (Walk-in & On-site Direct Reschedule)
     * Tidak memerlukan token dari pelanggan.
     */
    public function reschedule(RescheduleBookingRequest $request, $booking, RescheduleBooking $rescheduleBooking)
    {
        $booking = $this->ownBooking($booking);

        $validated = $request->validated();
        $newScheduleId = (int) $validated['schedule_id'];
        $alasan = $validated['alasan'] ?? null;

        $result = $rescheduleBooking->execute($booking, $newScheduleId, 'owner', $alasan, $validated['tanggal'] ?? null);

        if (! $result['success']) {
            if ($request->wantsJson() || $request->ajax()) {
                return response()->json(['success' => false, 'message' => $result['error'], 'code' => $result['error_code'] ?? null], 422);
            }

            return back()->withInput()->withErrors(['error' => $result['error']]);
        }

        $tglFormatted = Carbon::parse($booking->tanggalbooking)->locale('id')->translatedFormat('l, j F Y');
        $jamFormatted = ($booking->isMultiSlot() ? $result['range']->displayLabel() : str_replace(':', '.', substr($booking->jam, 0, 5))).' WIB';
        $successMsg = "Jadwal booking #{$booking->booking_code} ({$booking->namapelanggan}) diubah ke {$tglFormatted} pukul {$jamFormatted}.";

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json([
                'success' => true,
                'message' => $successMsg,
                'booking' => $booking->fresh()->load('layanan'),
            ]);
        }

        return back()->with('sukses', $successMsg);
    }

    /**
     * Booking milik tenant yang sedang login; booking lain dijawab 404.
     */
    private function ownBooking(mixed $booking): Booking
    {
        $tenant = $this->resolveTenant();
        if (! $booking instanceof Booking) {
            $booking = Booking::findOrFail($booking);
        }
        if (! $tenant || $booking->idtenant !== $tenant->id) {
            abort(404, 'Booking tidak ditemukan.');
        }

        return $booking;
    }
}
