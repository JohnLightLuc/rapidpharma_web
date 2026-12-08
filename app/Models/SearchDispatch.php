<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SearchDispatch extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['seen_at' => 'datetime'];
    }

    public function search() { return $this->belongsTo(Search::class); }

    public function pharmacy() { return $this->belongsTo(Pharmacy::class); }

    public function handler() { return $this->belongsTo(PharmacyUser::class, 'handled_by'); }

    /** Minutes restantes pour répondre. */
    public function remaining(): int
    {
        return max(0, config('rapidpharma.response_timeout') - (int) $this->created_at->diffInMinutes(now()));
    }
}
