<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
	public function up(): void
	{
		Schema::table('users', function (Blueprint $table) {
			if (!Schema::hasColumn('users', 'role_id')) {
				$table->unsignedBigInteger('role_id')->after('id');
			}
			if (!Schema::hasColumn('users', 'status')) {
				$table->enum('status', ['active', 'inactive', 'suspended'])->default('active')->after('password');
			}
		});

		// Create indexes if they do not exist yet
		$roleIdIndexExists = DB::table('information_schema.statistics')
			->where('table_schema', DB::raw('DATABASE()'))
			->where('table_name', 'users')
			->where('index_name', 'users_role_id_index')
			->exists();
		if (!$roleIdIndexExists && Schema::hasColumn('users', 'role_id')) {
			Schema::table('users', function (Blueprint $table) {
				$table->index('role_id');
			});
		}

		$statusIndexExists = DB::table('information_schema.statistics')
			->where('table_schema', DB::raw('DATABASE()'))
			->where('table_name', 'users')
			->where('index_name', 'users_status_index')
			->exists();
		if (!$statusIndexExists && Schema::hasColumn('users', 'status')) {
			Schema::table('users', function (Blueprint $table) {
				$table->index('status');
			});
		}

		$studentId = DB::table('roles')->where('name', 'student')->value('id');
		if ($studentId) {
			DB::table('users')
				->whereNull('role_id')
				->orWhere('role_id', 0)
				->update(['role_id' => $studentId]);
		}

		// Add foreign key if missing
		$fkExists = DB::table('information_schema.table_constraints')
			->where('constraint_schema', DB::raw('DATABASE()'))
			->where('table_name', 'users')
			->where('constraint_name', 'users_role_id_foreign')
			->where('constraint_type', 'FOREIGN KEY')
			->exists();
		if (!$fkExists && Schema::hasColumn('users', 'role_id')) {
			Schema::table('users', function (Blueprint $table) {
				$table->foreign('role_id')
					->references('id')
					->on('roles')
					->restrictOnDelete();
			});
		}
	}

	public function down(): void
	{
		Schema::table('users', function (Blueprint $table) {
			$table->dropForeign(['role_id']);
			$table->dropIndex(['role_id']);
			$table->dropIndex(['status']);
			$table->dropColumn(['role_id', 'status']);
		});
	}
};


