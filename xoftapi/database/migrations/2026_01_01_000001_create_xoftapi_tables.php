<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('instances', function (Blueprint $table) {
            $table->id();
            $table->string('instance_code', 20)->unique();
            $table->string('name');
            $table->string('api_token', 64)->unique();
            $table->string('status', 32)->default('notAuthorized');
            $table->string('phone_number', 32)->nullable();
            $table->string('webhook_url')->nullable();
            $table->unsignedInteger('daily_limit')->default(200);
            $table->timestamps();
        });

        Schema::create('message_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('instance_id')->constrained('instances')->cascadeOnDelete();
            $table->string('recipient_phone', 64);
            $table->text('message');
            $table->string('status', 24)->default('queued'); // queued | sent | failed
            $table->string('external_message_id', 128)->nullable();
            $table->timestamp('scheduled_at')->nullable();
            $table->timestamp('sent_at')->nullable();
            $table->text('error_message')->nullable();
            $table->timestamps();

            $table->index(['instance_id', 'created_at']);
        });

        Schema::create('incoming_messages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('instance_id')->constrained('instances')->cascadeOnDelete();
            $table->string('sender_jid', 128);
            $table->string('sender_name')->nullable();
            $table->text('body');
            $table->string('external_message_id', 128)->nullable();
            $table->timestamp('received_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('incoming_messages');
        Schema::dropIfExists('message_logs');
        Schema::dropIfExists('instances');
    }
};
