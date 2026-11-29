<?php

namespace App\Services;

use App\BookingStatus;
use App\ItemStatus;
use App\Models\Booking;
use App\Models\Item;
use Carbon\CarbonImmutable;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class LaunchPromo
{
    public const Quota = 10;

    public const Days = 7;

    public const RenterPercent = 10;

    public const MaximumBenefit = 10000;

    public const OwnerRedemptionDays = 30;

    public function startsAt(): ?CarbonImmutable
    {
        return $this->parseStart(DB::table('promo_campaigns')->where('id', 1)->value('starts_at'));
    }

    public function isActive(?CarbonImmutable $startsAt): bool
    {
        $now = now();

        return $startsAt !== null && $now->gte($startsAt) && $now->lt($startsAt->addDays(self::Days));
    }

    public function isRunning(): bool
    {
        return $this->isActive($this->startsAt());
    }

    public function ownerClaimedAt(Item $item): ?CarbonImmutable
    {
        return $this->parseStart($this->claimsFor('owner')->where('item_id', $item->id)->value('claimed_at'));
    }

    public function schedule(CarbonImmutable $startsAt): void
    {
        DB::transaction(function () use ($startsAt): void {
            $previousStart = $this->lockCampaign();
            if ($previousStart?->isPast() || $previousStart?->equalTo(now())) {
                throw ValidationException::withMessages(['starts_at' => 'Jadwal promo dikunci sejak promo dimulai.']);
            }
            if (! $startsAt->isFuture()) {
                throw ValidationException::withMessages(['starts_at' => 'Waktu mulai promo harus setelah waktu saat ini.']);
            }

            DB::table('promo_campaigns')->where('id', 1)->update(['starts_at' => $startsAt->utc()]);
        }, attempts: 3);
    }

    /** Called inside the transaction that publishes the item. */
    public function recordPublication(Item $item): void
    {
        if (! $item->is_active || $item->status !== ItemStatus::Available) {
            return;
        }

        $start = $this->lockCampaign();
        if (! $this->isActive($start) || $item->created_at->lt($start)) {
            return;
        }

        $claims = $this->claimsFor('owner')->lockForUpdate()->get(['user_id']);
        if ($claims->count() < self::Quota && ! $claims->contains('user_id', $item->user_id)) {
            DB::table('promo_claims')->insert([
                'role' => 'owner',
                'user_id' => $item->user_id,
                'item_id' => $item->id,
                'claimed_at' => now(),
            ]);
        }
    }

    /**
     * Allocate both benefits inside the transaction that opens payment.
     *
     * @return array{discount: float, commission_return: float}
     */
    public function reserve(Booking $booking, float $commission): array
    {
        $discount = 0.0;
        $commissionReturn = 0.0;
        $start = $this->lockCampaign();
        if ($start === null || $booking->created_at->lt($start)) {
            return ['discount' => $discount, 'commission_return' => $commissionReturn];
        }

        if ($this->isActive($start)) {
            $claims = $this->claimsFor('renter')->lockForUpdate()->get(['user_id']);
            if ($claims->count() < self::Quota && ! $claims->contains('user_id', $booking->renter_user_id)) {
                $discount = min((float) self::MaximumBenefit, round((float) $booking->subtotal * self::RenterPercent / 100, 2));
                if ($discount > 0) {
                    DB::table('promo_claims')->insert([
                        'role' => 'renter',
                        'user_id' => $booking->renter_user_id,
                        'booking_id' => $booking->id,
                        'claimed_at' => now(),
                    ]);
                }
            }
        }

        $ownerClaim = $this->claimsFor('owner')->where('item_id', $booking->item_id)
            ->whereNull('booking_id')->lockForUpdate()->first();
        if ($ownerClaim && now()->lt(CarbonImmutable::parse($ownerClaim->claimed_at, 'UTC')->addDays(self::OwnerRedemptionDays))) {
            $commissionReturn = min((float) self::MaximumBenefit, $commission);
            if ($commissionReturn > 0) {
                $this->claimsFor('owner')->where('id', $ownerClaim->id)->update(['booking_id' => $booking->id]);
            }
        }

        return ['discount' => $discount, 'commission_return' => $commissionReturn];
    }

    public function release(Booking $booking): void
    {
        $this->releaseClaims(DB::table('promo_claims')->where('booking_id', $booking->id));
    }

    public function releaseExpired(): void
    {
        $this->releaseClaims(DB::table('promo_claims')->whereIn('booking_id', Booking::query()
            ->select('id')->where('status', BookingStatus::Expired->value)));
    }

    private function releaseClaims(Builder $claims): void
    {
        (clone $claims)->where('role', 'renter')->delete();
        $claims->where('role', 'owner')->update(['booking_id' => null]);
    }

    private function lockCampaign(): ?CarbonImmutable
    {
        return $this->parseStart(DB::table('promo_campaigns')->where('id', 1)->lockForUpdate()->value('starts_at'));
    }

    private function claimsFor(string $role): Builder
    {
        return DB::table('promo_claims')->where('role', $role);
    }

    private function parseStart(?string $start): ?CarbonImmutable
    {
        return $start === null ? null : CarbonImmutable::parse($start, 'UTC');
    }
}
