<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration {
    public function up(): void
    {
        DB::statement('CREATE EXTENSION IF NOT EXISTS vector');

        Schema::create('products', function (Blueprint $table) {
            $table->id();
            $table->bigInteger('prod_id')->nullable();
            $table->integer('date')->nullable();
            $table->string('prod_brand')->nullable();
            $table->string('prod_icon')->nullable();
            $table->text('prod_name')->nullable();
            $table->text('prod_name_long')->nullable();
            $table->string('prod_source')->nullable();
            $table->string('prod_unit_price')->nullable();
            $table->string('prod_units')->nullable();
            $table->integer('source_type')->nullable();
            $table->string('category')->nullable();
            $table->string('subcategory')->nullable();
            $table->text('tags')->nullable();
            $table->vector('embedding', 3072)->nullable();
            $table->timestamps();
        });

        Schema::create('user_interactions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->onDelete('cascade');
            $table->bigInteger('prod_id')->nullable();
            $table->string('interaction_type')->default('click');
            $table->decimal('weight', 8, 2)->default(1.0);
            $table->timestamps();
        });

        Schema::create('pdf_documents', function (Blueprint $table) {
            $table->id();
            $table->string('filename');
            $table->string('file_path')->nullable();
            $table->timestamps();
        });

        Schema::create('pdf_chunks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pdf_document_id')->constrained()->onDelete('cascade');
            $table->text('content');
            $table->vector('embedding', 3072)->nullable();
            $table->timestamps();
        });

        Schema::create('pdf_interactions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->onDelete('cascade');
            $table->foreignId('pdf_document_id')->constrained('pdf_documents')->onDelete('cascade');
            $table->string('interaction_type');
            $table->float('weight')->default(1.0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pdf_interactions');
        Schema::dropIfExists('pdf_chunks');
        Schema::dropIfExists('pdf_documents');
        Schema::dropIfExists('user_interactions');
        Schema::dropIfExists('products');
    }
};
