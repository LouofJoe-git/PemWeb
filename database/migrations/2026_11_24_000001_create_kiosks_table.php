<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{

    public function up()
    {
        Schema::create('kiosks', function (Blueprint $table) {
            $table->id();
            $table->string('kiosk_code')->unique();
            $table->string('slug')->index();
            $table->string('name');
            $table->text('location');
            $table->string('distance')->default('0.3 km');
            $table->integer('paper_a4')->default(900);
            $table->integer('paper_f4')->default(450);
            $table->integer('a4_percentage')->default(88);
            $table->integer('f4_percentage')->default(65);
            $table->string('operating_hours')->default('24 Jam');
            $table->string('maps_url')->default('https://maps.google.com/?q=Universitas+Muhammadiyah+Malang');
            $table->boolean('is_online')->default(true);
            $table->boolean('is_default')->default(false);
            $table->timestamps();
        });
    }

    public function down()
    {
        Schema::dropIfExists('kiosks');
    }
};
