<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('candidates', function (Blueprint $t) {
            $t->id();
            $t->foreignId('company_id')->constrained()->cascadeOnDelete();
            $t->string('name');
            $t->string('email')->nullable();
            $t->string('phone')->nullable();
            $t->string('phone_norm', 12)->nullable();
            $t->string('city')->nullable();
            $t->decimal('years_experience', 4, 1)->nullable();
            $t->unsignedInteger('expected_salary')->nullable();
            $t->json('skills')->nullable();
            $t->json('languages')->nullable();
            $t->text('education')->nullable();
            $t->string('cv_path')->nullable();
            $t->string('cv_ext', 8)->nullable();
            $t->longText('cv_text')->nullable();
            $t->string('cv_status')->default('none'); // none | parsed | failed | manual
            $t->string('fingerprint', 40)->nullable();
            $t->json('tags')->nullable();
            $t->date('available_from')->nullable();
            $t->timestamp('consent_at')->nullable();
            $t->string('consent_purpose')->nullable();
            $t->date('retention_until')->nullable();
            $t->timestamp('anonymized_at')->nullable();
            $t->unsignedBigInteger('merged_into_id')->nullable();
            $t->unsignedBigInteger('possible_duplicate_of')->nullable();
            $t->string('equity_group')->nullable(); // déclaratif, facultatif, jamais utilisé dans le score
            $t->timestamps();
            $t->index(['company_id', 'email']);
            $t->index(['company_id', 'phone_norm']);
            $t->index(['company_id', 'fingerprint']);
            $t->index('retention_until');
        });

        Schema::create('applications', function (Blueprint $t) {
            $t->id();
            $t->foreignId('company_id')->constrained()->cascadeOnDelete();
            $t->foreignId('job_offer_id')->constrained()->cascadeOnDelete();
            $t->foreignId('candidate_id')->constrained()->cascadeOnDelete();
            $t->unsignedBigInteger('stage_id')->nullable();
            $t->string('source')->default('site_carriere');
            $t->string('tracking_token', 64)->unique();
            $t->string('status')->default('active'); // active | rejected | hired | withdrawn | duplicate
            $t->string('rejection_reason')->nullable();
            $t->text('rejection_note')->nullable();
            $t->boolean('knockout_flagged')->default(false);
            $t->text('cover_letter')->nullable();
            $t->json('answers')->nullable();
            $t->decimal('score', 5, 1)->nullable();
            $t->smallInteger('score_adjust')->default(0);
            $t->string('score_adjust_reason')->nullable();
            $t->timestamp('applied_at')->nullable();
            $t->timestamp('stage_entered_at')->nullable();
            $t->timestamp('hired_at')->nullable();
            $t->timestamp('closed_at')->nullable();
            $t->text('offer_letter')->nullable();
            $t->timestamp('offer_sent_at')->nullable();
            $t->timestamp('offer_signed_at')->nullable();
            $t->string('offer_signature_name')->nullable();
            $t->timestamps();
            $t->index(['company_id', 'job_offer_id', 'status']);
            $t->index(['company_id', 'candidate_id']);
        });

        Schema::create('application_transitions', function (Blueprint $t) {
            $t->id();
            $t->foreignId('application_id')->constrained()->cascadeOnDelete();
            $t->unsignedBigInteger('from_stage_id')->nullable();
            $t->unsignedBigInteger('to_stage_id')->nullable();
            $t->unsignedBigInteger('user_id')->nullable();
            $t->string('action')->default('move'); // apply | move | reject | hire | withdraw
            $t->string('note')->nullable();
            $t->unsignedBigInteger('seconds_in_previous')->nullable();
            $t->timestamp('created_at')->nullable();
        });

        Schema::create('match_scores', function (Blueprint $t) {
            $t->id();
            $t->foreignId('application_id')->constrained()->cascadeOnDelete();
            $t->decimal('total', 5, 1);
            $t->json('breakdown');
            $t->json('knockout_flags')->nullable();
            $t->string('model_version');
            $t->timestamp('computed_at');
        });

        Schema::create('merge_logs', function (Blueprint $t) {
            $t->id();
            $t->foreignId('company_id')->constrained()->cascadeOnDelete();
            $t->unsignedBigInteger('kept_id');
            $t->unsignedBigInteger('merged_id');
            $t->json('moved_application_ids');
            $t->json('snapshot');
            $t->unsignedBigInteger('user_id')->nullable();
            $t->timestamp('undone_at')->nullable();
            $t->timestamps();
        });

        Schema::create('candidate_shares', function (Blueprint $t) {
            $t->id();
            $t->foreignId('company_id')->constrained()->cascadeOnDelete(); // cabinet émetteur
            $t->foreignId('candidate_id')->constrained()->cascadeOnDelete();
            $t->unsignedBigInteger('to_company_id');
            $t->string('token', 64)->unique();
            $t->unsignedBigInteger('requested_by')->nullable();
            $t->timestamp('consented_at')->nullable();
            $t->timestamp('declined_at')->nullable();
            $t->timestamps();
        });
    }

    public function down(): void
    {
        foreach (['candidate_shares', 'merge_logs', 'match_scores', 'application_transitions', 'applications', 'candidates'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
