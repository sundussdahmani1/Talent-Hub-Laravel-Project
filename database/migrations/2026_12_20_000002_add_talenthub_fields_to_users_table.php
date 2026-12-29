<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $t) {
            $t->foreignId('company_id')->nullable()->constrained()->nullOnDelete();
            $t->string('role')->default('recruiter'); // service_admin | company_admin | recruiter | manager | agency
            $t->string('locale', 2)->default('fr');
            $t->string('api_token_hash', 64)->nullable()->index();
            $t->timestamp('api_token_expires_at')->nullable();
            $t->text('calendar_ics_url')->nullable();
            $t->string('calendar_token', 40)->nullable()->unique();
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $t) {
            $t->dropConstrainedForeignId('company_id');
            $t->dropColumn(['role', 'locale', 'api_token_hash', 'api_token_expires_at', 'calendar_ics_url', 'calendar_token']);
        });
    }
};
