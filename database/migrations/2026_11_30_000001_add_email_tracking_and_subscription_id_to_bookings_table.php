<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('bookings', function (Blueprint $table) {
            if (!Schema::hasColumn('bookings', 'subscription_id')) {
                $table->foreignId('subscription_id')->nullable()->after('customer_id')->constrained('subscriptions')->nullOnDelete();
            }
            if (!Schema::hasColumn('bookings', 'booking_email_sent_at')) {
                $table->timestamp('booking_email_sent_at')->nullable()->after('status');
            }
            if (!Schema::hasColumn('bookings', 'completion_email_sent_at')) {
                $table->timestamp('completion_email_sent_at')->nullable()->after('booking_email_sent_at');
            }
            if (!Schema::hasColumn('bookings', 'slot_reminder_sent_at')) {
                $table->timestamp('slot_reminder_sent_at')->nullable()->after('completion_email_sent_at');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('bookings', function (Blueprint $table) {
            if (Schema::hasColumn('bookings', 'subscription_id')) {
                $table->dropForeign(['subscription_id']);
                $table->dropColumn('subscription_id');
            } 
            
            if (Schema::hasColumn('bookings', 'slot_reminder_sent_at')) {
                $table->dropColumn('slot_reminder_sent_at');
            }

            if (Schema::hasColumn('bookings', 'completion_email_sent_at')) {
                $table->dropColumn('completion_email_sent_at');
            }
            if (Schema::hasColumn('bookings', 'booking_email_sent_at')) {
                $table->dropColumn('booking_email_sent_at');
            }
        });
    }
};
