<?php

namespace App\Services;

use App\Models\Booking;
use App\Models\BookingPayout;
use App\Models\Item;
use App\Models\User;
use Carbon\CarbonImmutable;

class AdminDashboardReport
{
    public const Periods = [7, 30, 90];

    /** @return array{days: int, from: CarbonImmutable, through: CarbonImmutable, buckets: list<array{label: string, bookings: int, transferredMinor: int}>, bookings: int, users: int, activeItems: int, commissionMinor: int} */
    public function forPeriod(mixed $period): array
    {
        $days = is_string($period) && in_array($period, ['7', '30', '90'], true) ? (int) $period : 30;
        $through = CarbonImmutable::today(Booking::RentalTimezone);
        $from = $through->subDays($days - 1);
        $startUtc = $from->utc();
        $endUtc = $through->addDay()->utc();
        $interval = $days === 90 ? 7 : 1;
        $buckets = [];

        for ($offset = 0; $offset < $days; $offset += $interval) {
            $first = $from->addDays($offset);
            $last = $from->addDays(min($offset + $interval - 1, $days - 1));
            $label = $first->locale('id')->translatedFormat('d M');
            if (! $last->equalTo($first)) {
                $label .= ' – '.$last->locale('id')->translatedFormat('d M');
            }

            $buckets[] = ['label' => $label, 'bookings' => 0, 'transferredMinor' => 0];
        }

        $bookings = Booking::query()->where('created_at', '>=', $startUtc)->where('created_at', '<', $endUtc);
        foreach ($bookings->select(['id', 'created_at'])->lazyById(500) as $booking) {
            $index = $this->bucketIndex($from, $booking->created_at->toImmutable(), $interval);
            $buckets[$index]['bookings']++;
        }

        $commissionMinor = 0;
        $transfers = BookingPayout::query()->where('status', 'paid')
            ->where('paid_at', '>=', $startUtc)->where('paid_at', '<', $endUtc)
            ->select(['id', 'paid_at', 'amount', 'commission_amount'])->lazyById(500);
        foreach ($transfers as $transfer) {
            $index = $this->bucketIndex($from, $transfer->paid_at->toImmutable(), $interval);
            $buckets[$index]['transferredMinor'] += (int) round((float) $transfer->amount * 100);
            $commissionMinor += (int) round((float) $transfer->commission_amount * 100);
        }

        return [
            'days' => $days,
            'from' => $from,
            'through' => $through,
            'buckets' => $buckets,
            'bookings' => array_sum(array_column($buckets, 'bookings')),
            'users' => User::query()->where('created_at', '>=', $startUtc)->where('created_at', '<', $endUtc)->count(),
            'activeItems' => Item::marketplace()->count(),
            'commissionMinor' => $commissionMinor,
        ];
    }

    private function bucketIndex(CarbonImmutable $from, CarbonImmutable $timestamp, int $interval): int
    {
        $localDate = $timestamp->setTimezone(Booking::RentalTimezone)->startOfDay();

        return intdiv((int) $from->diffInDays($localDate), $interval);
    }
}
