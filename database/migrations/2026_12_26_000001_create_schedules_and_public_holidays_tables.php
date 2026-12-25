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

            // When it happens. See App\Models\Schedule for which fields each pattern uses.
            $table->string('day_pattern');
            $table->json('days_of_week')->nullable();
            $table->unsignedTinyInteger('week_of_month')->nullable();
            $table->date('date')->nullable()->index();
            $table->string('holiday_slug')->nullable()->index();
            $table->unsignedSmallInteger('year')->nullable();
            $table->boolean('replaces_regular')->default(true);

            $table->string('season')->nullable();
            $table->date('effective_from')->nullable();
            $table->date('effective_until')->nullable();
            $table->timestamps();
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

        Schema::table('schedule_overrides', function (Blueprint $table) {
            // An override now covers either a date range or chosen feasts every year.
            $table->string('name')->nullable()->change();
            $table->date('start_date')->nullable()->change();
            $table->date('end_date')->nullable()->change();
            $table->json('holiday_slugs')->nullable();
            $table->json('days_of_week')->nullable();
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
