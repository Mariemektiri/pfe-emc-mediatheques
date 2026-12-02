# Journal des décisions

## 1er décembre 2026

### Choix du sujet et découpage

Les médiathèques offrent deux usages complémentaires à démontrer dès le niveau 1. Le catalogue sert à identifier un document et ses exemplaires. La circulation retrace ce qui arrive à chacun de ces exemplaires. Le niveau 1 installe les tables, les formulaires, le jeu de démonstration et la migration qui serviront de base aux règles du niveau 2.

### Deux éditions d’un roman

Elles partagent une œuvre tant qu’elles publient le même roman, y compris dans une traduction. L’édition porte la langue, l’éditeur, l’année et l’ISBN éventuel. Chaque exemplaire a son propre code-barres et son propre site. Une adaptation qui change la nature du document, par exemple un film tiré du roman, a sa propre fiche d’œuvre.

### Réservation intersite

L’adhérent choisit l’un des deux sites comme lieu de retrait. La réservation porte sur l’œuvre. Un exemplaire disponible dans l’autre médiathèque peut être transféré vers le site choisi. Une file commune à l’œuvre préserve l’ordre par date de demande, puis par identifiant en cas d’égalité. Le transfert conserve son origine, sa destination et sa date de réception.

### Délai de retrait

Le délai est de 72 heures à partir de la mise à disposition au site de retrait. Pour un transfert, il commence après réception dans le site de destination. À l’expiration, la prochaine opération réussie qui examine la file peut attribuer l’exemplaire au prochain adhérent.

### Contributeurs et rôles

Une personne peut apparaître sur plusieurs œuvres et cumuler plusieurs rôles. Chaque lien entre une œuvre et une personne porte le rôle (auteur, traducteur, illustrateur ou réalisateur). Ce choix rend les crédits recherchables. Pour distinguer les traducteurs de deux éditions avec précision, une évolution pourra rattacher les crédits propres à une édition à cette dernière.

### Données Open Library

L’ISBN identifie la correspondance recherchée. L’aperçu propose les champs présents dans la réponse. Une réponse partielle permet de préremplir une fiche, dont les champs manquants restent à compléter par le bibliothécaire. Si l’ISBN existe déjà, l’aperçu affiche le titre et l’éditeur de la fiche locale pour aider le bibliothécaire à traiter les différences dans le catalogue. L’import individuel et l’import par lot suivent la même règle.

### Dates et montants

Les dates de circulation se lisent en heure locale du réseau (`Africa/Casablanca`). Le jeu de démonstration utilise une date de référence fixe. Les pénalités sont stockées en centimes de dirham pour permettre des calculs exacts.

### Circulation et intégrité des opérations

Un prêt et l’état de son exemplaire évoluent dans la même transaction. Un verrou MySQL sur l’œuvre sérialise les opérations qui consultent sa file. Le prêt verrouille aussi l’adhérent avant de compter ses emprunts actifs. L’échéance est calculée à partir de sa formule. Une seule prolongation est possible avant l’échéance, si aucune demande n’attend l’œuvre.

Une réservation en attente reste liée à l’œuvre. Dès qu’un exemplaire est attribué, l’exemplaire appartient à une seule réservation active. Un exemplaire sur un autre site part en transfert. La réception démarre le délai de retrait. Le prêt, l’annulation et l’expiration libèrent l’attribution. Les opérations sur l’œuvre traitent les expirations et avancent la file.

Le retour en retard applique 2 MAD par tranche de 24 heures entamée, jusqu’à 50 MAD. Une perte ajoute 150 MAD et une détérioration ajoute 50 MAD. Le retour et le règlement sont enregistrés séparément. Les états perdu et abîmé bloquent la circulation jusqu’à restauration de l’exemplaire.
