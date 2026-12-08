# Droits de l'équipe

Définis dans `config/rights.php`, appliqués par le middleware `right:{droit}`. Identiques sur le web et le mobile.

| Droit | Écran | Titulaire | Profil type « comptoir » | Profil type « caisse » |
|---|---|---|---|---|
| `home` | Tableau de bord | ✓ | ✓ | ✓ |
| `reply` | Requêtes | ✓ | ✓ | — |
| `codes` | Remise d'un code | ✓ | ✓ | ✓ |
| `retrait` | Mises de côté | ✓ | ✓ | ✓ |
| `chat` | Discussions | ✓ | ✓ | — |
| `art` | Conseils publiés | ✓ | — | — |
| `activity` | Activité | ✓ | — | — |
| `box` | Box de collecte | ✓ | — | ✓ |
| `team` | Équipe | ✓ | — | — |
| `agr` | Profil (modification) | ✓ | — | — |

Le profil est consultable par tous ; seul `agr` permet de le modifier.
