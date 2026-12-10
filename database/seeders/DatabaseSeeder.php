<?php
namespace Database\Seeders;
use Illuminate\Database\Seeder; use Illuminate\Support\Facades\Hash; use App\Models\Admin; use App\Models\SchoolClass; use App\Models\Subject; use App\Support\School;
class DatabaseSeeder extends Seeder {
 public function run(): void {
  if (!Admin::where('username', 'admin')->exists()) {
   $password = env('ADMIN_BOOTSTRAP_PASSWORD');
   if (!is_string($password) || strlen($password) < 12 || $password === 'password') {
    throw new \RuntimeException('Set a unique ADMIN_BOOTSTRAP_PASSWORD of at least 12 characters in .env before seeding the administrator.');
   }
   Admin::create([
    'name' => 'System Administrator',
    'username' => 'admin',
    'password' => Hash::make($password),
    'must_change_password' => true,
   ]);
  }
  // Standard Nigerian class list, so students can pick their class when registering.
  // Edit or add arms (A, B...) later on the admin Classes page.
  foreach(['Primary 1','Primary 2','Primary 3','Primary 4','Primary 5','Primary 6','JSS 1','JSS 2','JSS 3','SS 1','SS 2','SS 3'] as $name){
   SchoolClass::firstOrCreate(['name'=>$name]);
  }
  // Subjects printed in the school's report card booklet (read from the photo - please check the spelling
  // and add/remove on the Subjects page). Existing subjects are not duplicated.
  foreach(['English Language','Mathematics','Yoruba Language','Marketing','Further Mathematics','Chemistry','Physics','Biology',
           'Agricultural Science','Economics','Basic Technology','Home Economics','Geography','Physical & Health Education',
           'Social Studies','Business Studies','Financial Accounting','Government','CRS/IRS','Civic Education',
           'Literature in English','Cultural & Creative Art','French Language','Food & Nutrition','Computer Studies','Basic Science','Security Education','Commerce'] as $subject){
   Subject::firstOrCreate(['name'=>$subject]);
  }
  // Tick the standard subjects for each class LEVEL (junior / primary), but only for classes that have none yet,
  // so anything the admin already ticked is never changed. (Edit the lists in config/school.php.)
  foreach(SchoolClass::all() as $class){
   if($class->subjects()->count() > 0) continue;
   $names = config('school.levels.'.School::levelKey($class->name).'.default_subjects', []);
   $ids = Subject::whereIn('name',$names)->pluck('id')->all();
   if($ids) $class->subjects()->syncWithoutDetaching($ids);
  }
 }
}
