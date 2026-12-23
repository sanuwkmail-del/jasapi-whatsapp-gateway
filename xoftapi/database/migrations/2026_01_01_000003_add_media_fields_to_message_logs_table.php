<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('message_logs', function (Blueprint $table) {
            $table->text('media_url')->nullable()->after('message');
            $table->string('media_path')->nullable()->after('media_url');
            $table->string('media_name')->nullable()->after('media_path');
            $table->string('media_mime', 128)->nullable()->after('media_name');
        });
    }

    public function down(): void
    {
        Schema::table('message_logs', function (Blueprint $table) {
            $table->dropColumn(['media_url', 'media_path', 'media_name', 'media_mime']);
        });
    }
};
