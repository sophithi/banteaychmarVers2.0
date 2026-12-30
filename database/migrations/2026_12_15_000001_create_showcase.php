<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', fn (Blueprint $t) => $t->boolean('is_admin')->default(false));

        Schema::create('categories', function (Blueprint $t) {
            $t->id();
            $t->string('name');
            $t->string('slug', 160)->unique();
            $t->unsignedInteger('sort_order')->default(0);
            $t->timestamps();
        });
        Schema::create('products', function (Blueprint $t) {
            $t->id();
            $t->foreignId('category_id')->constrained()->restrictOnDelete();
            $t->string('name');
            $t->string('slug', 160)->unique();
            foreach (['summary', 'description', 'usage_notes', 'storage', 'ingredients', 'allergens'] as $field) {
                $t->text($field)->nullable();
            }
            $t->enum('status', ['draft', 'published', 'archived'])->default('draft');
            $t->boolean('featured')->default(false);
            $t->unsignedInteger('sort_order')->default(0);
            $t->index(['status', 'featured', 'sort_order']);
            $t->timestamps();
        });
        Schema::create('product_images', function (Blueprint $t) {
            $t->id();
            $t->foreignId('product_id')->constrained()->cascadeOnDelete();
            $t->string('path');
            $t->string('alt')->nullable();
            $t->unsignedInteger('sort_order')->default(0);
            $t->timestamps();
        });
        Schema::create('product_packagings', function (Blueprint $t) {
            $t->id();
            $t->foreignId('product_id')->constrained()->cascadeOnDelete();
            $t->string('label');
            $t->decimal('amount', 12, 3)->nullable();
            $t->string('unit', 30)->nullable();
            $t->unsignedInteger('units_per_case')->nullable();
            $t->unsignedInteger('sort_order')->default(0);
            $t->timestamps();
        });
        foreach (['production_steps', 'certificates', 'faqs'] as $table) {
            Schema::create($table, function (Blueprint $t) use ($table) {
                $t->id();
                if ($table === 'faqs') {
                    $t->string('question');
                    $t->text('answer');
                    $t->string('page')->nullable();
                } else {
                    $t->string('title');
                    $t->string('path')->nullable();
                    if ($table === 'certificates') {
                        $t->string('issuer')->nullable();
                        $t->date('issued')->nullable();
                        $t->date('expires')->nullable();
                    } else {
                        $t->text('description')->nullable();
                    }
                }
                $t->boolean('visible')->default(false);
                $t->unsignedInteger('sort_order')->default(0);
                $t->timestamps();
            });
        }
        Schema::create('site_settings', function (Blueprint $t) {
            $t->id();
            $t->string('brand')->default('សិប្បកម្មបន្ទាយឆ្មា');
            foreach (['logo', 'phone', 'telegram', 'hours', 'video', 'video_url', 'about_photo'] as $field) {
                $t->string($field)->nullable();
            }
            foreach (['address', 'map_url', 'about', 'wholesale'] as $field) {
                $t->text($field)->nullable();
            }
            $t->timestamps();
        });
    }

    public function down(): void
    {
        foreach (['site_settings', 'faqs', 'certificates', 'production_steps', 'product_packagings', 'product_images', 'products', 'categories'] as $table) {
            Schema::dropIfExists($table);
        }
        Schema::table('users', fn (Blueprint $t) => $t->dropColumn('is_admin'));
    }
};
