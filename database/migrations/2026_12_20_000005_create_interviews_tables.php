<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('interviews', function (Blueprint $t) {
            $t->id();
            $t->foreignId('company_id')->constrained()->cascadeOnDelete();
            $t->foreignId('application_id')->constrained()->cascadeOnDelete();
            $t->unsignedBigInteger('stage_id')->nullable();
            $t->string('title');
            $t->string('mode')->default('video'); // video | onsite
            $t->string('video_link')->nullable();
            $t->unsignedSmallInteger('duration_minutes')->default(45);
            $t->string('status')->default('proposed'); // proposed | confirmed | cancelled
            $t->timestamp('starts_at')->nullable();
            $t->timestamp('ends_at')->nullable();
            $t->timestamp('confirmed_at')->nullable();
            $t->timestamp('reminder_sent_at')->nullable();
            $t->unsignedBigInteger('created_by')->nullable();
            $t->timestamps();
            $t->index(['company_id', 'status', 'starts_at']);
        });

        Schema::create('interview_participants', function (Blueprint $t) {
            $t->id();
            $t->foreignId('interview_id')->constrained()->cascadeOnDelete();
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->boolean('required')->default(true);
        });

        Schema::create('interview_slots', function (Blueprint $t) {
            $t->id();
            $t->foreignId('interview_id')->constrained()->cascadeOnDelete();
            $t->timestamp('starts_at');
            $t->timestamp('ends_at');
        });

        Schema::create('availabilities', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->unsignedTinyInteger('weekday'); // 1 = lundi ... 7 = dimanche
            $t->time('start_time');
            $t->time('end_time');
        });
    }

    public function down(): void
    {
        foreach (['availabilities', 'interview_slots', 'interview_participants', 'interviews'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
