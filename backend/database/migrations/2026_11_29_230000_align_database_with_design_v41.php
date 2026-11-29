<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $this->checkLegacyData();
        $this->alignUsers();

        if (! Schema::hasTable('genres')) {
            Schema::create('genres', function (Blueprint $table) {
                $table->increments('id');
                $table->string('name', 20);
                $table->unsignedInteger('display_order');
            });
        }

        if (! Schema::hasTable('restaurants')) {
            Schema::create('restaurants', function (Blueprint $table) {
                $table->increments('id');
                $table->string('name', 150);
                $table->string('address', 255);
                $table->string('closed_days', 100)->nullable();
                $table->unsignedInteger('price_min')->nullable();
                $table->unsignedInteger('price_max')->nullable();
                $table->boolean('is_healthy_lunch_eligible')->default(false);
                $table->unsignedInteger('created_by');
                $table->dateTime('created_at');
                $table->dateTime('updated_at');
                $table->dateTime('deleted_at')->nullable();
                for ($i = 1; $i <= 5; $i++) {
                    $table->unsignedInteger("genre_id_{$i}")->nullable($i !== 1);
                    $table->foreign("genre_id_{$i}")->references('id')->on('genres');
                }
                $table->string('store_image', 500)->nullable();
                for ($i = 1; $i <= 5; $i++) {
                    $table->string("food_image_{$i}", 500)->nullable();
                }
                $table->foreign('created_by')->references('id')->on('users');
                // phone_number is added by the following migration, 2026_11_29_230440.
            });
        }

        $imageColumns = ['store_image', 'food_image_1', 'food_image_2', 'food_image_3', 'food_image_4', 'food_image_5'];
        foreach (Schema::getForeignKeys('restaurants') as $foreign) {
            if (array_intersect($foreign['columns'], $imageColumns)) {
                Schema::table('restaurants', fn (Blueprint $table) => $table->dropForeign($foreign['name']));
            }
        }
        Schema::table('restaurants', function (Blueprint $table) use ($imageColumns) {
            $table->unsignedInteger('genre_id_1')->nullable(false)->change();
            $table->boolean('is_healthy_lunch_eligible')->default(false)->change();
            foreach ($imageColumns as $column) {
                $table->string($column, 500)->nullable()->change();
            }
        });
        // Legacy image rows are checked before any DDL. Only an empty table is removed.
        Schema::dropIfExists('restaurant_images');

        if (! Schema::hasTable('reviews')) {
            Schema::create('reviews', function (Blueprint $table) {
                $table->increments('id');
                $table->unsignedInteger('restaurant_id');
                $table->unsignedInteger('user_id');
                $table->unsignedInteger('rating');
                $table->string('comment', 500)->nullable();
                $table->dateTime('created_at');
                $table->dateTime('updated_at');
                $table->dateTime('deleted_at')->nullable();
                $table->foreign('restaurant_id')->references('id')->on('restaurants');
                $table->foreign('user_id')->references('id')->on('users');
            });
        } else {
            Schema::table('reviews', fn (Blueprint $table) => $table->unsignedInteger('rating')->change());
        }

        if (! Schema::hasTable('favorites')) {
            Schema::create('favorites', function (Blueprint $table) {
                $table->unsignedInteger('user_id');
                $table->unsignedInteger('restaurant_id');
                $table->dateTime('created_at');
                $table->primary(['user_id', 'restaurant_id']);
                $table->foreign('user_id')->references('id')->on('users');
                $table->foreign('restaurant_id')->references('id')->on('restaurants');
            });
        }

        if (! Schema::hasTable('receipts')) {
            Schema::create('receipts', function (Blueprint $table) {
                $table->increments('id');
                $table->unsignedInteger('user_id');
                $table->unsignedInteger('restaurant_id');
                $table->unsignedInteger('amount');
                $table->date('receipt_date');
                $table->string('image_key', 500);
                $table->string('rejection_comment', 500)->nullable();
                $table->string('status', 20)->default('pending');
                $table->dateTime('submitted_at');
                $table->unsignedInteger('reviewed_by')->nullable();
                $table->dateTime('reviewed_at')->nullable();
                $table->foreign('user_id')->references('id')->on('users');
                $table->foreign('restaurant_id')->references('id')->on('restaurants');
                $table->foreign('reviewed_by')->references('id')->on('users');
            });
        } else {
            if (Schema::hasColumn('receipts', 'image_path')) {
                Schema::table('receipts', fn (Blueprint $table) => $table->renameColumn('image_path', 'image_key'));
            }
            if (! Schema::hasColumn('receipts', 'rejection_comment')) {
                Schema::table('receipts', fn (Blueprint $table) => $table->string('rejection_comment', 500)->nullable());
            }
        }

        if (! Schema::hasTable('daily_recommendations')) {
            Schema::create('daily_recommendations', function (Blueprint $table) {
                $table->increments('id');
                $table->unsignedInteger('user_id');
                $table->unsignedInteger('restaurant_id');
                $table->date('recommendation_date');
                $table->unsignedTinyInteger('display_order');
                $table->dateTime('created_at');
                $table->foreign('user_id')->references('id')->on('users');
                $table->foreign('restaurant_id')->references('id')->on('restaurants');
                $table->unique(['user_id', 'recommendation_date', 'display_order'], 'daily_rec_user_date_order_unique');
                $table->unique(['user_id', 'recommendation_date', 'restaurant_id'], 'daily_rec_user_date_restaurant_unique');
            });
        }

        if (Schema::hasTable('password_reset_tokens') && ! Schema::hasColumn('password_reset_tokens', 'email')) {
            Schema::drop('password_reset_tokens');
        }
        if (! Schema::hasTable('password_reset_tokens')) {
            Schema::create('password_reset_tokens', function (Blueprint $table) {
                $table->string('email', 255)->primary();
                $table->string('token', 255);
                $table->timestamp('created_at')->nullable();
            });
        }
    }

    private function checkLegacyData(): void
    {
        if (! Schema::hasColumn('users', 'employee_id') && DB::table('users')->exists()) {
            throw new RuntimeException('Assign employee IDs to existing users before applying v4.1. No schema changes were made.');
        }
        if (Schema::hasTable('restaurants') && DB::table('restaurants')->whereNull('genre_id_1')->exists()) {
            throw new RuntimeException('Set genre_id_1 on every restaurant before applying v4.1. No schema changes were made.');
        }
        if (Schema::hasTable('restaurant_images') && DB::table('restaurant_images')->exists()) {
            throw new RuntimeException('Convert legacy restaurant image IDs to paths before applying v4.1. No schema changes were made.');
        }
        if (Schema::hasTable('password_reset_tokens') && ! Schema::hasColumn('password_reset_tokens', 'email')
            && DB::table('password_reset_tokens')->exists()) {
            throw new RuntimeException('The legacy password reset table contains tokens. Archive them before applying v4.1. No schema changes were made.');
        }
    }

    private function alignUsers(): void
    {
        if (Schema::hasColumn('users', 'password_hash')) {
            Schema::table('users', fn (Blueprint $table) => $table->renameColumn('password_hash', 'password'));
        }
        if (Schema::hasColumn('users', 'name')) {
            Schema::table('users', fn (Blueprint $table) => $table->renameColumn('name', 'full_name'));
        }

        $columns = Schema::getColumnListing('users');
        $usesBigId = Schema::getColumnType('users', 'id') === 'bigint';
        Schema::table('users', function (Blueprint $table) use ($columns, $usesBigId) {
            if ($usesBigId) {
                $table->unsignedInteger('id', true)->change();
            }
            $table->string('full_name', 100)->change();
            $table->string('email', 254)->change();
            $table->string('password', 255)->change();
            $table->dateTime('created_at')->nullable(false)->change();
            $table->dateTime('updated_at')->nullable(false)->change();
            if (! in_array('employee_id', $columns, true)) {
                $table->string('employee_id', 30)->unique();
            }
            if (! in_array('username', $columns, true)) {
                $table->string('username', 50)->nullable();
            }
            if (! in_array('full_name_kana', $columns, true)) {
                $table->string('full_name_kana', 100)->nullable();
            }
            if (! in_array('phone_number', $columns, true)) {
                $table->string('phone_number', 20)->nullable();
            }
            if (! in_array('failed_login_attempts', $columns, true)) {
                $table->unsignedInteger('failed_login_attempts')->default(0);
            }
            if (! in_array('role', $columns, true)) {
                $table->string('role', 20)->default('employee');
            }
            if (! in_array('is_initial_setup_completed', $columns, true)) {
                $table->boolean('is_initial_setup_completed')->default(false);
            }
            if (! in_array('deleted_at', $columns, true)) {
                $table->dateTime('deleted_at')->nullable();
            }
            foreach (['email_verified_at', 'remember_token'] as $column) {
                if (in_array($column, $columns, true)) {
                    $table->dropColumn($column);
                }
            }
        });
    }

    public function down(): void
    {
        // The legacy image/token schemas differ from a new Laravel installation.
        // Reconstructing either automatically could discard data added after upgrade.
        throw new RuntimeException('Restore the pre-v4.1 SQL backup to undo this migration. Automatic rollback is disabled.');
    }
};
