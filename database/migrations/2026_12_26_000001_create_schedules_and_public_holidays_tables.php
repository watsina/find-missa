<?php

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('schedules', function (Blueprint $table) {
            $table->id();
            $table->foreignId('team_id')->index()->constrained()->cascadeOnDelete();
            $table->foreignId('church_id')->index()->constrained()->cascadeOnDelete();

            $table->string('type');
            $table->string('activity_type_description');
            $table->time('start_time');
            $table->time('end_time')->nullable();
            $table->string('language')->nullable();
            $table->text('note')->nullable();

            // When it happens. See App\Models\Schedule.
            $table->string('day_pattern');
            $table->json('days_of_week')->nullable();
            $table->unsignedTinyInteger('week_of_month')->nullable();
            $table->string('season')->nullable();
            $table->date('effective_from')->nullable();
            $table->date('effective_until')->nullable();
            $table->timestamps();
        });

        // Holidays and other days without the usual times. See App\Models\SpecialDay.
        Schema::create('special_days', function (Blueprint $table) {
            $table->id();
            $table->foreignId('team_id')->index()->constrained()->cascadeOnDelete();
            $table->string('scope_type');
            $table->unsignedBigInteger('scope_id');
            $table->string('activity_type')->nullable();

            $table->string('kind');
            $table->json('holiday_slugs')->nullable();
            $table->json('periods')->nullable();
            $table->json('days_of_week')->nullable();

            $table->boolean('replaces_usual')->default(false);
            $table->json('cancelled_times')->nullable();
            $table->json('moved_times')->nullable();
            $table->json('added_times')->nullable();

            $table->text('reason')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->index(['scope_type', 'scope_id']);
        });

        Schema::create('public_holidays', function (Blueprint $table) {
            $table->id();
            $table->foreignId('team_id')->constrained()->cascadeOnDelete();
            $table->date('date');
            $table->string('name');
            $table->string('source_uid')->nullable()->comment('Its ID in the calendar feed, or empty when added by hand');
            $table->boolean('is_tentative')->default(false);
            $table->boolean('is_cancelled')->default(false);
            $table->string('cancellation_reason')->nullable();
            $table->timestamps();

            $table->index(['team_id', 'date']);
        });

        Schema::table('holidays', function (Blueprint $table) {
            // A country can have its own version of a shared holiday, with the same slug.
            $table->dropUnique(['slug']);
            $table->unique(['team_id', 'slug']);
            $table->boolean('is_observed')->default(true);
            $table->boolean('closes_adoration_chapels')->default(false);
        });
    }
};
