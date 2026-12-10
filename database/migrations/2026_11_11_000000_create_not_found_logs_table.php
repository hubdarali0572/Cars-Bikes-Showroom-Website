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
        Schema::create('not_found_logs', function (Blueprint $table) {
            $table->id();
            // Which logged-in user hit the missing page.
            // Nullable because guests (not logged in) also get 404s.
            // nullOnDelete: if the user is deleted, the log stays and user_id becomes NULL.
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            // The full URL that was requested but not found (e.g. /old-page?id=5).
            // Main field for finding broken links. `text` is used because URLs can be very long.

            $table->text('requested_url');
            // HTTP method of the request: GET, POST, PUT, DELETE, etc.
            // Helps tell a normal page visit (GET) from a bad form or API call (POST).
            $table->string('request_method', 10);
            // Visitor's IP address. 45 characters is enough for both IPv4 and IPv6.
            // Nullable because it may be unavailable. Useful for spotting bots and scanners.

            $table->string('ip_address', 45)->nullable();
            // Browser/device information (e.g. Chrome on Windows, Googlebot).
            // Helps tell real users from search engines and bots.

            $table->text('user_agent')->nullable();
            // The page the visitor came from (the page with the broken link).
            // Nullable because direct visits and typed URLs have no referrer.

            $table->text('referrer_url')->nullable();
            // HTTP status code of the response. Default 404.
            // Kept so the same table can log other errors later (410, 403, etc.).
            $table->unsignedSmallInteger('status_code')->default(404);
            // When the 404 happened. Only created_at is used (no updated_at),
            // because a log row is written once and never changed.
            $table->timestamp('created_at')->nullable();
            // Index on date: fast filtering by date range and cleaning up old logs
            $table->index('created_at');
            // Index on IP: fast search for all requests from one IP (spam/bot detection).
            $table->index('ip_address');
            // Index on status code: fast filtering when you log more than one error type.
            $table->index('status_code');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('not_found_logs');
    }
};
