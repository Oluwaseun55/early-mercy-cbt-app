<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class TermRemark extends Model {
    protected $fillable = ['student_id', 'term_id', 'days_present', 'class_teacher_comment', 'head_comment', 'promotion', 'ratings', 'outstanding_fees'];
    protected $casts = ['ratings' => 'array'];
}
