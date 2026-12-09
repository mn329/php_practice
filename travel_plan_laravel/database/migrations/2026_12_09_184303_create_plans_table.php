<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * 旅行プラン
     */
    public function up(): void
    {
        Schema::create('plans', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('title', 50);
            $table->string('destination', 30);
            // 行き先の座標（天気・地図・おすすめスポットの基準）
            $table->double('dest_lat')->nullable();
            $table->double('dest_lng')->nullable();
            $table->string('dest_country', 2)->default('');
            $table->date('start_date');
            $table->date('end_date');
            $table->unsignedInteger('budget')->default(0);
            $table->string('memo', 1000)->default('');
            $table->string('cover_image')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('plans');
    }
};
