<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class Score extends Model {
    protected $fillable = ['student_id', 'subject_id', 'term_id', 'ca1', 'ca2', 'ca3', 'exam'];
}
