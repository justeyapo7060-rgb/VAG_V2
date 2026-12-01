# VAG — refonte : modules, parcours, inscriptions, cohortes, versements

## Lancer le projet

```bash
composer install
cp .env.example .env && php artisan key:generate   # si pas déjà fait
php artisan migrate:fresh --seed                   # l'ancienne structure est supprimée (pas de reprise de données)
php artisan test
php artisan serve
```

## Structure

| Table | Rôle |
|---|---|
| `modules` | ex-formations (Cuisine professionnelle, Pâtisserie professionnelle) |
| `parcours` | `id_module`, `intitule`, `duree_mois`, `prix` (FCFA, entier). Saisis à la main depuis la page Module |
| `apprenants` | identité (`nom`, `prenoms`, `telephone`, `email`, `matricule` généré) + 3 fichiers facultatifs (disque privé) |
| `inscriptions` | un apprenant, plusieurs inscriptions dans le temps, **une seule active à la fois**. `montant_total` stocké |
| `inscription_parcours` | une ligne par parcours choisi : `id_cohorte` (nullable), `prix` figé, `date_limite_paiement`, `statut` |
| `cohortes` | `id_parcours`, `slug`, `date_debut`, `date_fin`, `statut` (`en_attente`/`en_cours`/`terminee`/`echec`), `lancee_le`, `terminee_le` |
| `versements` | rattachés à l'inscription : `cycle`, `numero` (1 à 4), `montant`, `solde`, `mode_paiement`… |

## Règles métier

- Cohorte : créée **en attente** avec son parcours et sa période (`date_debut` → `date_fin`), sans minimum d'inscrits ; **14 au maximum**.
  Elle passe **en cours** quand elle compte **6 inscrits en attente non archivés ET que sa date de début est arrivée** (vérifié à chaque
  ajout d'inscription et chaque jour par `php artisan cohortes:actualiser`, planifiée à 00:10). Si sa **date de fin est dépassée sans démarrage** :
  statut `echec`, ses lignes sont libérées. Le bouton « Terminer » ne vaut que pour une cohorte `en_cours`.
  Une inscription peut être retirée d'une cohorte tant qu'elle est en attente ; une cohorte sans inscription peut être supprimée.
  Les inscriptions proposées sont triées par `created_at` croissant. Nom : `parcours-AAAA-MM-JJ` (suffixe `-2`, `-3`… si déjà pris).
- Date limite de paiement d'une ligne = **date de début de la cohorte + `duree_mois` × 30 jours**, fixée à l'affectation en cohorte
  (aucune échéance tant que la ligne n'a pas de cohorte ; effacée si elle est retirée ou si la cohorte passe en échec).
- Redoublement : un parcours déjà suivi ne peut être repris qu'une fois la ligne précédente `completed`.
- Versements : 4 maximum par cycle, le 4e solde le reste. Un versement qui solde l'inscription est marqué `solde` ;
  le versement suivant (après ajout d'un parcours) ouvre un nouveau cycle (numérotation repart à 1).
- Impayés / rappels (règle simple) : en retard si `reste > 0` et date limite la plus proche des lignes non terminées dépassée.
- Fichiers privés : jamais dans `public/` ; servis par la route `apprenant.fichier` via un lien signé et temporaire
  (`Apprenant::urlFichier($champ, $minutes, $telecharger)`). La liste des apprenants affiche la photo et propose le téléchargement de
  l'extrait de naissance et de la carte d'identité (lien signé distinct, en pièce jointe). À renforcer avec le middleware `auth` quand une authentification existera.

## Tableau de bord (page d'accueil `/`)

- **Apprenants** : toutes les fiches, avec « dont X avec une inscription active ».
- **Paiements reçus** : versements *validés* sur une période au choix (du / au, facultatifs ; par défaut depuis le début). Les annulés et refusés
  ne sont jamais comptés (ils sont rappelés en petit). **Restes à payer** : inscriptions non archivées, total dû − versements validés
  (même règle que la page Impayés), avec le montant en retard ; ils ne dépendent pas de la période.
- **Cohortes** en cours et en attente.
- **Un diagramme circulaire par module** (Chart.js par CDN) : parts = parcours, en pourcentages entiers (somme toujours 100 %, méthode du plus fort reste).
  On compte les *choix de parcours* (lignes d'inscription non archivées, parcours terminés inclus) : un apprenant qui prend deux parcours du même module
  compte deux choix. Sous chaque diagramme, un tableau (choix, part, apprenants) sert de légende et d'alternative accessible ; chaque parcours renvoie vers
  la liste des apprenants filtrée (`/apprenants?parcours=…`). Les modules et parcours créés plus tard apparaissent seuls, dans l'ordre de création.
- **Export CSV** (`/tableau-de-bord/export`, mêmes dates) et bouton **Imprimer** (la mise en page masque le menu).
- Logique dans `App\Service\TableauDeBordService`. Pas d'authentification pour l'instant, comme les autres pages.

## Données de développement

`ModuleSeeder` charge la grille des parcours (tarifs lus sur la photo : à vérifier). `ApprenantSeeder` inscrit des apprenants
sans cohorte pour pouvoir créer des cohortes depuis l'interface.
