<?php

namespace Tests\Feature;

use App\BookingStatus;
use App\ItemCondition;
use App\Models\Booking;
use App\Models\Category;
use App\Models\Item;
use App\Models\ItemPhoto;
use App\Models\User;
use App\Models\UserPaymentMethod;
use App\Services\BookingService;
use App\Services\PaymentService;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class LaunchPromoTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_only_admin_can_schedule_the_seven_day_campaign_in_wib(): void
    {
        $this->travelTo(CarbonImmutable::parse('2026-11-29 01:00:00', 'UTC'));
        $url = route('admin.launch-promo.update');
        $payload = ['starts_at' => '2026-11-29T09:00'];
        $this->actingAs(User::factory()->create())->patch($url, $payload)->assertForbidden();
        $this->get(route('browse'))->assertOk()->assertDontSee('Promo sewa 10%');

        $this->actingAs(User::factory()->admin()->create())->patch($url, $payload)->assertRedirect(route('admin.launch-promo.index'));
        $this->assertDatabaseHas('promo_campaigns', ['id' => 1, 'starts_at' => '2026-11-29 02:00:00']);
        $this->get(route('admin.launch-promo.index'))->assertOk()->assertSee('06/12/2026 09:00')->assertSee('tautan di bio');

        $this->travel(1)->hour();
        $this->get(route('browse'))->assertOk()->assertSee('Promo sewa 10%');
        $this->get(route('rent-out'))->assertOk()->assertSee('Promo 10 pemilik pertama');
        $this->patch($url, ['starts_at' => '2026-11-30T09:00'])->assertSessionHasErrors('starts_at');
        $this->travel(7)->days();
        $this->get(route('browse'))->assertOk()->assertDontSee('Promo sewa 10%');
    }

    public function test_publication_limits_owner_slots_and_admin_can_record_story(): void
    {
        Storage::fake('public');
        $admin = $this->startPromo();
        $owner = User::factory()->create();
        $item = $this->publish($owner);
        $this->get(route('my-items.show', $item))->assertOk()->assertSee('mendapatkan slot promo pemilik');

        $anotherItem = $this->publish($owner, name: 'Proyektor Cadangan');
        $this->assertDatabaseMissing('promo_claims', ['role' => 'owner', 'item_id' => $anotherItem->id]);
        foreach (User::factory()->count(10)->create() as $publisher) {
            $draft = Item::factory()->inactive()->for($publisher)->create();
            ItemPhoto::factory()->for($draft)->create();
            $this->actingAs($publisher)->patch(route('my-items.toggle-status', $draft))->assertSessionHasNoErrors();
        }
        $this->assertDatabaseCount('promo_claims', 10);
        $claim = DB::table('promo_claims')->where('item_id', $item->id)->first();
        $story = route('admin.launch-promo.story', $claim->id);
        $this->actingAs($owner)->patch($story)->assertForbidden();
        $this->actingAs($admin)->patch($story)->assertRedirect(route('admin.launch-promo.index'));
        $this->get(route('admin.launch-promo.index', ['owners_per_page' => 5]))->assertOk()
            ->assertViewHas('owners', fn ($owners) => $owners->count() === 5 && $owners->total() === 10)
            ->assertSee('Story tayang')->assertSee('0 dari 10 slot tersisa');
    }

    public function test_renter_quota_applies_to_ten_distinct_accounts_and_releases_cancelled_and_expired_bookings(): void
    {
        $this->startPromo();
        $owner = User::factory()->create();
        UserPaymentMethod::factory()->for($owner)->create();
        $item = Item::factory()->for($owner)->create(['daily_price' => 150000, 'quantity' => 15]);
        $renters = User::factory()->count(11)->create();
        $allocated = [];

        foreach ($renters as $index => $renter) {
            $booking = $this->openPayment($item, $renter);
            $this->assertSame($index < 10 ? '10000.00' : '0.00', $booking->promo_discount);
            $allocated[] = $booking;
        }

        $this->actingAs($renters[0])->patch(route('my-bookings.cancel', $allocated[0]))->assertSessionHasNoErrors();
        $this->assertSame('0.00', $this->openPayment($item, $renters[1])->promo_discount);
        $this->assertSame('10000.00', $this->openPayment($item, $renters[10])->promo_discount);
        $allocated[2]->update(['payment_due_at' => now()->subMinute()]);
        $this->assertSame(1, app(PaymentService::class)->expireAwaitingPayments());
        $this->assertSame(BookingStatus::Expired, $allocated[2]->fresh()->status);
        $this->assertSame('10000.00', $this->openPayment($item, User::factory()->create())->promo_discount);
        $this->assertDatabaseCount('promo_claims', 10);
    }

    public function test_combined_promo_uses_reduced_invoice_and_preserves_full_owner_payout(): void
    {
        Storage::fake('public');
        Storage::fake('local');
        $admin = $this->startPromo();
        $owner = User::factory()->create();
        UserPaymentMethod::factory()->for($owner)->create();
        $item = $this->publish($owner);
        $renter = User::factory()->create();
        $booking = $this->openPayment($item, $renter, delivery: true);

        $this->assertSame('110000.00', $booking->total_amount);
        $this->assertSame('10000.00', $booking->invoice_snapshot['booking']['promo_discount']);
        $this->assertSame('5000.00', $booking->payout->promo_commission_return);
        $this->assertSame('0.00', $booking->payout->commission_amount);
        $this->assertSame('120000.00', $booking->payout->amount);
        $this->actingAs($renter)->get(route('my-bookings.show', $booking))->assertOk()->assertSee('Diskon promo Pinjemin')->assertSee('Rp 110.000');
        $this->get(route('bookings.invoice', $booking))->assertDownload('INV-'.$booking->booking_code.'.pdf');
        $this->post(route('my-bookings.payments.store', $booking), [
            'payment_plan' => 'full_transfer', 'method_index' => 0, 'proof' => UploadedFile::fake()->image('payment.jpg'),
            'transferred_at' => now(Booking::RentalTimezone)->format('Y-m-d H:i'),
        ])->assertSessionHasNoErrors();
        $payment = $booking->payments()->sole();
        $this->assertSame('110000.00', $payment->amount);
        $this->actingAs($admin)->patch(route('admin.payments.review', [$booking, $payment]), [
            'decision' => 'verify', 'transaction_reference' => 'PROMO-IN-001',
        ])->assertSessionHasNoErrors();
        $this->assertSame('110000.00', $booking->fresh()->payment_receipt_snapshot['invoice']['booking']['total_amount']);

        $snapshot = $booking->fulfillment_snapshot;
        unset($snapshot['inspection_policy']);
        $booking->update(['fulfillment_snapshot' => $snapshot]);
        $this->travel(2)->days();
        $this->actingAs($owner)->patch(route('incoming-bookings.hand-over', $booking))->assertSessionHasNoErrors();
        $this->patch(route('incoming-bookings.complete', $booking))->assertSessionHasNoErrors();
        $this->actingAs($admin)->patch(route('bookings.payout', $booking), ['action' => 'start'])->assertSessionHasNoErrors();
        $this->patch(route('bookings.payout', $booking), [
            'action' => 'paid', 'paid_at' => now(Booking::RentalTimezone)->format('Y-m-d H:i'),
            'transaction_reference' => 'PROMO-OUT-001', 'proof' => UploadedFile::fake()->image('payout.jpg'),
        ])->assertSessionHasNoErrors();
        $this->assertDatabaseHas('booking_payouts', ['booking_id' => $booking->id, 'status' => 'paid', 'amount' => 120000]);
        $this->get(route('admin.finance'))->assertOk()->assertViewHas('held', 0.0)->assertViewHas('fundedDiscounts', 10000.0);
    }

    public function test_owner_benefit_can_be_reused_after_cancellation_and_is_capped_after_the_signup_week(): void
    {
        Storage::fake('public');
        $this->startPromo();
        $owner = User::factory()->create();
        UserPaymentMethod::factory()->for($owner)->create();
        $item = $this->publish($owner, price: 300000);
        $renter = User::factory()->create();
        $cancelled = $this->openPayment($item, $renter);
        $this->actingAs($renter)->patch(route('my-bookings.cancel', $cancelled))->assertSessionHasNoErrors();

        $this->travel(8)->days();
        $booking = $this->openPayment($item, User::factory()->create());
        $this->assertSame('0.00', $booking->promo_discount);
        $this->assertSame('10000.00', $booking->payout->promo_commission_return);
        $this->assertSame('5000.00', $booking->payout->commission_amount);
        $this->assertSame('295000.00', $booking->payout->amount);

        $this->actingAs($booking->renter)->patch(route('my-bookings.cancel', $booking))->assertSessionHasNoErrors();
        $this->travel(22)->days();
        $afterWindow = $this->openPayment($item, User::factory()->create());
        $this->assertSame('0.00', $afterWindow->payout->promo_commission_return);
        $this->assertSame('15000.00', $afterWindow->payout->commission_amount);
    }

    private function startPromo(): User
    {
        $this->travelTo(CarbonImmutable::parse('2026-11-29 01:00:00', 'UTC'));
        $admin = User::factory()->admin()->create();
        $this->actingAs($admin)->patch(route('admin.launch-promo.update'), ['starts_at' => '2026-11-29T09:00'])->assertSessionHasNoErrors();
        UserPaymentMethod::factory()->for($admin)->create(['is_platform' => true]);
        $this->travel(1)->hour();

        return $admin;
    }

    private function publish(User $owner, int $price = 100000, string $name = 'Kamera Promo'): Item
    {
        $this->actingAs($owner)->post(route('my-items.store'), [
            'name' => $name,
            'category_id' => Category::factory()->create()->id,
            'description' => 'Kamera dalam kondisi baik dan sudah diperiksa.',
            'condition' => ItemCondition::values()[0],
            'daily_price' => $price,
            'quantity' => 2,
            'city' => 'Medan',
            'address' => 'Jalan Pelangi 10',
            'is_active' => '1',
            'delivery_enabled' => '1',
            'photos' => [UploadedFile::fake()->image('camera.jpg')],
        ])->assertSessionHasNoErrors();

        return $owner->items()->where('name', $name)->sole();
    }

    private function openPayment(Item $item, User $renter, bool $delivery = false): Booking
    {
        $date = now(Booking::RentalTimezone)->addDays(2)->toDateString();
        $booking = app(BookingService::class)->create($renter, $item, [
            'requirements_accepted' => true,
            'start_date' => $date, 'end_date' => $date, 'quantity' => 1,
            'fulfillment_method' => $delivery ? Booking::Delivery : Booking::Pickup,
            'recipient_name' => 'Penyewa', 'recipient_phone' => '08123456789', 'recipient_city' => 'Medan', 'recipient_address' => 'Jalan Penyewa 1',
        ]);
        if ($delivery) {
            $this->actingAs($item->user)->patch(route('incoming-bookings.quote-delivery', $booking), ['delivery_fee' => 20000])->assertSessionHasNoErrors();
            $this->actingAs($renter)->patch(route('my-bookings.confirm-delivery', $booking))->assertSessionHasNoErrors();
        } else {
            $this->actingAs($item->user)->patch(route('incoming-bookings.approve', $booking))->assertSessionHasNoErrors();
        }

        return $booking->refresh();
    }
}
