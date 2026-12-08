# Règles métier · Espace web des officines

Les identifiants `RG-xx` sont communs à toute la solution ; `RO-xx` sont propres aux officines.

## 1. Compte, connexion et synchronisation

| ID | Règle |
|---|---|
| RO-01 | Connexion par **téléphone ou e-mail** puis code à 6 chiffres (valable 10 min, 3 essais, blocage 15 min). Pas de mot de passe. |
| RO-02 | **Les comptes web et mobile d'une même pharmacie sont un seul compte.** Mêmes identifiants, mêmes données, mêmes droits. |
| RO-03 | Toute action faite sur le web est visible immédiatement sur le mobile et inversement (requêtes, réponses, mises de côté, messages, box, équipe, profil, disponibilité). |
| RO-04 | Le journal d'activité indique l'appareil (web ou mobile) de chaque action. |
| RO-05 | Tant que l'inscription n'est pas validée, seul l'écran de suivi est accessible. |

## 2. Inscription

| ID | Règle |
|---|---|
| RO-10 | 3 étapes : 1) officine (nom, agrément, commune, quartier, adresse, téléphone, position), 2) titulaire (nom, n° d'Ordre, téléphone), 3) documents (autorisation, carte de l'Ordre, photo de façade) + acceptation des conditions. |
| RO-11 | Le téléphone du titulaire devient son identifiant de connexion. Le titulaire reçoit tous les droits. |
| RO-12 | Statuts : En vérification → Validée / Complément demandé / Refusée (décision prise dans le back office, RG-21). |

## 3. Disponibilité

| ID | Règle |
|---|---|
| RO-15 | L'interrupteur **Disponible / Indisponible** décide si l'officine reçoit de nouvelles requêtes. Il est partagé web + mobile. |

## 4. Requêtes des patients

| ID | Règle |
|---|---|
| RO-20 | L'officine reçoit les recherches des patients situés dans le rayon choisi (3 km par défaut). |
| RO-21 | Délai de réponse : **30 minutes**. Le temps restant est affiché. Passé ce délai, la requête expire. |
| RO-22 | Réponse **ligne par ligne** : disponible + prix unitaire, ou indisponible avec un équivalent facultatif. Le total patient est calculé automatiquement. |
| RO-23 | Type de réponse déduit : Tout disponible, Partiel, Indisponible. |
| RO-24 | Une requête répondue ne peut plus être modifiée. |
| RO-25 | Une requête ignorée ou expirée compte dans la série « ignorées » ; à **5 d'affilée**, l'officine est signalée pour suspension (RG-31). Une réponse remet la série à 0. |
| RO-26 | Si le patient demande une prise en charge, la requête indique l'organisme et s'il est accepté par l'officine. |

## 5. Codes de recherche

| ID | Règle |
|---|---|
| RO-30 | Un code de 6 caractères (format `K7P 42Q`, sans 0/O ni 1/I) est affiché en grand pour être dicté ou montré au patient. |
| RO-31 | Un code est valable **24 h** et **à usage unique** (RG-41). |
| RO-32 | « Code remis · nouveau code » considère le code affiché comme remis et en génère un nouveau. |
| RO-33 | **Envoi par notification** : 1) saisir le n° de téléphone ou l'ID `RP-xxxxx` du client, 2) vérifier l'identité affichée (prénom, initiale, ID, fin du numéro), 3) envoyer. Le code arrive dans l'application du client ; en touchant la notification, l'écran « Entrez votre code de recherche » s'ouvre avec le code pré-rempli. |
| RO-34 | Un numéro ou ID sans compte RapidPharma renvoie une erreur ; aucun SMS n'est envoyé. |
| RO-35 | Chaque code est historisé avec son canal (comptoir ou notification). |

## 6. Mises de côté

| ID | Règle |
|---|---|
| RO-40 | Le patient paie en ligne un **frais fixe de service de réservation (100 F)**, non remboursable. Ce n'est **pas un acompte** : le total des médicaments est encaissé au comptoir. |
| RO-41 | Répartition du frais : **30 % reversés à l'officine**, 70 % à RapidPharma (RG-52). |
| RO-42 | Statuts : À confirmer → À retirer → Retirée ; ou Expirée / Refusée. |
| RO-43 | L'officine confirme la mise de côté ou la refuse avec un motif. |
| RO-44 | Le patient dispose d'un **délai de retrait** (4 h par défaut) ; un **compte à rebours** est affiché. Passé ce délai, la mise de côté expire. |
| RO-45 | Le retrait se valide par la saisie du **code de retrait** présenté par le patient ; le montant à encaisser est rappelé. |

## 7. Discussions et conseils

| ID | Règle |
|---|---|
| RO-50 | Une discussion relie l'officine à un patient, éventuellement à propos d'une mise de côté. Les messages non lus sont signalés. |
| RO-51 | Les conseils et astuces publiés sont **relus par RapidPharma** avant d'être visibles ; toute modification repasse en relecture (RG-100). |

## 8. Box de collecte

| ID | Règle |
|---|---|
| RO-60 | L'officine consulte **sa** box : statut (Actif / Inactif), niveau de remplissage, code, QR code, photo, description, dépôts et collectes. |
| RO-61 | L'adresse de la box est celle de l'officine (RG-81). |
| RO-62 | Le bouton **Collecter** confirme que la box a été vidée et **actualise le niveau de remplissage à 0 %**. La collecte est historisée. |
| RO-63 | Au-delà de 85 %, la box est signalée « à vider » (RG-85). |
| RO-64 | La création, l'activation et la désactivation d'une box relèvent du back office. |

## 9. Équipe et droits

| ID | Règle |
|---|---|
| RO-70 | Le titulaire a tous les droits ; ils ne sont pas modifiables. |
| RO-71 | Un assistant reçoit une sélection de droits (voir [04-droits-equipe.md](04-droits-equipe.md)). Un écran sans droit apparaît grisé avec un cadenas et n'est pas accessible. |
| RO-72 | Le profil de l'officine est **consultable par tous** ; sa modification exige le droit « Profil & garde ». |
| RO-73 | Un membre peut être désactivé ou retiré ; il perd l'accès web et mobile. |

## 10. Prises en charge (assurances, mutuelles, bons)

| ID | Règle |
|---|---|
| RO-80 | L'officine déclare les organismes qu'elle accepte en choisissant dans le référentiel commun (saisie assistée). |
| RO-81 | Un organisme **absent de la liste** peut être ajouté : il est **enregistré automatiquement dans la base** et rejoint la liste commune (RG-71). |
| RO-82 | La saisie est **forcée en MAJUSCULES**, même si l'utilisateur tape en minuscules (RG-72). |
| RO-83 | Un nom déjà existant (casse ignorée) n'est pas recréé : l'organisme existant est ajouté (RG-73). |
| RO-84 | Un organisme ajouté porte l'étiquette « NOUVEAU » jusqu'à sa validation par RapidPharma. |

## 11. Tour de garde

| ID | Règle |
|---|---|
| RO-90 | Le calendrier de garde est publié par RapidPharma ; l'officine le consulte sans le modifier. |
