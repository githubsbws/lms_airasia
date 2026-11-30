<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/** หมวดหมู่หลักสูตร — หมวดภาษาอื่นเก็บ parent_id = cate_id ของหมวดภาษาไทย */
class Category extends Model
{
    protected $table = 'category';
    protected $primaryKey = 'cate_id';
    public $timestamps = false;

    public function scopeActive(Builder $query): void
    {
        $query->where('active', 'y');
    }
}
