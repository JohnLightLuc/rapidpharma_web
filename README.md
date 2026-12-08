# RapidPharma · Espace web des officines

Application web Laravel utilisée au comptoir par les pharmacies partenaires : recevoir et répondre aux requêtes des patients, remettre des codes de recherche, gérer les mises de côté, discuter avec les patients, publier des conseils, suivre la box de collecte, gérer l'équipe et le profil de l'officine.

> **Compte unique web + mobile.** Un membre d'équipe se connecte avec le même numéro sur ce site et sur l'application mobile *RapidPharma Pharmacie*. Les deux partagent la même base, les mêmes droits et reçoivent les mêmes événements en temps réel (canal `pharmacy.{id}`).

## Stack

- PHP 8.2+, Laravel 11, MySQL 8 (base commune RapidPharma)
- Blade + CSS natif (charte RapidPharma, Poppins, Material Symbols Rounded)
- Laravel Reverb (temps réel), simple-qrcode (QR de la box)
- Connexion sans mot de passe : téléphone ou e-mail + code à 6 chiffres

## Installation

```bash
composer install
cp .env.example .env && php artisan key:generate
# DB_* : même base que le back office et l'API
php artisan migrate --seed
php artisan storage:link
php artisan reverb:start &   # temps réel
php artisan schedule:work &  # expiration des requêtes
php artisan serve --port=8001
```

Compte de démonstration : titulaire `07 58 17 16 19` (Pharmacie Les Flamboyants). En local, le code de connexion est écrit dans `storage/logs/laravel.log`.

## Arborescence

| Dossier | Contenu |
|---|---|
| `app/Http/Controllers/Officine` | Un contrôleur par écran |
| `app/Http/Middleware/OfficineRight.php` | Contrôle des droits d'équipe |
| `app/Services` | Codes de recherche, OTP, journal d'activité, référentiel des organismes |
| `app/Models` | Modèles partagés avec le back office + modèles officine |
| `database/migrations` | Schéma commun (0001-0008) + tables officine (0009) |
| `resources/views` | Gabarits Blade |
| `public/assets` | Logo, symbole, CSS, JS |
| `docs/` | Documentation fonctionnelle et charte |

## Documentation

- [Vue d'ensemble de la solution](docs/00-vue-ensemble.md)
- [Règles métier](docs/01-regles-metier.md)
- [Architecture fonctionnelle](docs/02-architecture-fonctionnelle.md)
- [Architecture de navigation](docs/03-architecture-navigation.md)
- [Droits de l'équipe](docs/04-droits-equipe.md)
- [Charte graphique](docs/05-charte-graphique.md)
- [Modèle de données](docs/06-modele-donnees.md)
- [Maquette interactive](docs/maquette/RapidPharma%20Pharmacie%20Web.html)
