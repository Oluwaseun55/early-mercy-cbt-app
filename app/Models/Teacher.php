<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;

class Teacher extends Model
{
    protected $fillable = ['name', 'username', 'password'];
    protected $hidden = ['password'];

    public function assignments() { return $this->hasMany(TeacherSubject::class); }
    public function classesAsClassTeacher() { return $this->hasMany(SchoolClass::class, 'class_teacher_id'); }

    // Every (class, subject) pair this teacher may record marks for
    public function sheets()
    {
        $pairs = collect();
        // 1) subjects assigned directly
        foreach ($this->assignments()->with(['schoolClass', 'subject'])->get() as $a) {
            $pairs->push(['class' => $a->schoolClass, 'subject' => $a->subject]);
        }
        // 2) class teacher: ALL subjects the class offers
        foreach ($this->classesAsClassTeacher()->get() as $c) {
            foreach ($c->subjects as $s) $pairs->push(['class' => $c, 'subject' => $s]);
        }
        return $pairs->unique(fn ($p) => $p['class']->id . '-' . $p['subject']->id)->values();
    }

    // Security check used before showing/saving any mark sheet
    public function canMark(int $classId, int $subjectId): bool
    {
        return $this->sheets()->contains(fn ($p) => $p['class']->id == $classId && $p['subject']->id == $subjectId);
    }

    public function isClassTeacherOf(int $classId): bool
    {
        return $this->classesAsClassTeacher()->where('id', $classId)->exists();
    }
}
