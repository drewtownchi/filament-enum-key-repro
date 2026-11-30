<?php

namespace App\Models;

use App\Enums\CategoryId;
use Illuminate\Database\Eloquent\Model;

class Category extends Model
{
    public $incrementing = false;

    public $timestamps = false;

    protected $guarded = [];

    /**
     * The primary key is cast to a backed enum. This is what triggers the bug.
     */
    protected function casts(): array
    {
        return [
            'id' => CategoryId::class,
        ];
    }
}
