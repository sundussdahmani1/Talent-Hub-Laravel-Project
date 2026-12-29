<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('scorecards', function (Blueprint $t) {
            $t->id();
            $t->foreignId('company_id')->constrained()->cascadeOnDelete();
            $t->string('name');
            $t->json('criteria'); // [{label, weight}]
            $t->timestamps();
        });

        Schema::create('evaluations', function (Blueprint $t) {
            $t->id();
            $t->foreignId('company_id')->constrained()->cascadeOnDelete();
            $t->foreignId('application_id')->constrained()->cascadeOnDelete();
            $t->unsignedBigInteger('stage_id')->nullable();
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->json('scores');
            $t->decimal('total', 4, 2)->nullable();
            $t->text('comment')->nullable();
            $t->string('recommendation'); // strong_yes | yes | no | strong_no
            $t->timestamp('submitted_at')->nullable();
            $t->timestamps();
            $t->unique(['application_id', 'stage_id', 'user_id']);
        });

        Schema::create('assessments', function (Blueprint $t) {
            $t->id();
            $t->foreignId('company_id')->constrained()->cascadeOnDelete();
            $t->string('title');
            $t->unsignedSmallInteger('duration_minutes')->default(30);
            $t->json('questions'); // [{type: qcm|open|code, text, options[], correct[], points}]
            $t->timestamps();
        });

        Schema::create('assessment_attempts', function (Blueprint $t) {
            $t->id();
            $t->foreignId('application_id')->constrained()->cascadeOnDelete();
            $t->foreignId('assessment_id')->constrained()->cascadeOnDelete();
            $t->timestamp('started_at')->nullable();
            $t->timestamp('submitted_at')->nullable();
            $t->json('answers')->nullable();
            $t->decimal('auto_score', 6, 1)->default(0);
            $t->decimal('manual_score', 6, 1)->nullable();
            $t->decimal('max_score', 6, 1)->default(0);
            $t->timestamps();
        });
    }

    public function down(): void
    {
        foreach (['assessment_attempts', 'assessments', 'evaluations', 'scorecards'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
