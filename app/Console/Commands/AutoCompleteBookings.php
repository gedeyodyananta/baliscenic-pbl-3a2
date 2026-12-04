<?php

namespace App\Console\Commands;

use App\Actions\CompleteEligibleBookings;
use Illuminate\Console\Command;

class AutoCompleteBookings extends Command
{
    protected $signature   = 'bookings:auto-complete';
    protected $description = 'Complete verified bookings after their Bali visit date and send review invitations.';

    public function handle(CompleteEligibleBookings $action): int
    {
        $this->info('Running auto-complete for eligible bookings…');

        $count = $action->execute();

        $this->info("Done. {$count} booking(s) marked as completed.");

        return self::SUCCESS;
    }
}
