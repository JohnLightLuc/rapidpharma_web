<?php

namespace App\Api;

use Illuminate\Auth\GenericUser;

/** Membre connecté, tel que l'API le décrit (`GET pharmacy/me`). Les droits viennent de l'API. */
class ApiMember extends GenericUser
{
    /** Le titulaire a tous les droits ; l'API les renvoie déjà tous dans `rights`. */
    public function can(string $right): bool
    {
        return $right === 'titulaire' ? $this->isTitulaire() : in_array($right, $this->attributes['rights'], true);
    }

    /** « Titulaire », sinon l'intitulé de poste (« Préparateur en pharmacie »), sinon « Assistant ». */
    public function roleLabel(): string
    {
        return Ui::role($this->attributes + ['job_title' => null]);
    }

    public function isTitulaire(): bool
    {
        return $this->attributes['role'] === 'titulaire';
    }

    /** Dossier validé : sinon, seul l'écran de suivi de l'inscription est ouvert. */
    public function isValidated(): bool
    {
        return $this->attributes['pharmacy']['status'] === 'active';
    }

    /** Pas de « rester connecté » : l'API limite la durée d'une connexion. */
    public function getRememberToken(): string
    {
        return '';
    }

    public function setRememberToken($value): void {}
}
