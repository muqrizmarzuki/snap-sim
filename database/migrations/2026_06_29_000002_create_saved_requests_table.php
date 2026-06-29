<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('saved_requests', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('url');
            $table->json('body')->nullable();
            $table->enum('signature_type', ['asymmetric', 'symmetric'])->default('symmetric');
            $table->text('access_token')->nullable();
            $table->foreignId('merchant_profile_id')->nullable()->constrained('merchant_profiles')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('saved_requests');
    }
};
