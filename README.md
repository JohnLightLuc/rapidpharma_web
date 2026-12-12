# RapidPharma · Espace web des pharmacies

Application web Laravel utilisée au comptoir par les pharmacies partenaires : recevoir et répondre aux requêtes des patients, remettre des codes de recherche, gérer les mises de côté, discuter avec les patients, publier des conseils, suivre la box de collecte, gérer l'équipe et le profil de la pharmacie.

> **Toutes les données viennent de l'API RapidPharma** (`/api/v1/pharmacy`). Cette application n'a pas de base de données : elle garde seulement, dans la session, le jeton du membre connecté. Le compte, les droits et les règles sont ceux de l'application mobile *RapidPharma Pharmacie*.

## Stack

- PHP 8.2+, Laravel 11, Blade + CSS natif (charte RapidPharma, Poppins, Material Symbols Rounded)
- simple-qrcode (QR du code de recherche et de la box)
- Connexion sans mot de passe : téléphone ou e-mail + code à 6 chiffres, vérifiés par l'API

## Installation

```bash
composer install
cp .env.example .env && php artisan key:generate
# API_URL : adresse de l'API, avec /api/v1
php artisan serve --port=8001
```

En local, l'API accepte le code `OTP_TEST_CODE` (123456) si elle le définit. Comptes de démonstration créés par `php artisan db:seed` côté API : titulaire `07 58 17 16 19`, assistant `05 44 12 09 87`.

Sur le serveur, l'adresse de l'espace web doit figurer dans `TRUSTED_PROXIES` de l'API : l'IP du visiteur est transmise dans `X-Forwarded-For`.

## Tests

```bash
vendor/bin/phpunit
```

Les tests simulent l'API (`tests/TestCase.php`) : un appel non prévu fait échouer le test.

## Arborescence

| Dossier | Contenu |
|---|---|
| `app/Api` | Client de l'API, membre connecté, erreurs, compteurs du menu |
| `app/Http/Controllers/Officine` | Un contrôleur par écran |
| `app/Http/Middleware/OfficineRight.php` | Dossier validé et droits d'équipe (l'API les vérifie aussi) |
| `resources/views` | Gabarits Blade |
| `public/assets` | Logo, symbole, CSS, JS |
| `docs/` | Documentation fonctionnelle et charte |

## Temps réel

Les écrans « Requêtes » (à traiter), « Tableau de bord » et la discussion ouverte se rechargent seuls, sauf pendant une saisie. Les compteurs du menu sont relus toutes les 30 secondes.

## Documentation

- [Vue d'ensemble de la solution](docs/00-vue-ensemble.md)
- [Règles métier](docs/01-regles-metier.md)
- [Architecture fonctionnelle](docs/02-architecture-fonctionnelle.md)
- [Architecture de navigation](docs/03-architecture-navigation.md)
- [Droits de l'équipe](docs/04-droits-equipe.md)
- [Charte graphique](docs/05-charte-graphique.md)
- [Modèle de données](docs/06-modele-donnees.md)
- [Maquette interactive](docs/maquette/RapidPharma%20Pharmacie%20Web.html)
