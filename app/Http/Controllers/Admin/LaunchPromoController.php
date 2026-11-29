<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\ListPageSize;
use App\Models\Booking;
use App\Services\LaunchPromo;
use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class LaunchPromoController extends Controller
{
    public function index(Request $request, LaunchPromo $promo): View
    {
        $startsAt = $promo->startsAt()?->timezone(Booking::RentalTimezone);
        $endsAt = $startsAt?->addDays(LaunchPromo::Days);
        $claims = DB::table('promo_claims')
            ->join('users', 'users.id', '=', 'promo_claims.user_id')
            ->leftJoin('items', 'items.id', '=', 'promo_claims.item_id')
            ->leftJoin('bookings', 'bookings.id', '=', 'promo_claims.booking_id')
            ->leftJoin('booking_payouts', 'booking_payouts.booking_id', '=', 'bookings.id')
            ->orderBy('promo_claims.id')
            ->select([
                'promo_claims.id', 'promo_claims.role', 'promo_claims.story_published_at', 'promo_claims.claimed_at',
                'users.name as user_name', 'items.name as item_name', 'items.slug as item_slug', 'items.is_active as item_active',
                'bookings.booking_code', 'bookings.promo_discount', 'booking_payouts.promo_commission_return',
            ]);

        $caption = $startsAt ? implode("\n\n", [
            'Butuh barang? Dapatkan diskon sewa 10%. Punya barang? Sewakan di Pinjemin!',
            '10 penyewa pertama mendapat diskon 10% dari biaya sewa hingga Rp10.000, langsung di tagihan. Sekali per akun. Kuota dihitung saat pembayaran dibuka.',
            '10 pemilik pertama yang menerbitkan barang baru di katalog mendapat pengembalian komisi sewa pertama hingga Rp10.000 dan satu promosi barang di Instagram Story. Pemesanan harus masuk tahap pembayaran dalam 30 hari sejak barang terbit.',
            'Promo berlaku '.$startsAt->format('d/m/Y H:i').' sampai '.$endsAt->format('d/m/Y H:i').' WIB, selama kuota masing-masing tersedia. Buka tautan di bio @pinjemin911 untuk ikut.',
        ]) : null;

        return view('admin.launch-promo', [
            'startsAt' => $startsAt,
            'endsAt' => $endsAt,
            'canSchedule' => $startsAt === null || $startsAt->isFuture(),
            'active' => $promo->isActive($startsAt),
            'renters' => (clone $claims)->where('promo_claims.role', 'renter')
                ->paginate(ListPageSize::resolve($request, 'renters_per_page'), pageName: 'renters_page')->withQueryString(),
            'owners' => (clone $claims)->where('promo_claims.role', 'owner')
                ->paginate(ListPageSize::resolve($request, 'owners_per_page'), pageName: 'owners_page')->withQueryString(),
            'quota' => LaunchPromo::Quota,
            'caption' => $caption,
        ]);
    }

    public function update(Request $request, LaunchPromo $promo): RedirectResponse
    {
        $data = $request->validate([
            'starts_at' => ['required', 'date_format:Y-m-d\TH:i'],
        ], [
            'starts_at.required' => 'Isi waktu mulai promo dalam WIB.',
            'starts_at.date_format' => 'Masukkan tanggal dan waktu mulai yang valid.',
        ]);
        $promo->schedule(CarbonImmutable::createFromFormat('!Y-m-d\TH:i', $data['starts_at'], Booking::RentalTimezone));

        return to_route('admin.launch-promo.index')->with('status', 'Jadwal promo berhasil disimpan.');
    }

    public function markStory(int $claim): RedirectResponse
    {
        $owner = DB::table('promo_claims')->where('role', 'owner')->where('id', $claim);
        abort_unless($owner->exists(), 404);
        $owner->whereNull('story_published_at')->update(['story_published_at' => now()]);

        return to_route('admin.launch-promo.index')->with('status', 'Penayangan Story berhasil dicatat.');
    }
}
