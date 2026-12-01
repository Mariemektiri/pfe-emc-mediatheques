# Diagrammes UML

## Classes du domaine

~~~mermaid
classDiagram
    class Work {
        title
        type
    }
    class Edition {
        publisher
        publicationYear
        language
        isbn
        coverUrl
    }
    class Copy {
        barcode
        status
    }
    class Contributor {
        name
    }
    class Contribution {
        role
    }
    class Site {
        name
        address
    }
    class SubscriptionPlan {
        maxLoans
        loanDays
    }
    class Member {
        firstName
        lastName
        email
        joinedAt
    }
    class User {
        email
        passwordHash
        role
    }
    class Loan {
        borrowedAt
        dueAt
        returnedAt
        renewalCount
    }
    class Reservation {
        requestedAt
        status
        heldUntil
    }
    class Penalty {
        amountCents
        reason
        settledAt
    }
    class Transfer {
        requestedAt
        receivedAt
    }

    Work "1" -- "0..*" Edition : publications
    Edition "1" -- "0..*" Copy : exemplaires
    Site "1" -- "0..*" Copy : localisation
    Work "1" -- "0..*" Contribution : crédits
    Contributor "1" -- "0..*" Contribution : interventions
    Site "1" -- "0..*" Member : rattachement
    SubscriptionPlan "1" -- "0..*" Member : formule
    Member "0..1" -- "0..1" User : accès adhérent
    Member "1" -- "0..*" Loan : emprunts
    Copy "1" -- "0..*" Loan : historique
    Member "1" -- "0..*" Reservation : demandes
    Work "1" -- "0..*" Reservation : file
    Site "1" -- "0..*" Reservation : retrait
    Copy "0..1" -- "0..1" Reservation : attribution active
    Loan "1" -- "0..*" Penalty : frais
    Copy "1" -- "0..*" Transfer : circulation
    Site "1" -- "0..*" Transfer : départ
    Site "1" -- "0..*" Transfer : destination
~~~

Le champ `User.password` stocke une empreinte. Le rôle d’un compte contrôle ses accès. Un compte adhérent pointe vers sa fiche métier.

## Séquence d’un retour avec réservation

~~~mermaid
sequenceDiagram
    actor B as Bibliothécaire
    participant I as Interface de circulation
    participant C as CirculationService
    participant D as Doctrine et MySQL

    B->>I: Confirmer le retour et l’état de l’exemplaire
    I->>C: closeLoan(prêt, état)
    C->>D: Ouvrir la transaction et verrouiller l’œuvre
    C->>D: Clôturer le prêt et enregistrer les pénalités éventuelles
    C->>D: Lire les demandes en attente par date et identifiant
    alt Copie réutilisable et retrait sur place
        C->>D: Réserver la copie au premier adhérent et fixer l’échéance
    else Copie réutilisable et retrait sur un autre site
        C->>D: Attribuer la copie et créer son transfert
        Note right of C: La réception déclenche le délai de retrait
    else Aucune attribution possible
        C->>D: Conserver l’état physique issu du retour
    end
    C->>D: Valider la transaction
    C-->>I: Retour enregistré
    I-->>B: Afficher la confirmation
~~~

## Composants et déploiement

~~~mermaid
flowchart LR
    Browser["Navigateurs des visiteurs et du personnel"]
    subgraph Compose["Docker Compose"]
        subgraph App["Conteneur PHP / Apache"]
            HTTP["Symfony HTTP et routage"]
            Security["Authentification et rôles"]
            Catalogue["Catalogue public et espace adhérent"]
            Admin["EasyAdmin et formulaires de circulation"]
            Rules["CirculationService"]
            Import["Import ISBN et prévisualisation"]
            ORM["Doctrine ORM et migrations"]
            HTTP --> Security
            Security --> Catalogue
            Security --> Admin
            Admin --> Rules
            Admin --> Import
            Catalogue --> ORM
            Admin --> ORM
            Rules --> ORM
            Import --> ORM
        end
        Database[("Conteneur MySQL 8")]
        Volume[("Volume de données")]
        ORM --> Database
        Database --> Volume
    end
    OpenLibrary["API Open Library"]
    Browser --> HTTP
    Import -->|"HTTPS, cache et limitation"| OpenLibrary
~~~
