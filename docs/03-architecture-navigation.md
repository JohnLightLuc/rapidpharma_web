# Architecture de navigation · Espace web des officines

## 1. Arborescence

```
/connexion ──────────────── W01 Connexion (téléphone | e-mail → code)
/inscription/1..3 ───────── W02 Inscription (officine → titulaire → documents)
/inscription/suivi ──────── W03 Suivi de l'inscription

/ ───────────────────────── W10 Tableau de bord
│
├─ COMPTOIR
│  ├─ /requetes ──────────── W20 Requêtes (À traiter | Répondues | Toutes)
│  │   └─ /requetes/{id} ──── Détail → Envoyer la réponse | Ignorer
│  ├─ /codes ─────────────── W30 Remise d'un code
│  │                           ├─ Code remis · nouveau code
│  │                           └─ Notification : Rechercher client → Envoyer le code
│  └─ /mises-de-cote ─────── W40 Mises de côté (À confirmer | À retirer | Retirées | Expirées)
│      ├─ /mises-de-cote/{id}  Détail → Mis de côté | Refuser
│      └─ (retrait)            Saisie du code de retrait
│
├─ PATIENTS
│  ├─ /discussions ───────── W50 Discussions (liste + fil)
│  └─ /conseils ──────────── W60 Conseils publiés → Nouveau | Modifier | Supprimer
│
└─ OFFICINE
   ├─ /activite ──────────── W70 Activité (7 j | 30 j | 3 mois)
   ├─ /box ───────────────── W75 Box de collecte → Collecter | Imprimer l'étiquette
   ├─ /equipe ────────────── W80 Équipe → Droits | Ajouter | Retirer
   └─ /profil ────────────── W90 Profil (Prises en charge | Horaires & services
                                         | Contacts & carte | Calendrier de garde)
```

## 2. Structure d'écran

```
┌──────────┬──────────────────────────────────────────────────────────────┐
│ Officine │ [☰] Titre    ⟳ Synchronisé mobile   [● Disponible]   [⎋]   │
│ ──────── ├──────────────────────────────────────────────────────────────┤
│ Menu     │  Confirmation / erreur                                       │
│ (badges, │  Contenu                                                     │
│  cadenas)│                                                              │
│ Profil   │                                                              │
└──────────┴──────────────────────────────────────────────────────────────┘
```

- ☰ masque le menu : seules les icônes restent (état mémorisé). Sur petit écran, le menu s'ouvre en tiroir.
- Badges : nouvelles requêtes, mises de côté à confirmer.
- Écran sans droit : grisé + cadenas, accès refusé.

## 3. Parcours clés

### P1 · Première connexion d'une nouvelle officine
Connexion › « Inscrire mon officine » → étape 1 → étape 2 → étape 3 → Suivi (En vérification) → SMS de validation → Connexion → Tableau de bord.

### P2 · Remettre un code au comptoir
Remise d'un code → dicter le code affiché → « Code remis · nouveau code ».

### P3 · Envoyer un code par notification
Remise d'un code → saisir le téléphone ou l'ID `RP-xxxxx` → Rechercher → vérifier le client → Envoyer le code → confirmation + ligne « Notification » dans l'historique.
Côté patient : notification affichant le code → écran « Entrez votre code de recherche » pré-rempli.

### P4 · Répondre à une requête
Badge Requêtes → requête (temps restant) → pour chaque produit : disponible + prix, ou indisponible + équivalent → total vérifié → Envoyer la réponse.

### P5 · Traiter une mise de côté
Badge Mises de côté → À confirmer → détail (produits, montant au comptoir, frais payé, compte à rebours) → « Produits mis de côté » → onglet À retirer.
Au comptoir : Tableau de bord › Retrait rapide → code du patient → Valider le retrait → montant à encaisser.

### P6 · Vider la box
Tableau de bord › jauge ≥ 85 % → Box de collecte → vider physiquement → Collecter → confirmer → jauge 0 %.

### P7 · Ajouter une assurance absente
Profil › Prises en charge → taper le nom (passe en majuscules) → aucune suggestion → choisir le type → Ajouter → étiquette « NOUVEAU », organisme disponible pour toutes les officines et patients.

### P8 · Donner un accès à un assistant
Équipe › Ajouter un membre → nom, téléphone, droits → Ajouter → l'assistant se connecte avec son numéro sur le web ou le mobile.
