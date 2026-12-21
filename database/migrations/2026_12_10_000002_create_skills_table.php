
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('skills', function (Blueprint $table) {
            $table->id();

            // بيانات المهارة
            $table->string('title');
            $table->text('description')->nullable();
            $table->string('category')->nullable();
            $table->string('level')->nullable();

            // المستخدم صاحب المهارة
            $table->unsignedBigInteger('user_id');

            // بيانات إضافية
            $table->string('image')->nullable();
            $table->boolean('is_active')->default(true);

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('skills');
    }
};
