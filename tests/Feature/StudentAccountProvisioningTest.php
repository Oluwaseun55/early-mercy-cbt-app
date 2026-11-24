<?php

namespace Tests\Feature;

use App\Models\SchoolClass;
use App\Models\Student;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class StudentAccountProvisioningTest extends TestCase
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

    public function test_admin_registration_generates_login_credentials(): void
    {
        $class = SchoolClass::create(['name' => 'JSS 1']);
        $temporaryPassword = null;

        $this->withSession(['admin_id' => 1])
            ->post(route('admin.students.store'), [
                'name' => 'Test Student',
                'school_class_id' => $class->id,
            ])
            ->assertRedirect()
            ->assertSessionHas('success', function (string $message) use (&$temporaryPassword): bool {
                if (!preg_match('/Login ID: (EMC\d{5}) Temporary password: ([a-z2-9]{6})/', $message, $matches)) return false;
                $temporaryPassword = $matches[2];
                return true;
            });

        $student = Student::where('name', 'Test Student')->firstOrFail();
        $this->assertMatchesRegularExpression('/^EMC\d{5}$/', $student->admission_no);
        $this->assertTrue(Hash::check($temporaryPassword, $student->password));
    }

    public function test_student_csv_confirmation_extends_the_execution_limit(): void
    {
        $class = SchoolClass::create(['name' => 'JSS 1']);
        $previousLimit = (int) ini_get('max_execution_time');

        try {
            set_time_limit(30);

            $this->withSession([
                'admin_id' => 1,
                'import_students' => [
                    ['name' => 'CSV Student', 'class_id' => $class->id],
                ],
            ])->post(route('admin.import.students.confirm'))
                ->assertRedirect(route('admin.import.slips'))
                ->assertSessionHas('success', '1 students imported.');

            $this->assertSame(300, (int) ini_get('max_execution_time'));
            $this->assertDatabaseHas('students', ['name' => 'CSV Student']);
        } finally {
            set_time_limit($previousLimit);
        }
    }

    public function test_unregistered_students_cannot_self_register_or_log_in(): void
    {
        config(['school.self_registration' => false]);

        $this->get(route('student.register'))->assertForbidden();

        $this->post(route('student.authenticate'), [
            'admission_no' => 'EMC99999',
            'password' => 'unknown-password',
        ])->assertSessionHasErrors('admission_no');
    }

    public function test_admin_students_page_shows_configured_phone_login_qr_target(): void
    {
        config(['school.student_login_url' => 'http://192.168.1.10/student/login']);

        $this->withSession(['admin_id' => 1])
            ->get(route('admin.students'))
            ->assertOk()
            ->assertSee('student-login-qr')
            ->assertSee('http://192.168.1.10/student/login');
    }
}
