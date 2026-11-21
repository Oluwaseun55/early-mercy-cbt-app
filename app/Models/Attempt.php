<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class Attempt extends Model { protected $fillable=['exam_id','student_id','objective_question_ids','objective_answers','option_orders','objective_score','theory_score','objective_started_at','objective_ends_at','theory_started_at','theory_ends_at','status']; protected $casts=['objective_question_ids'=>'array','objective_answers'=>'array','option_orders'=>'array','objective_started_at'=>'datetime','objective_ends_at'=>'datetime','theory_started_at'=>'datetime','theory_ends_at'=>'datetime']; public function exam(){return $this->belongsTo(Exam::class);} public function student(){return $this->belongsTo(Student::class);} }
