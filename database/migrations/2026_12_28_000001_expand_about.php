<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('site_settings', function (Blueprint $table) {
            $table->string('about_title')->nullable();
            $table->json('about_format')->nullable();
            $table->json('about_gallery')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('site_settings', fn (Blueprint $table) =>
            $table->dropColumn(['about_title', 'about_format', 'about_gallery']));
    }
};
