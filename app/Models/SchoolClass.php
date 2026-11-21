<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class SchoolClass extends Model {
    protected $fillable = ['name', 'arm', 'class_teacher_id'];
    public function students() { return $this->hasMany(Student::class, 'school_class_id'); }
    public function classTeacher() { return $this->belongsTo(Teacher::class, 'class_teacher_id'); }
    // Subjects this class offers (rows of the report card)
    public function subjects() { return $this->belongsToMany(Subject::class, 'class_subjects', 'school_class_id', 'subject_id'); }
    public function label() { return trim($this->name . ' ' . $this->arm); }
}
