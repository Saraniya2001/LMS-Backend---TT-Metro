<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
	public function up(): void
	{
		if (!Schema::hasTable('assignments')) {
			Schema::create('assignments', function (Blueprint $table) {
				$table->id();
				$table->unsignedBigInteger('course_id');
				$table->string('title', 255);
				$table->text('description');
				$table->dateTime('due_date');
				$table->integer('total_points')->default(100);
				$table->boolean('allow_late')->default(false);
				$table->integer('late_penalty')->default(0);
				$table->enum('submission_type', ['file', 'text', 'both'])->default('both');
				$table->integer('max_file_size')->default(10);
				$table->boolean('is_published')->default(true);
				$table->timestamps();

				$table->index('course_id');
				$table->index('due_date');
				$table->index('is_published');
			});
		}

		if (Schema::hasTable('courses') && Schema::hasTable('assignments')) {
			$fkExists = DB::table('information_schema.table_constraints')
				->where('constraint_schema', DB::raw('DATABASE()'))
				->where('table_name', 'assignments')
				->where('constraint_name', 'assignments_course_id_foreign')
				->where('constraint_type', 'FOREIGN KEY')
				->exists();
			if (!$fkExists) {
				Schema::table('assignments', function (Blueprint $table) {
					$table->foreign('course_id')
						->references('id')
						->on('courses')
						->cascadeOnDelete();
				});
			}
		}
	}

	public function down(): void
	{
		Schema::dropIfExists('assignments');
	}
};


