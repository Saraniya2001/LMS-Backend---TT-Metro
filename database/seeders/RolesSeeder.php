<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class RolesSeeder extends Seeder
{
	public function run(): void
	{
		$now = now();

		$roles = [
			[
				'name' => 'admin',
				'display_name' => 'Administrator',
				'description' => null,
				'permissions' => json_encode(['all']),
				'created_at' => $now,
				'updated_at' => $now,
			],
			[
				'name' => 'instructor',
				'display_name' => 'Instructor',
				'description' => null,
				'permissions' => json_encode(['manage_courses', 'grade_assignments', 'view_students']),
				'created_at' => $now,
				'updated_at' => $now,
			],
			[
				'name' => 'student',
				'display_name' => 'Student',
				'description' => null,
				'permissions' => json_encode(['enroll_courses', 'submit_assignments', 'view_grades']),
				'created_at' => $now,
				'updated_at' => $now,
			],
		];

		foreach ($roles as $role) {
			DB::table('roles')->updateOrInsert(
				['name' => $role['name']],
				$role
			);
		}
	}
}


