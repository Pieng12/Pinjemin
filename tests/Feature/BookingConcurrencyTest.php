<?php

namespace Tests\Feature;

use App\BookingStatus;
use App\Models\Booking;
use App\Models\Item;
use App\Models\User;
use App\Models\UserPaymentMethod;
use App\Services\BookingService;
use Closure;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Symfony\Component\Process\Process;
use Tests\TestCase;

class BookingConcurrencyTest extends TestCase
{
    public function test_simultaneous_mysql_approvals_cannot_overbook_one_unit(): void
    {
        $this->withIsolatedMysql(function (array $environment): void {
            $item = Item::factory()->create(['quantity' => 1]);
            UserPaymentMethod::factory()->for($item->user)->create(['is_primary' => true]);
            $date = now(Booking::RentalTimezone)->addDays(2)->toDateString();
            $bookings = Booking::factory()->count(2)->for($item)->create(['start_date' => $date, 'end_date' => $date, 'quantity' => 1]);

            $this->assertSame([0, 3], $this->runConcurrentApprovals($bookings, $environment));
            $this->assertSame(1, Booking::query()->where('status', BookingStatus::AwaitingPayment->value)->count());
            $this->assertSame(1, Booking::query()->where('status', BookingStatus::Pending->value)->count());
        });
    }

    public function test_simultaneous_mysql_approvals_for_different_items_cannot_share_the_last_promo_slot(): void
    {
        $this->withIsolatedMysql(function (array $environment): void {
            DB::table('promo_campaigns')->where('id', 1)->update(['starts_at' => now()->subMinute()]);
            UserPaymentMethod::factory()->for(User::factory()->admin())->create(['is_platform' => true]);
            $owner = User::factory()->create();
            UserPaymentMethod::factory()->for($owner)->create();
            $items = Item::factory()->for($owner)->count(2)->create(['quantity' => 10, 'daily_price' => 100000]);
            $date = now(Booking::RentalTimezone)->addDays(2)->toDateString();
            $create = fn (Item $item): Booking => app(BookingService::class)->create(User::factory()->create(), $item, [
                'requirements_accepted' => true,
                'start_date' => $date, 'end_date' => $date, 'quantity' => 1, 'fulfillment_method' => Booking::Pickup,
            ]);
            for ($index = 0; $index < 9; $index++) {
                app(BookingService::class)->approve($create($items[0]));
            }
            $candidates = new Collection([$create($items[0]), $create($items[1])]);

            $this->assertSame([0, 0], $this->runConcurrentApprovals($candidates, $environment));
            $receivedDiscounts = Booking::query()->whereKey($candidates->modelKeys())->orderBy('promo_discount')->pluck('promo_discount')->all();
            $this->assertSame(['0.00', '10000.00'], $receivedDiscounts);
            $this->assertDatabaseCount('promo_claims', 10);
        });
    }

    /** @param Closure(array<string, mixed>): void $scenario */
    private function withIsolatedMysql(Closure $scenario): void
    {
        $mysql = config('database.connections.mysql');
        $mysql['database'] = null;
        $mysql['url'] = null;
        config(['database.connections.booking_test_admin' => $mysql]);
        try {
            DB::connection('booking_test_admin')->getPdo();
        } catch (\PDOException $exception) {
            $this->markTestSkipped('MySQL tidak tersedia untuk pengujian konkurensi terisolasi.');
        }

        $database = 'pinjemin_booking_test_'.bin2hex(random_bytes(6));
        $this->assertMatchesRegularExpression('/^pinjemin_booking_test_[a-f0-9]{12}$/', $database);
        try {
            DB::connection('booking_test_admin')->statement('CREATE DATABASE `'.$database.'`');
        } catch (QueryException $exception) {
            $this->markTestSkipped('Akun MySQL tidak dapat membuat database pengujian sementara.');
        }
        $originalDefault = config('database.default');
        try {
            $mysql['database'] = $database;
            config(['database.connections.booking_mysql_test' => $mysql, 'database.default' => 'booking_mysql_test']);
            Artisan::call('migrate', ['--database' => 'booking_mysql_test', '--force' => true, '--no-interaction' => true]);
            $scenario([
                'APP_ENV' => 'testing', 'DB_CONNECTION' => 'mysql', 'DB_DATABASE' => $database, 'DB_URL' => '',
                'DB_HOST' => (string) $mysql['host'], 'DB_PORT' => (string) $mysql['port'],
                'DB_USERNAME' => $mysql['username'], 'DB_PASSWORD' => $mysql['password'],
                'CACHE_STORE' => 'array', 'SESSION_DRIVER' => 'array',
            ]);
        } finally {
            DB::purge('booking_mysql_test');
            config(['database.default' => $originalDefault]);
            DB::connection('booking_test_admin')->statement('DROP DATABASE `'.$database.'`');
            DB::purge('booking_test_admin');
        }
    }

    /**
     * @param  Collection<int, Booking>  $bookings
     * @param  array<string, mixed>  $environment
     * @return list<int>
     */
    private function runConcurrentApprovals(Collection $bookings, array $environment): array
    {
        $workers = [];
        $code = <<<'PHP'
                require $argv[1].'/vendor/autoload.php';
                $app = require $argv[1].'/bootstrap/app.php';
                $app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
                try {
                    $app->make(App\Services\BookingService::class)->approve(App\Models\Booking::where('booking_code', $argv[2])->firstOrFail());
                    exit(0);
                } catch (Illuminate\Validation\ValidationException $exception) {
                    exit(3);
                }
            PHP;
        try {
            foreach ($bookings as $booking) {
                $worker = new Process([PHP_BINARY, '-r', $code, base_path(), $booking->booking_code], base_path(), $environment, timeout: 30);
                $worker->start();
                $workers[] = $worker;
            }
            $exitCodes = [];
            foreach ($workers as $worker) {
                $exitCodes[] = $worker->wait();
                $this->assertContains($worker->getExitCode(), [0, 3], $worker->getErrorOutput());
            }
            sort($exitCodes);

            return $exitCodes;
        } finally {
            foreach ($workers as $worker) {
                if ($worker->isRunning()) {
                    $worker->stop();
                }
            }
        }

    }
}
