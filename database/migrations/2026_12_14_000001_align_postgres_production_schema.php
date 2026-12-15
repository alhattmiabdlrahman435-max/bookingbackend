<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Create app_settings table (previously only in Supabase SQL)
        if (!Schema::hasTable('app_settings')) {
            Schema::create('app_settings', function (Blueprint $table) {
                $table->string('id', 50)->primary()->default('general');
                $table->string('platform_name', 150)->default('نزيل - منصة الحجوزات الفندقية');
                $table->string('default_currency', 10)->default('SAR');
                $table->string('vat_rate', 10)->default('15%');
                $table->string('tourism_tax_rate', 10)->default('5%');
                $table->boolean('enable_apple_pay')->default(true);
                $table->boolean('enable_credit_card')->default(true);
                $table->boolean('enable_stc_pay')->default(true);
                $table->boolean('enable_bank_transfer')->default(false);
                $table->boolean('enable_jeeb')->default(true);
                $table->boolean('enable_kuraimi')->default(true);
                $table->boolean('enable_pay_on_arrival')->default(true);
                $table->boolean('notify_new_booking')->default(true);
                $table->boolean('notify_cancellation')->default(true);
                $table->boolean('weekly_financial_report')->default(false);
                $table->string('min_app_version', 20)->default('1.0.0');
                $table->boolean('maintenance_mode')->default(false);
                $table->timestamp('updated_at')->nullable();
            });

            DB::table('app_settings')->insert([
                'id' => 'general',
                'platform_name' => 'نزيل - منصة الحجوزات الفندقية',
                'default_currency' => 'SAR',
                'vat_rate' => '0%',
                'tourism_tax_rate' => '0%',
                'enable_apple_pay' => true,
                'enable_credit_card' => true,
                'enable_stc_pay' => true,
                'enable_bank_transfer' => false,
                'enable_jeeb' => true,
                'enable_kuraimi' => true,
                'enable_pay_on_arrival' => true,
                'notify_new_booking' => true,
                'notify_cancellation' => true,
                'weekly_financial_report' => false,
                'min_app_version' => '1.0.0',
                'maintenance_mode' => false,
                'updated_at' => now(),
            ]);
        }

        // 2. Create property_amenities pivot table if missing
        if (!Schema::hasTable('property_amenities')) {
            Schema::create('property_amenities', function (Blueprint $table) {
                $table->uuid('property_id');
                $table->string('amenity_id', 50);
                $table->primary(['property_id', 'amenity_id']);
                $table->index('amenity_id', 'idx_property_amenities_amenity');

                $table->foreign('property_id')
                    ->references('id')
                    ->on('properties')
                    ->onDelete('cascade');

                $table->foreign('amenity_id')
                    ->references('id')
                    ->on('amenities')
                    ->onDelete('cascade');
            });
        }

        // 3. Add missing columns on amenities, users, banners
        if (Schema::hasTable('amenities') && !Schema::hasColumn('amenities', 'icon_name')) {
            Schema::table('amenities', function (Blueprint $table) {
                $table->string('icon_name')->nullable()->after('name_en');
            });
        }

        if (Schema::hasTable('users') && !Schema::hasColumn('users', 'date_of_birth')) {
            Schema::table('users', function (Blueprint $table) {
                $table->date('date_of_birth')->nullable()->after('age');
            });
        }

        if (Schema::hasTable('banners')) {
            Schema::table('banners', function (Blueprint $table) {
                if (!Schema::hasColumn('banners', 'start_date')) {
                    $table->timestamp('start_date')->nullable()->after('views_count');
                }
                if (!Schema::hasColumn('banners', 'end_date')) {
                    $table->timestamp('end_date')->nullable()->after('start_date');
                }
            });
        }

        if (Schema::hasTable('support_tickets') && Schema::hasColumn('support_tickets', 'user_id')) {
            Schema::table('support_tickets', function (Blueprint $table) {
                $table->uuid('user_id')->nullable()->change();
            });
        }

        // 4. Add PostgreSQL performance & foreign-key lookup indexes
        $this->addIndexIfMissing('properties', ['category_id'], 'idx_properties_category');
        $this->addIndexIfMissing('properties', ['city_id'], 'idx_properties_city');
        $this->addIndexIfMissing('properties', ['owner_id'], 'idx_properties_owner');
        $this->addIndexIfMissing('properties', ['is_active', 'rating'], 'idx_properties_active_rating');
        $this->addIndexIfMissing('properties', ['base_price'], 'idx_properties_base_price');

        $this->addIndexIfMissing('rooms', ['property_id'], 'idx_rooms_property');
        $this->addIndexIfMissing('rooms', ['property_id', 'is_available'], 'idx_rooms_property_available');

        $this->addIndexIfMissing('bookings', ['guest_id'], 'idx_bookings_guest');
        $this->addIndexIfMissing('bookings', ['property_id'], 'idx_bookings_property');
        $this->addIndexIfMissing('bookings', ['room_id'], 'idx_bookings_room');
        $this->addIndexIfMissing('bookings', ['status'], 'idx_bookings_status');
        $this->addIndexIfMissing('bookings', ['check_in_date', 'check_out_date'], 'idx_bookings_dates');
        $this->addIndexIfMissing('bookings', ['created_at'], 'idx_bookings_created_at');

        $this->addIndexIfMissing('reviews', ['property_id'], 'idx_reviews_property');
        $this->addIndexIfMissing('reviews', ['user_id'], 'idx_reviews_user');
        $this->addIndexIfMissing('reviews', ['booking_id'], 'idx_reviews_booking');

        $this->addIndexIfMissing('favorites', ['user_id'], 'idx_favorites_user');
        $this->addIndexIfMissing('favorites', ['property_id'], 'idx_favorites_property');

        $this->addIndexIfMissing('support_tickets', ['user_id'], 'idx_support_tickets_user');
        $this->addIndexIfMissing('support_tickets', ['status'], 'idx_support_tickets_status');

        $this->addIndexIfMissing('user_notifications', ['user_id', 'is_read'], 'idx_user_notifications_user_read');
        $this->addIndexIfMissing('user_notifications', ['notification_id'], 'idx_user_notifications_notification');

        $this->addIndexIfMissing('banners', ['is_active', 'position'], 'idx_banners_active_position');
    }

    public function down(): void
    {
        Schema::dropIfExists('property_amenities');
        Schema::dropIfExists('app_settings');

        if (Schema::hasTable('amenities') && Schema::hasColumn('amenities', 'icon_name')) {
            Schema::table('amenities', fn (Blueprint $table) => $table->dropColumn('icon_name'));
        }
        if (Schema::hasTable('users') && Schema::hasColumn('users', 'date_of_birth')) {
            Schema::table('users', fn (Blueprint $table) => $table->dropColumn('date_of_birth'));
        }
        if (Schema::hasTable('banners')) {
            Schema::table('banners', function (Blueprint $table) {
                if (Schema::hasColumn('banners', 'end_date')) {
                    $table->dropColumn('end_date');
                }
                if (Schema::hasColumn('banners', 'start_date')) {
                    $table->dropColumn('start_date');
                }
            });
        }
    }

    private function addIndexIfMissing(string $table, array $columns, string $indexName): void
    {
        if (!Schema::hasTable($table) || Schema::hasIndex($table, $indexName)) {
            return;
        }

        Schema::table($table, function (Blueprint $table) use ($columns, $indexName) {
            $table->index($columns, $indexName);
        });
    }
};
