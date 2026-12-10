<?php

namespace Tests\Feature;

use App\Models\SchoolClass;
use App\Models\Student;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class StudentPasswordChangeTest extends TestCase
{
    private Student $student;

    protected function setUp(): void
    {
        parent::setUp();

        config(['database.default' => 'sqlite']);
        config(['database.connections.sqlite.database' => ':memory:']);
        DB::purge('sqlite');
        DB::setDefaultConnection('sqlite');
        $this->artisan('migrate:fresh', ['--database' => 'sqlite']);

        $class = SchoolClass::create(['name' => 'JSS 1']);
        $this->student = Student::create([
            'school_class_id' => $class->id,
            'admission_no' => 'EMC12345',
            'name' => 'Test Student',
            'password' => Hash::make('old-password'),
        ]);
    }

    public function test_student_can_change_password_with_their_current_password(): void
    {
        $this->withSession(['student_id' => $this->student->id])
            ->post(route('student.password'), [
                'current_password' => 'old-password',
                'password' => 'new-password',
                'password_confirmation' => 'new-password',
            ])
            ->assertRedirect()
            ->assertSessionHas('success', 'Password changed.');

        $this->assertTrue(Hash::check('new-password', $this->student->fresh()->password));
    }

    public function test_student_cannot_change_password_with_an_incorrect_current_password(): void
    {
        $this->withSession(['student_id' => $this->student->id])
            ->post(route('student.password'), [
                'current_password' => 'wrong-password',
                'password' => 'new-password',
                'password_confirmation' => 'new-password',
            ])
            ->assertSessionHasErrors('current_password');

        $this->assertTrue(Hash::check('old-password', $this->student->fresh()->password));
    }

    public function test_student_cannot_change_password_with_mismatched_confirmation(): void
    {
        $this->withSession(['student_id' => $this->student->id])
            ->post(route('student.password'), [
                'current_password' => 'old-password',
                'password' => 'new-password',
                'password_confirmation' => 'different-password',
            ])
            ->assertSessionHasErrors('password');

        $this->assertTrue(Hash::check('old-password', $this->student->fresh()->password));
    }

    public function test_password_change_requires_a_student_session(): void
    {
        $this->post(route('student.password'), [
            'current_password' => 'old-password',
            'password' => 'new-password',
            'password_confirmation' => 'new-password',
        ])->assertRedirect(route('student.login'));

        $this->assertTrue(Hash::check('old-password', $this->student->fresh()->password));
    }

    public function test_student_dashboard_has_password_controls_and_shared_back_navigation(): void
    {
        $this->withSession(['student_id' => $this->student->id])
            ->get(route('student.dashboard'))
            ->assertOk()
            ->assertSee('/student/password', false)
            ->assertSee('app-back-button')
            ->assertSee('Show password', false);
    }
}
