<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations;

class Article extends Model
{
    protected $table = 'articles';

    protected $guarded = ['id'];

    public function pharmacy(): Relations\BelongsTo { return $this->belongsTo(Pharmacy::class); }
}
