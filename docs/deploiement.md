# Guide de déploiement de Compendium

Ce guide décrit comment passer de l'environnement de développement (Docker Compose) à un serveur en production. Il est **documenté mais n'a pas été éprouvé sur un serveur réel** : la procédure d'installation locale est la seule testée.

## 1. Ce qui diffère entre développement et production

| Sujet | Développement | Production |
|---|---|---|
| Serveur PHP | serveur intégré `php -S` | PHP-FPM derrière Nginx |
| Interface | `ng serve` (rechargement à chaud) | fichiers statiques (`ng build`) servis par Nginx |
| Mode Symfony | `APP_ENV=dev` | `APP_ENV=prod`, `APP_DEBUG=0` |
| Ports des bases | 3306 et 27017 publiés | non publiés, accessibles seulement par le réseau interne |
| Mots de passe | valeurs d'exemple | mots de passe longs et aléatoires |
| Protocole | HTTP | HTTPS obligatoire |
| CORS | `http://localhost:4200` | uniquement le domaine réel de l'interface |

## 2. Prérequis serveur

- Linux avec Docker et Docker Compose
- Un nom de domaine et un certificat TLS (Let's Encrypt avec Caddy ou Certbot)
- Un pare-feu qui n'ouvre que les ports 80 et 443

## 3. Étapes

1. **Récupérer le code** : `git clone` puis `git checkout` sur la version à déployer.
2. **Créer le `.env`** avec des secrets forts (par exemple `openssl rand -base64 32`). Ne jamais le versionner.
3. **Variables Symfony** : `APP_ENV=prod`, `APP_DEBUG=0`, un `APP_SECRET` unique, et l'origine CORS réelle à la place de `localhost:4200`.
4. **Construire l'interface** : `npm ci && npx ng build --configuration production`, puis servir le dossier généré. L'adresse de l'API (`/api`) doit pointer vers le domaine de production.
5. **Installer l'API sans outils de développement** : `composer install --no-dev --optimize-autoloader`, puis `php bin/console cache:clear --env=prod`.
6. **Générer les clés JWT** : `php bin/console lexik:jwt:generate-keypair`. Les clés restent sur le serveur, hors du dépôt, avec des droits en lecture limités.
7. **Appliquer les migrations** : `php bin/console doctrine:migrations:migrate --no-interaction`.
8. **Configurer le reverse proxy** : `/` sert l'interface, `/api` est transmis à PHP-FPM, redirection HTTP vers HTTPS.
9. **Vérifier** : connexion, création d'une note, partage dans un groupe, entrée visible dans le journal MongoDB.

## 4. Sauvegardes

- MySQL : `docker compose exec db mysqldump -u root -p compendium > sauvegarde.sql`
- MongoDB : `docker compose exec mongo mongodump --archive --db compendium > journal.archive`
- Fréquence quotidienne, copie hors du serveur, test de restauration régulier.

## 5. Mise à jour

1. Sauvegarder les deux bases.
2. `git pull`, reconstruire l'interface, `composer install --no-dev`.
3. Appliquer les nouvelles migrations.
4. Vider le cache `prod` et vérifier les parcours principaux.

Retour arrière : restaurer la sauvegarde et revenir au commit précédent (`git checkout <commit>`). Les migrations disposent d'une méthode `down` pour annuler le dernier changement de schéma.

## 6. Sécurité à surveiller

- Aucun secret dans le dépôt (`.env` ignoré, seul `.env.example` est versionné)
- Mots de passe stockés hachés, jamais en clair
- Mises à jour régulières des dépendances (`composer outdated`, `npm audit`)
- Ajouter à terme une limitation des tentatives de connexion et un cookie `HttpOnly` à la place du `localStorage`
