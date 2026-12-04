<?php

namespace Database\Seeders;

use App\Models\Booking;
use App\Models\Destination;
use App\Models\Review;
use App\Models\Scopes\ExcludeDemoRecords;
use App\Models\User;
use App\Support\BaliTime;
use Carbon\CarbonImmutable;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use LogicException;

class DemoReviewSeeder extends Seeder
{
    private const ACCOUNT = 'midtrans@example.com';

    public function run(): void
    {
        $connection = DB::connection();
        if (PHP_SAPI !== 'cli' || ! app()->environment('local')
            || getenv('BALI_SCENIC_SEED_DEMO_REVIEWS') !== '1'
            || $connection->getDriverName() !== 'mysql'
            || ! in_array($connection->getConfig('host'), ['127.0.0.1', 'localhost', '::1'], true)) {
            throw new LogicException('DemoReviewSeeder requires the local CLI, loopback MySQL, and BALI_SCENIC_SEED_DEMO_REVIEWS=1.');
        }

        [$bookings, $reviews] = DB::transaction(function (): array {
            $tester = User::where('email', self::ACCOUNT)->where('role', User::ROLE_CUSTOMER)
                ->where('is_active', true)->lockForUpdate()->firstOrFail();
            $visitDate = CarbonImmutable::yesterday(BaliTime::TIMEZONE)->toDateString();
            $bookings = $reviews = 0;

            foreach (DemoReviewContent::byDestination() as $slug => $translations) {
                $destination = Destination::where('slug', $slug)->firstOrFail();

                foreach ($translations as $locale => [$rating, $comment]) {
                    $code = sprintf('DEMO-RV-%d-%s', $destination->id, strtoupper($locale));
                    $booking = Booking::withoutGlobalScope(ExcludeDemoRecords::class)
                        ->where('booking_code', $code)->first();

                    if ($booking === null) {
                        $booking = Booking::forceCreate([
                            'booking_code' => $code,
                            'user_id' => $tester->id,
                            'destination_id' => $destination->id,
                            'customer_name' => 'Demo booking',
                            'email' => $tester->email,
                            'phone' => '0000000000',
                            'visit_date' => $visitDate,
                            'ticket_quantity' => 1,
                            'total_amount' => 0,
                            'status' => Booking::STATUS_COMPLETED,
                            'is_demo' => true,
                        ]);
                        $bookings++;
                    }

                    if (! $booking->is_demo || $booking->user_id !== $tester->id
                        || $booking->destination_id !== $destination->id) {
                        throw new LogicException("Demo booking code {$code} is already assigned to a different record.");
                    }

                    $review = Review::withoutGlobalScope(ExcludeDemoRecords::class)->withTrashed()
                        ->where('booking_id', $booking->id)->first();

                    if ($review !== null) {
                        if (! $review->is_demo || $review->locale !== $locale || $review->destination_id !== $destination->id) {
                            throw new LogicException("Demo booking {$code} already has a different review.");
                        }

                        continue;
                    }

                    Review::forceCreate([
                        'booking_id' => $booking->id,
                        'destination_id' => $destination->id,
                        'locale' => $locale,
                        'rating' => $rating,
                        'comment' => $comment,
                        'status' => Review::STATUS_APPROVED,
                        'is_demo' => true,
                    ]);
                    $reviews++;
                }
            }

            return [$bookings, $reviews];
        }, 3);

        $this->command?->info("Created {$bookings} simulated bookings and {$reviews} approved demo reviews.");
    }
}
