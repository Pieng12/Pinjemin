<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\BookingPayout;
use App\Models\Item;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminDashboardReportTest extends TestCase
{
    use RefreshDatabase;

    public function test_weekly_report_counts_orders_and_transfers_by_their_own_wib_dates(): void
    {
        $this->travelTo(CarbonImmutable::parse('2026-11-25 12:00:00', Booking::RentalTimezone)->utc());
        $admin = User::factory()->admin()->create(['created_at' => '2026-11-01 00:00:00']);
        $owner = User::factory()->create(['created_at' => '2026-11-18 16:59:59']);
        $renter = User::factory()->create(['created_at' => '2026-11-18 17:00:00']);
        $item = Item::factory()->for($owner, 'user')->create();
        $olderBooking = Booking::factory()->for($item)->for($renter, 'renter')->create(['created_at' => '2026-11-18 16:59:59']);
        $firstBooking = Booking::factory()->for($item)->for($renter, 'renter')->create(['created_at' => '2026-11-18 17:00:00']);
        Booking::factory()->for($item)->for($renter, 'renter')->create(['created_at' => '2026-11-24 17:00:00']);

        BookingPayout::factory()->for($olderBooking)->create([
            'status' => 'paid', 'paid_at' => '2026-11-24 17:00:00', 'amount' => '95000.25', 'commission_amount' => '2500.75',
        ]);
        BookingPayout::factory()->for($firstBooking)->create([
            'status' => 'on_hold', 'paid_at' => '2026-11-24 17:00:00', 'amount' => 80000, 'commission_amount' => 9900,
        ]);

        $response = $this->actingAs($admin)->get(route('admin.dashboard', ['period' => 7]));
        $response->assertOk()->assertSee('Rp 2.500,75')->assertSee('Rp 95.000,25')
            ->assertSee('data-dashboard-chart-values="[0,0,0,0,0,0,9500025]"', false);
        $report = $response->viewData('report');

        $this->assertSame(7, $report['days']);
        $this->assertSame(2, $report['bookings']);
        $this->assertSame(1, $report['users']);
        $this->assertSame(1, $report['activeItems']);
        $this->assertSame(250075, $report['commissionMinor']);
        $this->assertSame([1, 0, 0, 0, 0, 0, 1], array_column($report['buckets'], 'bookings'));
        $this->assertSame([0, 0, 0, 0, 0, 0, 9500025], array_column($report['buckets'], 'transferredMinor'));
    }

    public function test_empty_and_invalid_periods_render_with_the_correct_number_of_buckets(): void
    {
        $this->actingAs(User::factory()->admin()->create());

        $this->get(route('admin.dashboard', ['period' => 90]))->assertOk()
            ->assertSee('Belum ada pemesanan pada periode ini.')
            ->assertSee('Belum ada transfer pencairan pada periode ini.')
            ->assertDontSee('data-list-page-size', false)
            ->assertViewHas('report', fn (array $report): bool => $report['days'] === 90 && count($report['buckets']) === 13);

        $this->get(route('admin.dashboard', ['period' => ['365']]))->assertOk()
            ->assertViewHas('report', fn (array $report): bool => $report['days'] === 30 && count($report['buckets']) === 30);
    }

    public function test_chart_tables_paginate_independently_and_keep_all_chart_values(): void
    {
        $admin = User::factory()->admin()->create();
        $booking = Booking::factory()->create();
        BookingPayout::factory()->for($booking)->create(['status' => 'paid', 'paid_at' => now()]);
        $this->actingAs($admin);

        $this->get(route('admin.dashboard'))->assertOk()
            ->assertViewHas('bookingTable', fn ($table): bool => $table->perPage() === 10 && $table->count() === 10)
            ->assertViewHas('transferTable', fn ($table): bool => $table->perPage() === 10 && $table->count() === 10);

        $query = ['period' => 30, 'bookings_page' => 2, 'bookings_per_page' => 5, 'transfers_page' => 3];
        $response = $this->get(route('admin.dashboard', $query))->assertOk();
        $bookings = $response->viewData('bookingTable');
        $transfers = $response->viewData('transferTable');
        $this->assertSame([6, 10], [$bookings->firstItem(), $bookings->lastItem()]);
        $this->assertSame([21, 30], [$transfers->firstItem(), $transfers->lastItem()]);
        $this->assertStringEndsWith('#chart-data-bookings', $bookings->nextPageUrl());
        $this->assertStringContainsString('period=30', $bookings->nextPageUrl());
        $this->assertStringContainsString('transfers_page=3', $bookings->nextPageUrl());

        $document = new \DOMDocument;
        $document->loadHTML($response->getContent(), LIBXML_NOERROR | LIBXML_NOWARNING);
        $xpath = new \DOMXPath($document);
        $this->assertSame(5, $xpath->query('//details[@id="chart-data-bookings" and @open]//tbody/tr')->length);
        $this->assertSame(10, $xpath->query('//details[@id="chart-data-transfers" and @open]//tbody/tr')->length);
        $this->assertSame(0, $xpath->query('//details[@id="chart-data-bookings"]//input[@name="bookings_page"]')->length);
        $plot = $xpath->query('//*[@data-dashboard-chart-plot="line"]')->item(0);
        $this->assertCount(30, json_decode($plot->getAttribute('data-dashboard-chart-values'), true, flags: JSON_THROW_ON_ERROR));
    }
}
