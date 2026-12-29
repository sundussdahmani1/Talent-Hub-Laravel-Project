<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('job_offers', function (Blueprint $t) {
            $t->id();
            $t->foreignId('company_id')->constrained()->cascadeOnDelete();
            $t->foreignId('owner_id')->nullable()->constrained('users')->nullOnDelete();
            $t->string('title');
            $t->string('slug');
            $t->text('description');
            $t->string('location')->nullable();
            $t->boolean('remote')->default(false);
            $t->string('contract_type')->default('CDI');
            $t->unsignedInteger('salary_min')->nullable();
            $t->unsignedInteger('salary_max')->nullable();
            $t->unsignedTinyInteger('min_experience')->nullable();
            $t->json('skills')->nullable();
            $t->json('screening_questions')->nullable();
            $t->string('status')->default('draft'); // draft | pending_approval | published | closed | archived
            $t->timestamp('approval_requested_at')->nullable();
            $t->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $t->date('closes_at')->nullable();
            $t->timestamp('published_at')->nullable();
            $t->unsignedInteger('budget_spent')->default(0);
            $t->timestamps();
            $t->unique(['company_id', 'slug']);
            $t->index(['company_id', 'status']);
        });

        Schema::create('criteria', function (Blueprint $t) {
            $t->id();
            $t->foreignId('job_offer_id')->constrained()->cascadeOnDelete();
            $t->string('label');
            $t->string('kind')->default('weighted'); // knockout | weighted
            $t->string('skill')->nullable();
            $t->unsignedTinyInteger('weight')->default(5);
            $t->timestamps();
        });

        Schema::create('pipeline_stages', function (Blueprint $t) {
            $t->id();
            $t->foreignId('company_id')->constrained()->cascadeOnDelete();
            $t->foreignId('job_offer_id')->nullable()->constrained()->cascadeOnDelete(); // null = modèle de l'entreprise
            $t->string('name');
            $t->string('kind')->default('screen'); // screen | phone | test | interview | offer | hired
            $t->unsignedSmallInteger('position')->default(0);
            $t->unsignedBigInteger('scorecard_id')->nullable();
            $t->unsignedBigInteger('assessment_id')->nullable();
            $t->unsignedBigInteger('auto_template_id')->nullable();
            $t->timestamps();
            $t->index(['company_id', 'job_offer_id', 'position']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pipeline_stages');
        Schema::dropIfExists('criteria');
        Schema::dropIfExists('job_offers');
    }
};
