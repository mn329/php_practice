<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * 日程（スケジュール）
     */
    public function up(): void
    {
        Schema::create('items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('plan_id')->constrained()->cascadeOnDelete();
            $table->unsignedSmallInteger('day');          // 何日目か
            $table->string('time', 5)->default('');      // 「09:30」。未定なら空
            $table->string('place', 50);
            $table->string('memo', 200)->default('');
            $table->unsignedInteger('cost')->default(0);
            $table->unsignedInteger('sort_order')->default(0); // その日の中での順番
            $table->double('lat')->nullable();
            $table->double('lng')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('items');
    }
};
