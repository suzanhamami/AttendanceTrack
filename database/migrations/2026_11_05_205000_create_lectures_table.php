
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('lectures', function (Blueprint $table) {
            $table->id();

            $table->string('title', 200);
            $table->date('lecture_date');
            $table->time('lecture_time');
            $table->unsignedInteger('duration');

            $table->foreignId('section_id')
                ->constrained('sections', 'section_id')
                ->restrictOnDelete();

            $table->foreignId('course_id')
                ->constrained('courses', 'course_id')
                ->restrictOnDelete();

            $table->foreignId('instructor_id')
                ->constrained('users', 'user_id')
                ->restrictOnDelete();

            $table->timestamps();

            $table->index('lecture_date');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('lectures');
    }
};
