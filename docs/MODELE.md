# Modèle de données

Le schéma MySQL relie le catalogue, les abonnements et la circulation des exemplaires entre les deux médiathèques.

## Diagramme entité-association

~~~mermaid
erDiagram
    LIBRARY_SITE ||--o{ CATALOG_COPY : conserve
    LIBRARY_SITE ||--o{ LIBRARY_MEMBER : rattache
    LIBRARY_SITE ||--o{ LIBRARY_RESERVATION : accueille
    LIBRARY_SITE ||--o{ LIBRARY_TRANSFER : expedie
    LIBRARY_SITE ||--o{ LIBRARY_TRANSFER : recoit
    CATALOG_WORK ||--o{ CATALOG_EDITION : parait
    CATALOG_WORK ||--o{ CATALOG_CONTRIBUTION : credite
    CATALOG_CONTRIBUTOR ||--o{ CATALOG_CONTRIBUTION : participe
    CATALOG_EDITION ||--o{ CATALOG_COPY : identifie
    SUBSCRIPTION_PLAN ||--o{ LIBRARY_MEMBER : encadre
    LIBRARY_MEMBER ||--o{ LIBRARY_LOAN : emprunte
    LIBRARY_MEMBER ||--o{ LIBRARY_RESERVATION : demande
    CATALOG_COPY ||--o{ LIBRARY_LOAN : circule
    CATALOG_COPY ||--o{ LIBRARY_TRANSFER : change_de_site
    CATALOG_WORK ||--o{ LIBRARY_RESERVATION : fait_objet_de
    CATALOG_COPY |o--o| LIBRARY_RESERVATION : est_attribue
    LIBRARY_LOAN ||--o{ LIBRARY_PENALTY : motive
    LIBRARY_MEMBER |o--o| APP_ACCOUNT : est_lie

    LIBRARY_SITE {
        int id PK
        varchar name UK
        varchar address
    }

    CATALOG_WORK {
        int id PK
        varchar title
        varchar type
    }

    CATALOG_CONTRIBUTOR {
        int id PK
        varchar name
    }

    CATALOG_CONTRIBUTION {
        int id PK
        int work_id FK
        int contributor_id FK
        varchar role
    }

    CATALOG_EDITION {
        int id PK
        int work_id FK
        varchar publisher
        int publication_year
        varchar language
        varchar isbn UK "facultatif"
        varchar cover_url "facultatif"
    }

    CATALOG_COPY {
        int id PK
        int edition_id FK
        int site_id FK
        varchar barcode UK
        varchar status
    }

    SUBSCRIPTION_PLAN {
        int id PK
        varchar name UK
        int max_loans
        int loan_days
    }

    LIBRARY_MEMBER {
        int id PK
        varchar first_name
        varchar last_name
        varchar email UK
        int subscription_plan_id FK
        int home_site_id FK
        datetime joined_at
    }

    LIBRARY_LOAN {
        int id PK
        int copy_id FK
        int member_id FK
        datetime borrowed_at
        datetime due_at
        datetime returned_at "facultatif"
        int renewal_count
    }

    LIBRARY_RESERVATION {
        int id PK
        int work_id FK
        int member_id FK
        int pickup_site_id FK
        int assigned_copy_id FK, UK "facultatif"
        datetime requested_at
        varchar status
        datetime held_until "facultatif"
    }

    LIBRARY_PENALTY {
        int id PK
        int loan_id FK
        int amount_cents
        varchar reason
        datetime created_at
        datetime settled_at "facultatif"
    }

    LIBRARY_TRANSFER {
        int id PK
        int copy_id FK
        int source_site_id FK
        int destination_site_id FK
        datetime requested_at
        datetime received_at "facultatif"
    }

    APP_ACCOUNT {
        int id PK
        int member_id FK, UK "facultatif"
        varchar email UK
        varchar password
        varchar role
    }
~~~

## Choix de modélisation

- **Catalogue.** Une œuvre porte le titre et le type de document. Ses éditions décrivent les publications, leur langue et leur ISBN lorsqu'il existe. Un exemplaire représente l'objet empruntable, identifié par un code-barres unique et rattaché à un site.
- **Contributions.** Une personne peut intervenir sur plusieurs œuvres et cumuler les rôles d'auteur, de traducteur et d'illustrateur. Le triplet œuvre, personne et rôle est unique. Les crédits sont rattachés à l'œuvre dans ce premier modèle.
- **Abonnements et prêts.** La formule définit le plafond et la durée des prêts. Chaque prêt conserve sa date d'échéance, son éventuelle date de retour et son nombre de prolongations. Sans date de retour, le prêt est en cours.
- **Réservations.** La demande vise une œuvre et indique un site de retrait. Le statut, la date de demande et la date de fin de mise de côté permettent de représenter une attente et son suivi. Un index sur l'œuvre, le statut et la date de demande facilite la consultation de la file.
- **Pénalités et transferts.** Une pénalité se rattache à un prêt et enregistre son motif, son montant en centimes de dirham et sa date éventuelle de règlement. Un transfert conserve l'exemplaire concerné, les sites de départ et de réception et leurs dates, ce qui permet de retracer la circulation.
- **Intégrité.** Les clés étrangères préservent les liens du catalogue et des opérations. Les identifiants métier uniques, dont les codes-barres et les adresses des adhérents, sont protégés par des index uniques.

Les opérations de circulation passent par `CirculationService`. Les diagrammes [UML](UML.md) décrivent les classes et leurs interactions. Les modèles [Merise](MERISE.md) présentent les cardinalités, les tables et les traitements.
