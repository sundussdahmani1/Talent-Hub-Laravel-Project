<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('companies', function (Blueprint $t) {
            $t->id();
            $t->string('name');
            $t->string('slug')->unique();
            $t->string('type')->default('employer'); // employer | agency
            $t->foreignId('parent_agency_id')->nullable()->constrained('companies')->nullOnDelete();
            $t->string('plan')->default('starter');
            $t->string('status')->default('active');
            $t->string('career_domain')->nullable()->unique();
            $t->string('tagline')->nullable();
            $t->string('theme_color', 7)->default('#B8862B');
            $t->string('timezone')->default('Africa/Casablanca');
            $t->string('default_locale', 2)->default('fr');
            $t->unsignedSmallInteger('retention_months')->default(24);
            $t->string('mail_from')->nullable();
            $t->date('renews_at')->nullable();
            $t->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('companies');
    }
};
