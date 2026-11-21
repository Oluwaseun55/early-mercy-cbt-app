<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class Term extends Model {
    protected $fillable = ['session', 'name', 'is_current', 'is_locked', 'days_opened', 'next_term_begins', 'next_term_ends'];
    protected $casts = ['is_current' => 'boolean', 'is_locked' => 'boolean', 'next_term_begins' => 'date', 'next_term_ends' => 'date'];
    public function label() { return $this->name . ' ' . $this->session; }
}
