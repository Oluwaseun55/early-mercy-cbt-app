<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class Exam extends Model { protected $fillable=['school_class_id','subject_id','title','objective_count','objective_minutes','theory_minutes','objective_total','theory_total','is_published']; protected $casts=['is_published'=>'boolean']; public function schoolClass(){return $this->belongsTo(SchoolClass::class);} public function subject(){return $this->belongsTo(Subject::class);} public function objectiveQuestions(){return $this->hasMany(ObjectiveQuestion::class);} public function theoryQuestions(){return $this->hasMany(TheoryQuestion::class);} public function attempts(){return $this->hasMany(Attempt::class);} }
