<?php

namespace App\Models;
use Illuminate\Database\Eloquent\Model;

class Garbage extends Model
{

    protected $fillable = [
        'table', 'table_id', 'building_id', 'local_index', 'data', 'created_at', 'updated_at'
    ];

    public $casts = [
        'data' => 'array',
    ];
}
