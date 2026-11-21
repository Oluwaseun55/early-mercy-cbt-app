<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class ClassFee extends Model {
    public $timestamps = false;
    protected $fillable = ['school_class_id', 'term_id', 'item', 'amount'];
}
