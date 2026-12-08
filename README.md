# Compendium, le savoir partagé

Application web d'archivage et de partage de notes avec leurs sources.
Projet réalisé dans le cadre du titre professionnel DWWM (démonstration, données fictives).

## Pile

Symfony (API REST) · Angular (interface) · MySQL · MongoDB (journal d'activité) · Docker Compose

## Prérequis

Docker et Docker Compose, Git.

## Lancement

1. Copier la configuration : `cp .env.example .env`, puis choisir les mots de passe.
2. Démarrer les services : `docker compose up -d --build`
3. Installer Symfony dans le dossier `api/` (une seule fois) :
   `docker compose run --rm api composer create-project symfony/skeleton:"7.*" .`
   puis `docker compose restart api`
4. Vérifier les bases :
   - MySQL : `docker compose exec db mysql -u compendium -p compendium`
   - MongoDB : `docker compose exec mongo mongosh -u compendium -p --authenticationDatabase admin`
5. L'API répond sur http://localhost:8000

## Arrêt

`docker compose down` (les données sont conservées) ou `docker compose down -v` (tout effacer).
