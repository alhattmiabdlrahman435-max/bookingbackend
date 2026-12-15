<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Categories
        Schema::create('categories', function (Blueprint $table) {
            $table->string('id')->primary();
            $table->string('key')->unique();
            $table->string('name_ar');
            $table->string('name_en')->nullable();
            $table->text('description_ar')->nullable();
            $table->string('icon_name')->nullable();
            $table->string('color')->nullable();
            $table->boolean('is_active')->default(true);
            $table->integer('properties_count')->default(0);
            $table->timestamp('created_at')->useCurrent();
        });

        // 2. Cities
        Schema::create('cities', function (Blueprint $table) {
            $table->string('id')->primary();
            $table->string('name_ar');
            $table->string('name_en')->nullable();
            $table->string('country')->default('SA');
            $table->string('region')->nullable();
            $table->string('image_url')->nullable();
            $table->text('description_ar')->nullable();
            $table->boolean('is_popular_destination')->default(false);
            $table->double('latitude')->nullable();
            $table->double('longitude')->nullable();
            $table->timestamp('created_at')->useCurrent();
        });

        // 3. Amenities
        Schema::create('amenities', function (Blueprint $table) {
            $table->string('id')->primary();
            $table->string('name_ar');
            $table->string('name_en')->nullable();
            $table->string('icon')->nullable();
            $table->string('category')->nullable();
        });

        // 4. Update/Create Users
        if (!Schema::hasTable('users')) {
            Schema::create('users', function (Blueprint $table) {
                $table->uuid('id')->primary();
                $table->string('full_name')->nullable();
                $table->string('email')->nullable()->unique();
                $table->string('phone')->nullable()->unique();
                $table->string('password')->nullable();
                $table->string('avatar_url')->nullable();
                $table->string('role')->default('guest');
                $table->string('status')->default('active');
                $table->string('loyalty_tier')->default('bronze');
                $table->integer('loyalty_points')->default(0);
                $table->integer('total_bookings_count')->default(0);
                $table->string('preferred_language')->default('ar');
                $table->string('preferred_currency')->default('SAR');
                $table->string('marital_status')->nullable();
                $table->boolean('is_profile_completed')->default(false);
                $table->integer('age')->nullable();
                $table->string('national_id')->nullable();
                $table->string('fcm_token')->nullable();
                $table->rememberToken();
                $table->timestamps();
            });
        }

        // 5. Properties
        Schema::create('properties', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('name_ar');
            $table->string('name_en')->nullable();
            $table->text('description_ar')->nullable();
            $table->text('description_en')->nullable();
            $table->string('category_id')->nullable();
            $table->string('city_id')->nullable();
            $table->string('city_name')->nullable();
            $table->text('address')->nullable();
            $table->double('latitude')->nullable();
            $table->double('longitude')->nullable();
            $table->decimal('base_price', 10, 2)->default(0);
            $table->string('currency')->default('SAR');
            $table->decimal('rating', 3, 2)->default(5.0);
            $table->integer('reviews_count')->default(0);
            $table->integer('star_rating')->nullable();
            $table->boolean('is_halal')->default(false);
            $table->boolean('is_sustainable')->default(false);
            $table->boolean('has_free_cancellation')->default(false);
            $table->boolean('has_breakfast')->default(false);
            $table->boolean('has_virtual_tour')->default(false);
            $table->decimal('discount_percentage', 5, 2)->default(0);
            $table->json('specifics')->nullable();
            $table->json('image_urls')->nullable();
            $table->json('amenities')->nullable();
            $table->boolean('is_active')->default(true);
            $table->uuid('owner_id')->nullable();
            $table->string('owner_name')->nullable();
            $table->timestamps();
        });

        // 6. Rooms
        Schema::create('rooms', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('property_id');
            $table->string('name_ar');
            $table->string('name_en')->nullable();
            $table->text('description_ar')->nullable();
            $table->text('description_en')->nullable();
            $table->decimal('price_per_night', 10, 2)->default(0);
            $table->integer('max_guests')->default(2);
            $table->integer('max_children')->default(0);
            $table->string('bed_type')->nullable();
            $table->double('room_size_sq_m')->nullable();
            $table->boolean('is_available')->default(true);
            $table->integer('remaining_rooms')->default(1);
            $table->integer('total_rooms')->default(1);
            $table->integer('booked_rooms')->default(0);
            $table->boolean('is_high_demand')->default(false);
            $table->boolean('has_free_cancellation')->default(false);
            $table->json('image_urls')->nullable();
            $table->json('amenities')->nullable();
            $table->timestamps();
        });

        // 7. Bookings
        Schema::create('bookings', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('reference_code')->unique();
            $table->uuid('property_id');
            $table->string('property_name_ar')->nullable();
            $table->string('property_name_en')->nullable();
            $table->string('property_category')->nullable();
            $table->uuid('room_id')->nullable();
            $table->string('room_name_ar')->nullable();
            $table->uuid('guest_id')->nullable();
            $table->string('guest_name')->nullable();
            $table->string('guest_phone')->nullable();
            $table->date('check_in_date');
            $table->date('check_out_date');
            $table->integer('number_of_nights')->default(1);
            $table->integer('guests_count')->default(1);
            $table->integer('children_count')->default(0);
            $table->decimal('total_price', 10, 2)->default(0);
            $table->decimal('tax_amount', 10, 2)->default(0);
            $table->decimal('discount_amount', 10, 2)->default(0);
            $table->string('promo_code')->nullable();
            $table->string('payment_method')->default('mada');
            $table->string('payment_status')->default('pending');
            $table->string('status')->default('confirmed');
            $table->text('special_requests')->nullable();
            $table->timestamp('cancellation_deadline')->nullable();
            $table->text('qr_code_data')->nullable();
            $table->timestamps();
        });

        // 8. Coupons
        Schema::create('coupons', function (Blueprint $table) {
            $table->string('code')->primary();
            $table->decimal('discount_percentage', 5, 2);
            $table->decimal('max_discount_amount', 10, 2)->nullable();
            $table->decimal('min_booking_amount', 10, 2)->default(0);
            $table->timestamp('valid_from')->nullable();
            $table->timestamp('valid_until')->nullable();
            $table->integer('usage_limit')->nullable();
            $table->integer('times_used')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamp('created_at')->useCurrent();
        });

        // 9. Banners
        Schema::create('banners', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('title_ar');
            $table->string('title_en')->nullable();
            $table->text('subtitle_ar')->nullable();
            $table->text('subtitle_en')->nullable();
            $table->string('cta_text_ar')->nullable();
            $table->string('cta_text_en')->nullable();
            $table->string('promo_code')->nullable();
            $table->decimal('discount_percentage', 5, 2)->nullable();
            $table->string('image_url');
            $table->string('bg_gradient')->nullable();
            $table->string('target_type')->default('search');
            $table->string('target_value')->nullable();
            $table->integer('position')->default(0);
            $table->boolean('is_active')->default(true);
            $table->integer('clicks_count')->default(0);
            $table->integer('views_count')->default(0);
            $table->timestamp('created_at')->useCurrent();
        });

        // 10. Reviews
        Schema::create('reviews', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('property_id');
            $table->uuid('user_id');
            $table->string('user_name')->nullable();
            $table->string('user_avatar_url')->nullable();
            $table->uuid('booking_id')->nullable();
            $table->decimal('rating', 3, 2);
            $table->text('comment')->nullable();
            $table->text('owner_reply')->nullable();
            $table->timestamp('owner_reply_date')->nullable();
            $table->timestamp('created_at')->useCurrent();
        });

        // 11. Favorites
        Schema::create('favorites', function (Blueprint $table) {
            $table->uuid('user_id');
            $table->uuid('property_id');
            $table->timestamp('created_at')->useCurrent();
            $table->primary(['user_id', 'property_id']);
        });

        // 12. Support Tickets
        Schema::create('support_tickets', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('ticket_number')->unique();
            $table->uuid('user_id');
            $table->string('type')->default('general');
            $table->string('title');
            $table->text('message');
            $table->string('status')->default('open');
            $table->text('admin_response')->nullable();
            $table->timestamps();
        });

        // 13. Notifications
        Schema::create('notifications', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('title');
            $table->text('body');
            $table->string('target_type')->default('all');
            $table->string('target_value')->nullable();
            $table->string('target_user_name')->nullable();
            $table->string('target_route')->default('/notifications');
            $table->string('icon')->default('Bell');
            $table->string('image_url')->nullable();
            $table->integer('recipients_count')->default(0);
            $table->integer('successful_count')->default(0);
            $table->integer('failed_count')->default(0);
            $table->string('status')->default('sent');
            $table->timestamp('created_at')->useCurrent();
        });

        // 14. User Notifications
        Schema::create('user_notifications', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('notification_id')->nullable();
            $table->uuid('user_id');
            $table->string('title');
            $table->text('body');
            $table->string('target_route')->default('/notifications');
            $table->string('icon')->default('Bell');
            $table->string('image_url')->nullable();
            $table->boolean('is_read')->default(false);
            $table->timestamp('created_at')->useCurrent();
        });

        // 15. Personal Access Tokens (Sanctum)
        Schema::create('personal_access_tokens', function (Blueprint $table) {
            $table->id();
            $table->uuidMorphs('tokenable');
            $table->string('name');
            $table->string('token', 64)->unique();
            $table->text('abilities')->nullable();
            $table->timestamp('last_used_at')->nullable();
            $table->timestamp('expires_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('personal_access_tokens');
        Schema::dropIfExists('user_notifications');
        Schema::dropIfExists('notifications');
        Schema::dropIfExists('support_tickets');
        Schema::dropIfExists('favorites');
        Schema::dropIfExists('reviews');
        Schema::dropIfExists('banners');
        Schema::dropIfExists('coupons');
        Schema::dropIfExists('bookings');
        Schema::dropIfExists('rooms');
        Schema::dropIfExists('properties');
        Schema::dropIfExists('amenities');
        Schema::dropIfExists('cities');
        Schema::dropIfExists('categories');
    }
};
