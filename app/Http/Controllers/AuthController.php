<?php
namespace App\Http\Controllers;
use Illuminate\Http\Request; use Illuminate\Support\Facades\Hash; use App\Models\Admin; use App\Models\Student;
class AuthController extends Controller {
 public function adminLogin(){return view('auth.admin-login');}
 public function adminAuthenticate(Request $r)
 {
  $d = $r->validate(['username' => 'required', 'password' => 'required']);
  $a = Admin::where('username', $d['username'])->first();
  if (!$a || !Hash::check($d['password'], $a->password)) return back()->withErrors(['username' => 'Invalid administrator login.']);
  $r->session()->regenerate();
  session([
   'admin_id' => $a->id,
   'admin_name' => $a->name,
   'admin_password_change_required' => $a->must_change_password || Hash::check('password', $a->password),
  ]);
  return redirect()->route('admin.dashboard');
 }
 public function studentRegisterForm(){abort_unless(config('school.self_registration'),403,'Self-registration is closed. Please ask your class teacher to register you.'); return view('auth.student-register',['classes'=>\App\Models\SchoolClass::all()]);}
 public function studentRegister(Request $r){abort_unless(config('school.self_registration'),403,'Self-registration is closed. Please ask your class teacher to register you.'); $d=$r->validate(['name'=>'required|string|max:100','school_class_id'=>'required|exists:school_classes,id','password'=>'required|min:4|confirmed']); do{$id='EMC'.random_int(10000,99999);}while(Student::where('admission_no',$id)->exists()); Student::create(['name'=>$d['name'],'school_class_id'=>$d['school_class_id'],'admission_no'=>$id,'password'=>Hash::make($d['password'])]); return redirect()->route('student.login')->with('success','Registration successful. Your login ID is '.$id.' - write it down!');}
 public function studentLogin(){return view('auth.student-login');}
 public function studentAuthenticate(Request $r){$d=$r->validate(['admission_no'=>'required','password'=>'required']); $s=Student::where('admission_no',$d['admission_no'])->first(); if(!$s||!Hash::check($d['password'],$s->password)) return back()->withErrors(['admission_no'=>'Invalid student login.']); $r->session()->regenerate(); session(['student_id'=>$s->id,'student_name'=>$s->name]); return redirect()->route('student.dashboard');}
 public function logout(){session()->forget(['admin_id','admin_name','admin_password_change_required']); return redirect()->route('login');}
 public function studentLogout(){session()->forget(['student_id','student_name']); return redirect()->route('student.login');}
}
