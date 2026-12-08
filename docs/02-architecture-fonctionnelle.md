# Architecture fonctionnelle · Espace web des officines

## 1. Positionnement

```
        App Client (patient)                       Back office RapidPharma
                 │  recherches, réservations,              │ KYC, box, garde,
                 │  messages, dépôts box                   │ organismes, tarifs
                 ▼                                         ▼
   ┌──────────────────────── Base de données commune ────────────────────────┐
   └───────────────┬────────────────────────────────────────┬────────────────┘
                   │                                        │
   ┌───────────────┴──────────────┐  canal temps réel  ┌────┴───────────────────┐
   │ ESPACE WEB OFFICINE (ce repo)│◄──pharmacy.{id}───►│ App mobile Pharmacie   │
   └──────────────────────────────┘   même compte      └────────────────────────┘
```

## 2. Modules

| Module | Droit | Fonctions | Règles |
|---|---|---|---|
| Connexion | — | Téléphone ou e-mail + code | RO-01, RO-02 |
| Inscription | — | 3 étapes, suivi du dossier | RO-10 à RO-12 |
| Tableau de bord | home | KPI du jour, requêtes à traiter, mises de côté en cours (compte à rebours), jauge de la box, retrait rapide | RO-15, RO-45 |
| Requêtes | reply | Liste (À traiter / Répondues / Toutes), détail, réponse ligne par ligne, ignorer | RO-20 à RO-26 |
| Remise d'un code | codes | Code en grand, nouveau code, envoi par notification (recherche client → confirmation → envoi), historique | RO-30 à RO-35 |
| Mises de côté | retrait | Onglets par statut, détail, confirmer, refuser, retrait par code | RO-40 à RO-45 |
| Discussions | chat | Liste, fil, envoi | RO-50 |
| Conseils publiés | art | Liste, création, modification, suppression | RO-51 |
| Activité | activity | Statistiques (réponses, délai, frais reversés), journal de l'équipe web + mobile | RO-04 |
| Box de collecte | box | Statut, jauge, code, QR, photo, description, dépôts, collectes, **Collecter** | RO-60 à RO-64 |
| Équipe | team | Membres, droits, activation, ajout, retrait | RO-70 à RO-73 |
| Profil de l'officine | agr (modif.) | Prises en charge, horaires & services, contacts & carte, calendrier de garde | RO-72, RO-80 à RO-90 |

## 3. Événements temps réel (canal `pharmacy.{id}`)

| Événement | Émis par | Effet web / mobile |
|---|---|---|
| `request.new` | API (recherche patient) | Badge Requêtes +1, son |
| `request.answered` | Web ou mobile | Retrait de la liste « À traiter » sur l'autre appareil |
| `reservation.new` | API (paiement du frais) | Badge Mises de côté +1 |
| `reservation.updated` | Web, mobile, planificateur | Statut et compte à rebours mis à jour |
| `message.new` | Patient | Badge Discussions |
| `box.updated` | Dépôt patient, collecte | Jauge actualisée |
| `pharmacy.updated` | Disponibilité, profil, équipe | Rafraîchissement |

## 4. Traitements automatiques

| Tâche | Fréquence | Effet |
|---|---|---|
| Expiration des requêtes | 1 min | `new/seen` > 30 min → `expired`, série « ignorées » +1 |
| Expiration des mises de côté | 5 min (API) | Délai dépassé → `expired` |

## 5. Intégrations à brancher

| Intégration | Emplacement | État |
|---|---|---|
| SMS / e-mail du code de connexion | `OtpService::send` | Journal en local |
| Notification push du code de recherche | `SearchCodeService::notify` | Journal en local ; deeplink `rapidpharma://recherche/code?c=` |
| Diffusion temps réel | `broadcast(...)` dans les contrôleurs | À activer avec Reverb |
