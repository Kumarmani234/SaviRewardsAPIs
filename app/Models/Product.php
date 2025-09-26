<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Product extends Model
{
    use HasFactory;
    // Allow mass assignment
    protected $guarded = [];

    // Enable timestamps (default is true, so optional)
    public $timestamps = true;
}
