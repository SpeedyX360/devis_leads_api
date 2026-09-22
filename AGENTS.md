# devis_leads_api

API Laravel 13 (PHP 8.4) qui reçoit les leads des sites et les écrit dans
MySQL, pour que la base du CRM reste fermée au réseau.

## Règles

- **Pas de Laravel Boost.** Ne pas l'installer : décision du propriétaire.
- **Lire `docs/` avant de travailler** : `app-spec.md` (le produit),
  `api-contract.md` (le contrat avec les sites), `feature-backlog.md`,
  `integrations.md`, `errors-log.md`. Les tenir à jour. `docs/` n'est pas suivi
  par git, volontairement.
- **Le contrat est partagé avec le site** devisassurancedecennale.fr
  (`src/lib/apiLeads.ts`, `docs/api-leads.md`) : toute modification doit y être
  répercutée.
- **Branches** : `main` reste stable ; on travaille sur `speedy` et on fusionne
  dans `main` une fois les travaux validés.
- **Commits** : le propriétaire en est le seul auteur, sans ligne
  `Co-Authored-By`. Ne commiter que lorsqu'il le demande.
- **Jamais de secret dans le dépôt** : tous les `.env*` sont ignorés, sauf
  `.env.example`.

## Commandes

```sh
php artisan test --compact      # tests (SQLite en mémoire)
vendor/bin/pint --dirty         # style
php artisan site:creer <nom>    # token d'un site, affiché une seule fois
```

Les tests tournent sous SQLite : ce qui dépend du moteur (fuseau horaire,
types) se vérifie aussi sur la vraie base — MariaDB en local, MySQL 8 en
production.
