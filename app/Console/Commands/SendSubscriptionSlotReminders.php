<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\Booking;
use App\Models\Subscription;
use App\Services\BookingNotificationService;
use Carbon\Carbon;
use Illuminate\Support\Facades\Log;

class SendSubscriptionSlotReminders extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'carwash:send-subscription-reminders
                            {--force : Send reminder regardless of the 30-minute time window}
                            {--booking= : Target a specific booking ID}
                            {--date= : Target a specific date (YYYY-MM-DD, defaults to today in Asia/Kolkata)}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Send 30-minute advance slot reminders with progressive wash history for subscription plans (4-wash and 26-wash) to Customer, Admin, and Franchisee Admin.';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $force = (bool) $this->option('force');
        $targetBookingId = $this->option('booking');
        $targetDate = $this->option('date') ?: Carbon::now('Asia/Kolkata')->format('Y-m-d');

        $this->info("Checking subscription wash bookings for date: {$targetDate} (Timezone: Asia/Kolkata)...");

        $query = Booking::with(['customer', 'package', 'vehicle', 'franchisee.user'])
            ->whereNotIn('status', ['cancelled', 'completed']);

        if ($targetBookingId) {
            $query->where('id', $targetBookingId);
        } else {
            $query->whereDate('booking_date', $targetDate);

            // Filter for subscriptions: payment_method = subscription OR has subscription_id OR package is subscription
            $query->where(function ($q) {
                $q->where('payment_method', 'subscription')
                  ->orWhereNotNull('subscription_id')
                  ->orWhereHas('package', function ($sub) {
                      $sub->where('is_subscription', true)
                          ->orWhere('max_bookings', '>', 1);
                  });
            });

            if (!$force) {
                $query->whereNull('slot_reminder_sent_at');
            }
        }

        $bookings = $query->get();

        if ($bookings->isEmpty()) {
            $this->info("No eligible subscription wash bookings found for reminder processing.");
            return Command::SUCCESS;
        }

        $now = Carbon::now('Asia/Kolkata');
        $sentCount = 0;
        $skippedCount = 0;

        foreach ($bookings as $booking) {
            if (!$force && $booking->slot_reminder_sent_at) {
                $skippedCount++;
                continue;
            }

            // Parse slot starting time
            $slotTime = (string) $booking->slot_time;
            $parts = preg_split('/[-–—]/', $slotTime);
            $startStr = trim($parts[0] ?? '');

            if (!$startStr) {
                $this->warn("Booking #{$booking->id} has invalid slot_time: '{$slotTime}'. Skipping.");
                $skippedCount++;
                continue;
            }

            try {
                $slotStart = Carbon::parse($booking->booking_date . ' ' . $startStr, 'Asia/Kolkata');
            } catch (\Throwable $e) {
                $this->warn("Could not parse slot start time for booking #{$booking->id} ('{$booking->booking_date} {$startStr}'): " . $e->getMessage());
                $skippedCount++;
                continue;
            }

            // Calculate minutes until slot start
            $minutesUntilSlot = $now->diffInMinutes($slotStart, false);

            if (!$force) {
                // We target approximately 30 minutes before the slot time.
                // Allow a window between 0 and 35 minutes before the slot.
                if ($minutesUntilSlot < 0 || $minutesUntilSlot > 35) {
                    $this->line("Booking #{$booking->id} slot starts in {$minutesUntilSlot} min(s). Outside 0-35 min window. Skipped.");
                    $skippedCount++;
                    continue;
                }
            }

            // Determine wash sequence and all previous washes for this subscription
            $allWashes = collect();

            if ($booking->subscription_id) {
                $allWashes = Booking::where('subscription_id', $booking->subscription_id)
                    ->orderBy('booking_date', 'asc')
                    ->orderBy('id', 'asc')
                    ->get();
            }

            if ($allWashes->isEmpty()) {
                $monthPrefix = substr($booking->booking_date, 0, 7);
                $allWashes = Booking::where('customer_id', $booking->customer_id)
                    ->where('package_id', $booking->package_id)
                    ->where(function ($q) use ($monthPrefix) {
                        $q->where('booking_date', 'like', "{$monthPrefix}%")
                          ->orWhere('payment_method', 'subscription');
                    })
                    ->where('status', '!=', 'cancelled')
                    ->orderBy('booking_date', 'asc')
                    ->orderBy('id', 'asc')
                    ->get();
            }

            $packageMax = (int) ($booking->package?->max_bookings ?? 4);
            $totalWashes = max($packageMax, $allWashes->count());

            $washIndex = $allWashes->search(fn($b) => $b->id === $booking->id);
            $washNumber = ($washIndex !== false) ? ($washIndex + 1) : 1;

            // Collect all previous washes before this wash
            $previousWashes = [];
            if ($washIndex !== false && $washIndex > 0) {
                for ($i = 0; $i < $washIndex; $i++) {
                    $prev = $allWashes->get($i);
                    if ($prev) {
                        $previousWashes[] = [
                            'wash_number'  => $i + 1,
                            'booking_id'   => $prev->id,
                            'date'         => Carbon::parse($prev->booking_date)->format('d M Y'),
                            'slot_time'    => $prev->slot_time,
                            'status'       => $prev->status,
                            'completed_at' => $prev->updated_at ? $prev->updated_at->format('d M Y, h:i A') : null,
                        ];
                    }
                }
            }

            $this->info("Dispatching 30-min reminder for Booking #{$booking->id}: Wash {$washNumber} of {$totalWashes} (" . count($previousWashes) . " prior washes recorded)...");

            $dispatched = BookingNotificationService::sendSubscriptionSlotReminderNotifications(
                $booking,
                $washNumber,
                $totalWashes,
                $previousWashes
            );

            if ($dispatched) {
                $this->info("✓ Successfully sent reminder emails for Booking #{$booking->id} (Wash {$washNumber}/{$totalWashes})");
                $sentCount++;
            } else {
                $this->warn("⚠ Notice: Reminder was skipped or already sent for Booking #{$booking->id}");
                $skippedCount++;
            }
        }

        $this->info("Finished: {$sentCount} subscription reminder email(s) dispatched, {$skippedCount} skipped.");
        return Command::SUCCESS;
    }
}
