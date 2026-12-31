<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        if (!Schema::hasTable('reviews')) {
            Schema::create('reviews', function (Blueprint $table) {
                $table->id();
                $table->string('ticket_code', 32)->nullable()->index();
                $table->string('reviewer_name', 80);
                $table->string('faculty', 100)->nullable();
                $table->unsignedTinyInteger('rating');
                $table->text('comment');
                $table->string('order_summary', 160)->nullable();
                $table->boolean('is_verified')->default(false);
                $table->timestamps();
            });
        }
    }

    public function down()
    {
        Schema::dropIfExists('reviews');
    }
};
