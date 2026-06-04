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
        Schema::create('builder_menus', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('parent_id')->nullable()->constrained('builder_menus')->nullOnDelete();
            $table->string('label');
            $table->string('icon')->nullable();
            $table->unsignedSmallInteger('order')->default(0);
            $table->string('permission')->nullable();
            $table->string('route_name')->nullable();
            $table->boolean('is_builder_generated')->default(false);
            $table->boolean('is_locked')->default(false);
            $table->timestamps();

            $table->index(['parent_id', 'order']);
        });

        Schema::create('builder_resources', function (Blueprint $table): void {
            $table->id();
            $table->string('name')->unique();
            $table->string('display_name');
            $table->string('plural_display_name');
            $table->string('table_name')->unique();
            $table->string('route_prefix')->unique();
            $table->string('icon')->nullable();
            $table->json('options')->nullable();
            $table->foreignId('menu_id')->nullable()->constrained('builder_menus')->nullOnDelete();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('builder_fields', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('resource_id')->constrained('builder_resources')->cascadeOnDelete();
            $table->string('name');
            $table->string('label');
            $table->string('type');
            $table->json('config')->nullable();
            $table->json('validation')->nullable();
            $table->json('flags')->nullable();
            $table->unsignedSmallInteger('order')->default(0);
            $table->timestamps();

            $table->unique(['resource_id', 'name']);
        });

        Schema::create('builder_relations', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('resource_id')->constrained('builder_resources')->cascadeOnDelete();
            $table->string('type');
            $table->foreignId('related_resource_id')->nullable()->constrained('builder_resources')->nullOnDelete();
            $table->string('related_model_class')->nullable();
            $table->string('foreign_key')->nullable();
            $table->string('local_key')->nullable();
            $table->string('display_field')->nullable();
            $table->string('pivot_table')->nullable();
            $table->json('config')->nullable();
            $table->timestamps();
        });

        Schema::create('builder_generated_files', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('resource_id')->nullable()->constrained('builder_resources')->cascadeOnDelete();
            $table->string('path');
            $table->string('checksum_at_generation');
            $table->string('stub_used');
            $table->timestamps();

            $table->unique(['resource_id', 'path']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('builder_generated_files');
        Schema::dropIfExists('builder_relations');
        Schema::dropIfExists('builder_fields');
        Schema::dropIfExists('builder_resources');
        Schema::dropIfExists('builder_menus');
    }
};
