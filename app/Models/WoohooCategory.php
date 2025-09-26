<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class WoohooCategory extends Model
{
    use HasFactory;
    protected $table ="woohoo_categories";
    protected $guarded = [];

    // Enable timestamps (default is true, so optional)
    public $timestamps = true;
}
