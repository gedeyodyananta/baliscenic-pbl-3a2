<?php

namespace Database\Seeders;

use App\Models\Booking;
use App\Models\Destination;
use App\Models\Payment;
use App\Models\PaymentAccount;
use App\Models\Review;
use App\Models\User;
use App\Support\BaliTime;
use Carbon\CarbonImmutable;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use LogicException;

class LocalReviewFixtureSeeder extends Seeder
{
    private const ACCOUNTS = [
        'id' => 'mobile-audit@example.test',
        'en' => 'other-mobile-audit@example.test',
    ];

    public function run(): void
    {
        $database = DB::connection();
        $fixturePath = sys_get_temp_dir().'/baliscenic-content-enrichment/review-fixtures.sqlite';
        $resolvedFixture = realpath($fixturePath);

        if (! app()->environment('testing')
            || $database->getDriverName() !== 'sqlite'
            || $resolvedFixture === false
            || $resolvedFixture !== realpath($database->getDatabaseName())) {
            throw new LogicException('Review fixtures require the isolated review-fixtures.sqlite testing database.');
        }

        [$created, $reused, $reviewed] = DB::transaction(function (): array {
            $accounts = User::whereIn('email', array_values(self::ACCOUNTS))->get()->keyBy('email');
            foreach (self::ACCOUNTS as $email) {
                if (! $accounts->get($email)?->isCustomer()) {
                    throw new LogicException("The existing QA customer {$email} is required.");
                }
            }

            $created = $reused = $reviewed = 0;
            $visitDate = CarbonImmutable::yesterday(BaliTime::TIMEZONE)->toDateString();

            foreach (DemoReviewContent::byDestination() as $slug => $reviews) {
                $destination = Destination::where('slug', $slug)->firstOrFail();

                foreach ($reviews as $locale => [$rating, $comment]) {
                    $customer = $accounts->get(self::ACCOUNTS[$locale]);
                    $prefix = $locale === 'id' ? '[ULASAN UJI]' : '[TEST REVIEW]';
                    $code = sprintf('TEST-RV-%02d-%s', $destination->id, strtoupper($locale));
                    $testComment = "{$prefix} {$comment}";

                    if (Review::withTrashed()->where('destination_id', $destination->id)
                        ->where('locale', $locale)->where('comment', $testComment)
                        ->whereHas('booking', fn ($query) => $query->where('user_id', $customer->id))->exists()) {
                        continue;
                    }

                    $booking = Booking::where('booking_code', $code)->first();
                    if ($booking === null) {
                        $booking = $customer->bookings()
                            ->where('destination_id', $destination->id)
                            ->where('status', Booking::STATUS_COMPLETED)
                            ->whereDate('visit_date', '<=', $visitDate)
                            ->whereNotIn('id', Review::withTrashed()->select('booking_id'))
                            ->with(['review', 'paymentAttempts', 'payments'])
                            ->orderBy('id')->get()->first(fn (Booking $candidate) => $candidate->canReview());

                        if ($booking !== null) {
                            $reused++;
                        } else {
                            $booking = $this->simulatedBooking($code, $customer, $destination, $visitDate);
                            $created++;
                        }
                    }

                    if ($booking->user_id !== $customer->id
                        || $booking->destination_id !== $destination->id
                        || Review::withTrashed()->where('booking_id', $booking->id)->exists()
                        || ! $booking->canReview()) {
                        throw new LogicException("The fixture booking {$code} is already used or ineligible.");
                    }

                    // Pending fixtures exercise the moderation UI without invoking submission or reward side effects.
                    Review::create([
                        'booking_id' => $booking->id,
                        'destination_id' => $destination->id,
                        'rating' => $rating,
                        'comment' => $testComment,
                        'locale' => $locale,
                        'status' => Review::STATUS_PENDING,
                    ]);
                    $reviewed++;
                }
            }

            return [$created, $reused, $reviewed];
        }, 3);

        $this->command?->info("Created {$created} simulated bookings, reused {$reused} eligible bookings, and added {$reviewed} pending test reviews.");
    }

    private function simulatedBooking(string $code, User $customer, Destination $destination, string $visitDate): Booking
    {
        $booking = Booking::create([
            'booking_code' => $code,
            'user_id' => $customer->id,
            'destination_id' => $destination->id,
            'customer_name' => '[SIMULATED BOOKING] '.$customer->name,
            'email' => $customer->email,
            'phone' => '0000000000',
            'visit_date' => $visitDate,
            'ticket_quantity' => 1,
            'total_amount' => $destination->ticket_price,
            'status' => Booking::STATUS_COMPLETED,
        ]);

        $account = PaymentAccount::firstOrCreate(
            ['account_holder' => '[QA ONLY] Simulated manual payment'],
            ['type' => 'bank', 'is_active' => false],
        );

        // This evidence uses the app's manual-payment fixture path in the isolated database only.
        $booking->payments()->create([
            'payment_account_id' => $account->id,
            'transfer_proof' => "test-fixtures/{$code}-simulated",
            'verification_status' => Payment::STATUS_VALID,
            'uploaded_at' => now(),
            'verified_at' => now(),
        ]);

        return $booking;
    }
}
