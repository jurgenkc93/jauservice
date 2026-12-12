<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class BusinessProject extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['content'=>'array', 'client_id'=>'integer'];
    }
}
