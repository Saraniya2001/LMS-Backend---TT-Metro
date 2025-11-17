<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
	public function up(): void
	{
		if (!Schema::hasTable('course_contents')) {
			Schema::create('course_contents', function (Blueprint $table) {
				$table->id();
				$table->unsignedBigInteger('course_id');
				$table->string('title', 255);
				$table->text('description')->nullable();
				$table->enum('type', ['document', 'video', 'link', 'text', 'image'])->default('document');
				$table->string('file_path', 255)->nullable();
				$table->bigInteger('file_size')->nullable();
				$table->string('file_type', 50)->nullable();
				$table->longText('content')->nullable();
				$table->string('url', 500)->nullable();
				$table->integer('order')->default(0);
				$table->boolean('is_published')->default(true);
				$table->timestamp('published_at')->nullable();
				$table->timestamps();

				$table->index('course_id');
				$table->index('type');
				$table->index('order');
				$table->index('is_published');
			});
		}

		if (Schema::hasTable('courses') && Schema::hasTable('course_contents')) {
			$fkExists = DB::table('information_schema.table_constraints')
				->where('constraint_schema', DB::raw('DATABASE()'))
				->where('table_name', 'course_contents')
				->where('constraint_name', 'course_contents_course_id_foreign')
				->where('constraint_type', 'FOREIGN KEY')
				->exists();
			if (!$fkExists) {
				Schema::table('course_contents', function (Blueprint $table) {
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
		Schema::dropIfExists('course_contents');
	}
};


