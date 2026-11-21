<?php

namespace Tests\Feature;

use App\Models\{Admin, Student, Teacher};
use Illuminate\Support\Facades\{DB, Hash};
use Tests\TestCase;

class AdminSecurityTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config(['database.default' => 'sqlite']);
        config(['database.connections.sqlite.database' => ':memory:']);
        DB::purge('sqlite');
        DB::setDefaultConnection('sqlite');
        $this->artisan('migrate:fresh', ['--database' => 'sqlite']);
    }

    public function test_legacy_default_admin_password_requires_a_change_before_admin_pages_open(): void
    {
        Admin::create([
            'name' => 'System Administrator',
            'username' => 'admin',
            'password' => Hash::make('password'),
        ]);

        $this->post(route('admin.authenticate'), ['username' => 'admin', 'password' => 'password'])
            ->assertRedirect(route('admin.dashboard'));

        $this->get(route('admin.dashboard'))
            ->assertRedirect(route('admin.password.edit'));

        $this->get(route('admin.password.edit'))->assertOk();

        $this->put(route('admin.password.update'), [
            'current_password' => 'password',
            'password' => 'Example-Strong-Pass-2026!',
            'password_confirmation' => 'Example-Strong-Pass-2026!',
        ])->assertRedirect(route('admin.dashboard'));

        $this->assertDatabaseHas('admins', ['id' => 1, 'must_change_password' => false]);
        $this->get(route('admin.dashboard'))->assertOk();
    }

    public function test_student_and_teacher_password_resets_are_not_shared_defaults(): void
    {
        $classId = \App\Models\SchoolClass::create(['name' => 'JSS 1'])->id;
        $student = Student::create([
            'school_class_id' => $classId,
            'admission_no' => 'EMC00001',
            'name' => 'Test Student',
            'password' => Hash::make('old-password'),
        ]);
        $teacher = Teacher::create([
            'name' => 'Test Teacher',
            'username' => 'test-teacher',
            'password' => Hash::make('old-password'),
        ]);

        $this->withSession(['admin_id' => 1])
            ->post(route('admin.students.reset', $student))
            ->assertSessionHas('success', fn (string $message) => str_contains($message, 'Temporary password for Test Student:'));
        $this->assertFalse(Hash::check('password', $student->fresh()->password));

        $this->post(route('admin.teachers.reset', $teacher))
            ->assertSessionHas('success', fn (string $message) => str_contains($message, 'Temporary password for Test Teacher:'));
        $this->assertFalse(Hash::check('password', $teacher->fresh()->password));
    }
}
