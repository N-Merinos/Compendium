# Compendium, le savoir partagé

Application web pour **archiver des notes avec leur source** (page web ou ouvrage papier), les **retrouver grâce à des tags personnels** et les **partager dans des groupes privés** avec des rôles (Lecteur, Membre, Propriétaire).

Projet réalisé dans le cadre du titre professionnel DWWM (démonstration, données fictives).

## Fonctionnalités

- Inscription, connexion (JWT), préférences (signature par défaut, mode daltonien), suppression de compte
- Notes avec une ou plusieurs sources : page web (URL) ou ouvrage (titre, auteur, année, éditeur, passage)
- Tags personnels (les autres membres ne les voient jamais) et recherche
- Groupes privés : rôles, partage de notes, exclusion motivée avec preuves
- Journal d'activité stocké dans MongoDB
- Signature anonyme qui ne révèle jamais l'auteur

## Pile technique

| Couche | Technologie |
|---|---|
| API REST | Symfony 7.4, PHP 8.3, Doctrine, LexikJWT, NelmioCors |
| Interface | Angular 22 (composants autonomes, signaux) |
| Base relationnelle | MySQL 8.4 |
| Journal d'activité | MongoDB 7 |
| Environnement | Docker Compose |
| Tests | PHPUnit (55 tests unitaires) + scripts PowerShell de scénario |

## Prérequis

- Docker et Docker Compose
- Git
- PowerShell (uniquement pour les scripts de test et les données de démonstration)

## Installation (depuis un clone neuf)

```
git clone https://github.com/N-Merinos/Compendium.git
cd Compendium
```

1. **Configuration** : copier le modèle puis choisir les mots de passe dans `.env`.
   ```
   cp .env.example .env
   ```
2. **Démarrer les services** (la première fois, l'installation des dépendances Angular prend quelques minutes) :
   ```
   docker compose up -d --build
   ```
3. **Installer les dépendances PHP** :
   ```
   docker compose exec api composer install
   ```
4. **Générer les clés des jetons JWT** (une seule fois) :
   ```
   docker compose exec api php bin/console lexik:jwt:generate-keypair
   ```
5. **Créer les tables** :
   ```
   docker compose exec api php bin/console doctrine:migrations:migrate --no-interaction
   ```
6. **Ouvrir l'application** : http://localhost:4200 (l'API répond sur http://localhost:8000/api).

MongoDB n'a pas de schéma à créer : la collection du journal est créée à la première écriture.

## Données de démonstration

```
powershell -ExecutionPolicy Bypass -File scripts\donnees-demo.ps1
```

Crée le compte `demo@exemple.fr` (mot de passe `MotDePasse-2026`, local uniquement) avec des notes, des tags et des sources.

## Tests

Tests unitaires (DTO, entités, présentateur, voters de sécurité) :
```
docker compose exec api vendor/bin/phpunit --testdox
```

Scénarios de bout en bout contre l'API lancée (dossier `scripts/`) :

| Script | Vérifie |
|---|---|
| `test-notes.ps1` | création, modification, recherche des notes |
| `test-sources.ps1` | sources web et ouvrages, erreurs de validation |
| `test-groupes.ps1` | groupes, rôles, partage |
| `test-exclusion.ps1` | exclusion motivée et preuves |
| `test-journal.ps1` | écritures dans le journal MongoDB |
| `test-compte.ps1` | préférences et suppression de compte |
| `test-journal-suppression.ps1` | effacement du journal à la suppression d'un compte |

Lancement : `powershell -ExecutionPolicy Bypass -File scripts\<nom>.ps1`

## Vérifier les bases

```
docker compose exec db mysql -u compendium -p compendium
docker compose exec mongo sh -c 'mongosh compendium -u $MONGO_INITDB_ROOT_USERNAME -p $MONGO_INITDB_ROOT_PASSWORD --authenticationDatabase admin'
```

## Arrêt et reprise

- `docker compose stop` : met en pause, rien n'est supprimé (le même effet que fermer Docker Desktop).
- `docker compose down` : supprime les conteneurs, **les données sont conservées** (volumes).
- `docker compose down -v` : supprime aussi les données (repartir de zéro, il faudra refaire les étapes 3 à 5).
- Redémarrage : `docker compose up -d`.

## Architecture

```
Navigateur ──> Angular (:4200) ──> API Symfony (:8000/api) ──> MySQL (notes, utilisateurs, groupes, sources)
                                                          └──> MongoDB (journal d'activité)
```

Règles de sécurité principales : authentification JWT, autorisations centralisées dans des voters (`NoteVoter`, `GroupeVoter`), validation des entrées par DTO, mots de passe de 12 caractères minimum, CORS limité à l'interface.

## Limites connues

- Jeton JWT conservé dans le `localStorage` (compromis assumé, sensible à une faille XSS)
- Pas de réinitialisation de mot de passe ni de confirmation par e-mail
- Pas de limitation du nombre de tentatives de connexion
- Pas de tests de bout en bout automatisés dans le navigateur

## Déploiement

Voir [docs/deploiement.md](docs/deploiement.md).
