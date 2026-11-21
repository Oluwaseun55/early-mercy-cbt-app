<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class TheoryQuestion extends Model { protected $fillable=['exam_id','question','mark']; public function exam(){return $this->belongsTo(Exam::class);} }
