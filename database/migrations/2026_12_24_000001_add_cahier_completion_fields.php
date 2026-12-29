<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('companies', function (Blueprint $t) {
            $t->string('approval_mode')->default('optional'); // optional | required | budget
            $t->string('logo_path')->nullable();
            $t->string('career_locales')->nullable();          // ex. "fr,en" ; vide = toutes
            $t->string('job_board_webhook_url')->nullable();
            $t->string('mail_dkim_selector')->nullable();
        });

        Schema::table('job_offers', function (Blueprint $t) {
            $t->timestamp('budget_approved_at')->nullable();
            $t->unsignedBigInteger('budget_approved_by')->nullable();
        });

        Schema::table('pipeline_stages', function (Blueprint $t) {
            $t->unsignedTinyInteger('auto_advance_score')->nullable();
        });

        Schema::table('applications', function (Blueprint $t) {
            $t->timestamp('first_response_at')->nullable();
            $t->unsignedBigInteger('referrer_id')->nullable();
            $t->string('decision')->nullable();               // offer | reject
            $t->unsignedBigInteger('decision_by')->nullable();
            $t->timestamp('decision_at')->nullable();
            $t->text('decision_note')->nullable();
        });

        Schema::table('messages', function (Blueprint $t) {
            $t->unsignedBigInteger('candidate_id')->nullable()->index();
        });

        Schema::table('interviews', function (Blueprint $t) {
            $t->timestamp('conflict_detected_at')->nullable();
            $t->string('conflict_note')->nullable();
        });

        Schema::table('users', function (Blueprint $t) {
            $t->text('caldav_url')->nullable();
            $t->string('caldav_username')->nullable();
            $t->text('caldav_password')->nullable();
        });

        Schema::table('skills', function (Blueprint $t) {
            $t->unsignedBigInteger('company_id')->nullable()->index();
        });

        Schema::create('search_documents', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('company_id')->index();
            $t->unsignedBigInteger('candidate_id')->unique();
            $t->longText('content');
            $t->timestamp('updated_at')->nullable();
            if (in_array(Schema::getConnection()->getDriverName(), ['mysql', 'mariadb', 'pgsql'], true)) {
                $t->fullText('content');
            }
        });

        Schema::create('talent_lists', function (Blueprint $t) {
            $t->id();
            $t->foreignId('company_id')->constrained()->cascadeOnDelete();
            $t->string('name');
            $t->timestamp('last_nurtured_at')->nullable();
            $t->timestamps();
        });

        Schema::create('candidate_talent_list', function (Blueprint $t) {
            $t->id();
            $t->foreignId('talent_list_id')->constrained()->cascadeOnDelete();
            $t->foreignId('candidate_id')->constrained()->cascadeOnDelete();
            $t->unique(['talent_list_id', 'candidate_id']);
        });

        Schema::create('invoices', function (Blueprint $t) {
            $t->id();
            $t->foreignId('company_id')->constrained()->cascadeOnDelete();
            $t->string('number')->unique();
            $t->string('plan');
            $t->date('period_start');
            $t->date('period_end');
            $t->unsignedInteger('amount');
            $t->string('currency', 3)->default('MAD');
            $t->string('status')->default('due'); // due | paid | void
            $t->timestamp('issued_at');
            $t->timestamp('paid_at')->nullable();
            $t->timestamps();
        });

        Schema::create('api_refresh_tokens', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->string('token_hash', 64)->unique();
            $t->timestamp('expires_at');
            $t->timestamp('revoked_at')->nullable();
            $t->timestamp('created_at')->nullable();
        });
    }

    public function down(): void
    {
        foreach (['api_refresh_tokens', 'invoices', 'candidate_talent_list', 'talent_lists', 'search_documents'] as $table) {
            Schema::dropIfExists($table);
        }
        Schema::table('skills', fn (Blueprint $t) => $t->dropColumn('company_id'));
        Schema::table('users', fn (Blueprint $t) => $t->dropColumn(['caldav_url', 'caldav_username', 'caldav_password']));
        Schema::table('interviews', fn (Blueprint $t) => $t->dropColumn(['conflict_detected_at', 'conflict_note']));
        Schema::table('messages', fn (Blueprint $t) => $t->dropColumn('candidate_id'));
        Schema::table('applications', fn (Blueprint $t) => $t->dropColumn(['first_response_at', 'referrer_id', 'decision', 'decision_by', 'decision_at', 'decision_note']));
        Schema::table('pipeline_stages', fn (Blueprint $t) => $t->dropColumn('auto_advance_score'));
        Schema::table('job_offers', fn (Blueprint $t) => $t->dropColumn(['budget_approved_at', 'budget_approved_by']));
        Schema::table('companies', fn (Blueprint $t) => $t->dropColumn(['approval_mode', 'logo_path', 'career_locales', 'job_board_webhook_url', 'mail_dkim_selector']));
    }
};
