# Réseau de médiathèques

Sujet 4 du PFE Challenge EMC. Le back-office gère le catalogue et la circulation des documents entre deux médiathèques de quartier.

## Niveau 1

- Catalogue avec œuvres, contributeurs, éditions et exemplaires répartis sur deux sites.
- Gestion des formules, des adhérents, des prêts et retours, des réservations, des pénalités et des transferts depuis `/admin`.
- Migration Doctrine pour MySQL 8 et jeu de démonstration reproductible avec 255 œuvres, 281 éditions, 366 exemplaires, 30 adhérents et 60 prêts dont 30 en cours.

Les prochaines étapes couvrent l’automatisation des règles de circulation (niveau 2), les comptes, le catalogue public et les statistiques (niveau 3), l’import Open Library (niveau 4) et la livraison Docker (niveau 5). Le back-office de niveau 1 est destiné à une utilisation locale.

## Démarrer en local

Il faut PHP 8.2 ou plus avec `pdo_mysql`, Composer 2 et MySQL 8.0 ou 8.4. Préparez une base vide `mediatheques` et un utilisateur MySQL qui peut y créer et modifier les tables. Copiez `.env.example` vers `.env.local`, indiquez votre URL MySQL et renseignez `APP_SECRET` avec la sortie de `php -r "echo bin2hex(random_bytes(32));"`. Encodez les caractères réservés du mot de passe dans l’URL MySQL et adaptez `serverVersion` à votre serveur.

```sh
composer install
php bin/console doctrine:migrations:migrate --no-interaction
php bin/console doctrine:fixtures:load --no-interaction
php -d date.timezone=Africa/Casablanca -S 127.0.0.1:8000 -t public
```

Ouvrez [le back-office local](http://127.0.0.1:8000/admin). Depuis le catalogue, une œuvre peut avoir plusieurs éditions et chaque édition peut avoir des exemplaires sur les deux sites. Les prêts en cours ont une date de retour vide. Le jeu de démonstration est daté du 1er décembre 2026.

La commande `doctrine:fixtures:load` remplace les données de la base configurée. Utilisez-la sur une base dédiée à la démonstration.

## Vérifier le niveau 1

Les tests utilisent la base MySQL distincte `mediatheques_test`. Créez-la avec votre compte d’administration MySQL et donnez-y les droits de migration et d’écriture à l’utilisateur de test. Copiez `.env.local` vers `.env.test.local` et adaptez les identifiants de test au besoin. Gardez `mediatheques` comme nom de base dans l’URL. Doctrine y ajoute le suffixe `_test` dans l’environnement de test.

```sh
php bin/console doctrine:migrations:migrate --env=test --no-interaction
php bin/console doctrine:fixtures:load --env=test --no-interaction
php bin/phpunit
```

La suite vérifie la répartition du catalogue, la cohérence entre prêts et exemplaires, les transferts, les douze écrans de gestion et le cycle de création, modification et suppression d’un site.
