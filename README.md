# Réseau de médiathèques

Sujet 4 du PFE Challenge EMC. L’application gère le catalogue, les adhésions et la circulation des exemplaires entre deux médiathèques de quartier.

## Fonctionnalités livrées

| Niveau | Démonstration |
| --- | --- |
| 1 · Modèle | Deux sites, 255 œuvres, 281 éditions, 366 exemplaires, 30 adhérents et 60 prêts dont 30 en cours. Modèle Doctrine et migrations MySQL 8. |
| 2 · Circulation | Prêts, retours, prolongations, réservations en file, transferts, pénalités, pertes et détériorations depuis `/admin/circulation`. Les règles sont testées sur MySQL. |
| 3 · Produit | Catalogue public avec recherche, espace adhérent, back-office avec statistiques et gestion des comptes par l’administrateur. |
| 4 · Import | Prévisualisation et import par ISBN via Open Library, à l’unité ou par lot de dix, depuis `/admin/import-isbn`. |
| 5 · Livraison | Démarrage Docker en une commande avec initialisation de la base et des comptes de démonstration. |

## Démarrer avec Docker

~~~sh
docker compose up --build
~~~

Ouvrez [le catalogue](http://127.0.0.1:8080/) puis suivez le [guide d’installation](INSTALL.md) pour récupérer le mot de passe local généré, tester chaque rôle et dépanner l’installation.

## Démarrer avec PHP et MySQL

Il faut PHP 8.2 ou plus avec `pdo_mysql`, Composer 2 et MySQL 8. Préparez une base vide `mediatheques` et un utilisateur MySQL qui peut y créer et modifier les tables. Copiez `.env.example` vers `.env.local`, indiquez votre URL MySQL et renseignez `APP_SECRET` avec la sortie de `php -r "echo bin2hex(random_bytes(32));"`. Encodez les caractères réservés du mot de passe dans l’URL MySQL et adaptez `serverVersion` à votre serveur.

```sh
composer install
php bin/console doctrine:migrations:migrate --no-interaction
php bin/console doctrine:fixtures:load --no-interaction
php -S 127.0.0.1:8000 -t public
```

Ouvrez [le catalogue local](http://127.0.0.1:8000/). Le chargement des données affiche le mot de passe des comptes de démonstration. Pour fixer ce mot de passe à une valeur locale, définissez `DEMO_ACCOUNT_PASSWORD` dans `.env.local` avant de charger les données. Les adresses de connexion figurent dans le [guide d’installation](INSTALL.md). Le jeu de démonstration est daté du 1er décembre 2026.

La commande `doctrine:fixtures:load` remplace les données de la base configurée. Utilisez-la sur une base dédiée à la démonstration.

## Vérifier le projet

Les tests utilisent la base MySQL distincte `mediatheques_test`. Créez-la avec votre compte d’administration MySQL et donnez-y les droits de migration et d’écriture à l’utilisateur de test. Copiez `.env.local` vers `.env.test.local` et adaptez les identifiants de test au besoin. Gardez `mediatheques` comme nom de base dans l’URL. Doctrine y ajoute le suffixe `_test` dans l’environnement de test.

```sh
php bin/console doctrine:migrations:migrate --env=test --no-interaction
php bin/console doctrine:fixtures:load --env=test --no-interaction
php bin/phpunit
```

La suite vérifie la répartition du catalogue, les opérations de circulation, les écrans du back-office, les accès par rôle, la recherche et le parcours d’import. Les réponses Open Library sont simulées pour exécuter les tests sans réseau externe.

## Conception et limites

- [Modèle de données](docs/MODELE.md) et [journal des décisions](docs/DECISIONS.md).
- [Diagrammes UML](docs/UML.md) des classes, d’une séquence de circulation et du déploiement.
- [Modèles Merise](docs/MERISE.md) pour les données et les traitements.
- Les mises de côté arrivées à échéance sont libérées au traitement suivant de la file de l’œuvre. La réception physique d’un transfert se confirme dans le back-office.
- Open Library fournit les métadonnées de l’édition. Les bibliothécaires vérifient l’aperçu, complètent les champs manquants et créent ensuite les exemplaires physiques. L’import affiche la référence locale si l’ISBN existe déjà. Pour un usage régulier, identifiez l’application en configurant `OPEN_LIBRARY_USER_AGENT` avec un contact dans l’environnement local. [Documentation de l’API](https://openlibrary.org/developers/api).
