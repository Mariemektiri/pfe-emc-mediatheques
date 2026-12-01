# Installation avec Docker

## Prérequis

- Git, Docker et le plugin Docker Compose v2. Sous Windows et macOS, démarrer Docker Desktop avec les conteneurs Linux.
- Le port `8080` disponible sur la machine. Une connexion Internet permet de récupérer les images et les dépendances au premier lancement, puis d'interroger Open Library depuis le back-office.

## Démarrage

Cloner le dépôt public, ouvrir le dossier qui contient `compose.yaml`, puis lancer cette commande.

```sh
docker compose up --build
```

Compose initialise MySQL 8.4, exécute les migrations, charge le jeu de démonstration une seule fois et démarre Symfony 7.4 sur PHP 8.4 et Apache. Les secrets de Symfony, de MySQL et des comptes de démonstration sont générés dans un volume local au premier démarrage. Aucune configuration préalable de PHP, Composer ou MySQL n'est nécessaire sur la machine.

Ouvrir <http://127.0.0.1:8080/> pour consulter le catalogue ou <http://127.0.0.1:8080/connexion> pour se connecter. Le tableau de bord des équipes se trouve sur <http://127.0.0.1:8080/admin>.

## Comptes de démonstration

| Rôle | Adresse |
| --- | --- |
| Administrateur | `admin@mediatheques.example` |
| Bibliothécaire | `bibliothecaire@mediatheques.example` |
| Adhérente | `lecteur-01@mediatheques.example` |

Dans un second terminal, afficher le mot de passe local commun à ces trois comptes avec la commande suivante.

```sh
docker compose exec web cat /run/mediatheques/demo-password
```

## Arrêt et dépannage

- `docker compose down` arrête les services en conservant les données. Relancer `docker compose up --build` pour appliquer les nouvelles migrations ou reprendre la démonstration.
- `docker compose ps --all` affiche l'état des services. Le service `secrets` se termine normalement avec le code `0` après l'initialisation.
- `docker compose logs db web` permet de consulter les erreurs MySQL ou Symfony pendant le démarrage.
- `docker compose exec web docker/entrypoint.sh php bin/console doctrine:migrations:status` affiche l'état des migrations avec la configuration MySQL de l'instance.
- Si le port `8080` est occupé, définir `MEDIATHEQUES_PORT` avant le démarrage, puis utiliser ce port dans les URL. En PowerShell, exécuter `$env:MEDIATHEQUES_PORT = '8090'`. Avec Bash, utiliser `export MEDIATHEQUES_PORT=8090`.
- Pour identifier les demandes à Open Library, définir `OPEN_LIBRARY_USER_AGENT` dans l’environnement de Docker Compose avec le nom de l’application et un contact.
- Pour repartir d'une installation vierge, `docker compose down --volumes` supprime les données et les secrets de cette instance. Relancer ensuite `docker compose up --build`.
