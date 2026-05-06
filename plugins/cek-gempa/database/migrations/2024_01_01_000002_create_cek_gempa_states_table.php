<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('cek_gempa_states', function (Blueprint $table) {
            $table->id();
            $table->string('device_id', 64)->unique();
            $table->tinyInteger('auto_send')->default(0);
            $table->string('last_signature')->nullable();
            $table->timestamp('last_sent_at')->nullable();
            $table->integer('poll_interval')->default(60);
            $table->timestamps();

            $table->foreign('device_id')
                ->references('device_id')->on('devices')
                ->onDelete('cascade');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cek_gempa_states');
    }
};
