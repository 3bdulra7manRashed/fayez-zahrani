<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class BookTranslation extends Model
{
    protected $fillable = ['locale', 'language', 'title', 'translator', 'pdf_path'];
}
