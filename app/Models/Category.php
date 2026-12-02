<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Category extends Model
{
    protected $fillable = ['nombre'];

    public function artworks()
    {
        return $this->hasMany(Artwork::class);
    }
}