<?php

namespace App\Models;

use Illuminate\Foundation\Auth\User as Authenticatable;

/** Membre d'équipe d'une officine. Même compte sur le web et sur l'application mobile. */
class PharmacyUser extends Authenticatable
{
    protected $guarded = ['id'];

    protected $hidden = ['remember_token'];

    protected function casts(): array
    {
        return ['rights' => 'array', 'active' => 'boolean', 'last_login_at' => 'datetime'];
    }

    public function pharmacy() { return $this->belongsTo(Pharmacy::class); }

    public function isTitulaire(): bool
    {
        return $this->role === 'titulaire';
    }

    public function can($right, $arguments = []): bool
    {
        return $this->isTitulaire() || in_array($right, $this->rights ?? [], true);
    }
}
