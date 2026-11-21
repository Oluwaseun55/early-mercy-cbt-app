<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class Student extends Model { protected $fillable=['school_class_id','admission_no','name','password']; protected $hidden=['password']; public function schoolClass(){return $this->belongsTo(SchoolClass::class);} public function attempts(){return $this->hasMany(Attempt::class);}
    // Unique login ID like EMC48213
    public static function newLoginId(): string { do { $id = 'EMC' . random_int(10000, 99999); } while (static::where('admission_no', $id)->exists()); return $id; }
    // 6 characters without look-alikes (no 0/O, 1/l/I) so children can type it easily
    public static function newPassword(): string { $a = 'abcdefghjkmnpqrstuvwxyz23456789'; $p = ''; for ($i = 0; $i < 6; $i++) $p .= $a[random_int(0, strlen($a) - 1)]; return $p; }
}
