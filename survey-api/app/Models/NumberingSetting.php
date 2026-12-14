<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class NumberingSetting extends Model { protected $fillable = ['type', 'components', 'codes', 'formats', 'separator', 'sequence_length']; protected $casts = ['components' => 'array', 'codes' => 'array', 'formats' => 'array', 'sequence_length' => 'integer']; }
