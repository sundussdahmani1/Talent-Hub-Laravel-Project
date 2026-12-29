<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('message_templates', function (Blueprint $t) {
            $t->id();
            $t->foreignId('company_id')->constrained()->cascadeOnDelete();
            $t->string('name');
            $t->string('kind')->default('custom'); // custom | rejection | invite | test | interview | offer | offer_letter | reminder
            $t->string('subject');
            $t->text('body');
            $t->timestamps();
        });

        Schema::create('messages', function (Blueprint $t) {
            $t->id();
            $t->foreignId('company_id')->constrained()->cascadeOnDelete();
            $t->foreignId('application_id')->nullable()->constrained()->cascadeOnDelete();
            $t->unsignedBigInteger('user_id')->nullable();
            $t->string('direction')->default('out');
            $t->string('channel')->default('email');
            $t->string('to_email');
            $t->string('subject');
            $t->text('body');
            $t->string('status')->default('queued'); // queued | sent | failed
            $t->string('error')->nullable();
            $t->timestamp('sent_at')->nullable();
            $t->timestamps();
        });

        Schema::create('audit_logs', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('company_id')->nullable()->index();
            $t->unsignedBigInteger('user_id')->nullable();
            $t->string('action');
            $t->string('resource_type')->nullable();
            $t->unsignedBigInteger('resource_id')->nullable();
            $t->json('meta')->nullable();
            $t->string('ip', 45)->nullable();
            $t->timestamp('created_at')->nullable();
        });

        Schema::create('notes', function (Blueprint $t) {
            $t->id();
            $t->foreignId('company_id')->constrained()->cascadeOnDelete();
            $t->foreignId('application_id')->constrained()->cascadeOnDelete();
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->text('body');
            $t->json('mentions')->nullable();
            $t->string('attachment_path')->nullable();
            $t->string('attachment_name')->nullable();
            $t->timestamps();
        });

        Schema::create('skills', function (Blueprint $t) {
            $t->id();
            $t->string('name')->unique();
            $t->json('synonyms')->nullable();
            $t->string('category')->nullable();
        });
    }

    public function down(): void
    {
        foreach (['skills', 'notes', 'audit_logs', 'messages', 'message_templates'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
