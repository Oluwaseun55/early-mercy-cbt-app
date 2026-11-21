<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        // Teachers (own login, separate from admin and students)
        Schema::create('teachers', function (Blueprint $t) {
            $t->id(); $t->string('name'); $t->string('username')->unique(); $t->string('password'); $t->timestamps();
        });

        // A class can have ONE class teacher (who may record marks for every subject of that class)
        Schema::table('school_classes', function (Blueprint $t) {
            $t->foreignId('class_teacher_id')->nullable()->constrained('teachers')->nullOnDelete();
        });

        // Which subjects each class offers (these become the rows of its report cards)
        Schema::create('class_subjects', function (Blueprint $t) {
            $t->id();
            $t->foreignId('school_class_id')->constrained('school_classes')->cascadeOnDelete();
            $t->foreignId('subject_id')->constrained('subjects')->cascadeOnDelete();
            $t->unique(['school_class_id', 'subject_id']);
        });

        // Which teacher records marks for which subject in which class
        Schema::create('teacher_subjects', function (Blueprint $t) {
            $t->id();
            $t->foreignId('teacher_id')->constrained('teachers')->cascadeOnDelete();
            $t->foreignId('school_class_id')->constrained('school_classes')->cascadeOnDelete();
            $t->foreignId('subject_id')->constrained('subjects')->cascadeOnDelete();
            $t->unique(['teacher_id', 'school_class_id', 'subject_id']);
        });

        // Academic terms. Only one is "current"; a locked term cannot be edited by teachers.
        Schema::create('terms', function (Blueprint $t) {
            $t->id(); $t->string('session'); $t->string('name');
            $t->boolean('is_current')->default(false); $t->boolean('is_locked')->default(false);
            $t->unsignedSmallInteger('days_opened')->nullable();   // times school opened this term (for attendance)
            $t->date('next_term_begins')->nullable(); $t->date('next_term_ends')->nullable();
            $t->timestamps();
        });

        // Per student, per term: attendance and comments (everything except the subject marks)
        Schema::create('term_remarks', function (Blueprint $t) {
            $t->id();
            $t->foreignId('student_id')->constrained()->cascadeOnDelete();
            $t->foreignId('term_id')->constrained()->cascadeOnDelete();
            $t->unsignedSmallInteger('days_present')->nullable();
            $t->text('class_teacher_comment')->nullable();
            $t->text('head_comment')->nullable();
            $t->string('promotion')->nullable();               // e.g. Promoted / Advised to repeat
            $t->json('ratings')->nullable();                   // {trait_key: 1-5}
            $t->decimal('outstanding_fees', 10, 2)->nullable();
            $t->timestamps();
            $t->unique(['student_id', 'term_id']);
        });

        // School bills: amount of each fee item for a class in a term
        Schema::create('class_fees', function (Blueprint $t) {
            $t->id();
            $t->foreignId('school_class_id')->constrained('school_classes')->cascadeOnDelete();
            $t->foreignId('term_id')->constrained('terms')->cascadeOnDelete();
            $t->string('item');
            $t->decimal('amount', 10, 2);
            $t->unique(['school_class_id', 'term_id', 'item']);
        });

        // The marks themselves. NULL = not entered yet (different from 0!)
        Schema::create('scores', function (Blueprint $t) {
            $t->id();
            $t->foreignId('student_id')->constrained()->cascadeOnDelete();
            $t->foreignId('subject_id')->constrained()->cascadeOnDelete();
            $t->foreignId('term_id')->constrained()->cascadeOnDelete();
            $t->decimal('ca1', 5, 2)->nullable(); $t->decimal('ca2', 5, 2)->nullable(); $t->decimal('ca3', 5, 2)->nullable(); $t->decimal('exam', 5, 2)->nullable();
            $t->timestamps();
            $t->unique(['student_id', 'subject_id', 'term_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('scores'); Schema::dropIfExists('class_fees'); Schema::dropIfExists('term_remarks'); Schema::dropIfExists('terms'); Schema::dropIfExists('teacher_subjects');
        Schema::dropIfExists('class_subjects');
        Schema::table('school_classes', function (Blueprint $t) { $t->dropConstrainedForeignId('class_teacher_id'); });
        Schema::dropIfExists('teachers');
    }
};
