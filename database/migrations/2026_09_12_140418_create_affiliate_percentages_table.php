<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('affiliate_percentages', function (Blueprint $table) {
            $table->id();
            $table->bigInteger('created_by')->nullable(); 
            $table->string('percentage')->nullable(); 
            $table->string('min_price')->nullable();  
            $table->string('max_price')->nullable(); 
            $table->enum("status",["1","0"])->default("1"); 
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('affiliate_percentages');
    }
};
