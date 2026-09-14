<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pilot_event_feeds', function (Blueprint $table) {
            $table->id();
            $table->foreignId('space_id')->unique()->constrained()->cascadeOnDelete();
            $table->unsignedInteger('calendar_id')->default(0);
            $table->json('calendars')->nullable();
            $table->timestamp('last_synced_at')->nullable();
            $table->unsignedInteger('last_sync_count')->default(0);
            $table->timestamps();
        });

        Schema::create('pilot_events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('space_id')->constrained()->cascadeOnDelete();
            $table->unsignedBigInteger('windfall_id')->nullable();
            $table->string('title');
            $table->text('description')->nullable();
            $table->string('location')->nullable();
            $table->string('city')->nullable();
            $table->dateTime('starts_at')->index();
            $table->dateTime('ends_at')->nullable();
            $table->boolean('all_day')->default(false);
            $table->string('category')->default('General');
            $table->json('calendars')->nullable();
            $table->text('image_url')->nullable();
            $table->text('website_url')->nullable();
            $table->string('status')->default('published');
            $table->boolean('featured')->default(false);
            $table->boolean('locally_edited')->default(false);
            $table->json('source_payload')->nullable();
            $table->timestamps();
            $table->unique(['space_id', 'windfall_id']);
            $table->index(['space_id', 'status', 'starts_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pilot_events');
        Schema::dropIfExists('pilot_event_feeds');
    }
};
