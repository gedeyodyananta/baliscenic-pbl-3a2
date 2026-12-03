<?php

namespace App\Console\Commands;

use App\Actions\CompleteEligibleBookings;
use Illuminate\Console\Command;

class AutoCompleteBookings extends Command
{
    protected $signature   = 'bookings:auto-complete';
    protected $description = 'Mark paid bookings as completed when visit_date has arrived or passed.';

    public function handle(CompleteEligibleBookings $action): int
    {
        $this->info('Running auto-complete for eligible bookings…');

        $count = $action->execute();

        $this->info("Done. {$count} booking(s) marked as completed.");

        return self::SUCCESS;
    }
}
