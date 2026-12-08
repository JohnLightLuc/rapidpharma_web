<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PharmacyActivity extends Model
{
    protected $table = 'pharmacy_activity';
    public $timestamps = false;
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['created_at' => 'datetime'];
    }

    public function user() { return $this->belongsTo(PharmacyUser::class, 'pharmacy_user_id'); }
}
