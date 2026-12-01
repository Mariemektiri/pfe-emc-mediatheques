# Analyse Merise

## Modèle conceptuel des données

Les cardinalités donnent le minimum et le maximum par entité. La contribution représente une association porteuse du rôle crédité sur une œuvre.

~~~mermaid
flowchart LR
    OE[ŒUVRE]
    ED[ÉDITION]
    EX[EXEMPLAIRE]
    SI[SITE]
    CO[CONTRIBUTEUR]
    FO[FORMULE]
    AD[ADHÉRENT]
    CT[COMPTE]
    PRE[PRÊT]
    RES[RÉSERVATION]
    PEN[PÉNALITÉ]
    TR[TRANSFERT]

    OE ---|"0,N"| Publication((Décrit une parution))
    Publication ---|"1,1"| ED
    ED ---|"0,N"| Collection((Possède))
    Collection ---|"1,1"| EX
    SI ---|"0,N"| Localisation((Héberge))
    Localisation ---|"1,1"| EX
    OE ---|"0,N"| Contribution((Crédite par rôle))
    Contribution ---|"0,N"| CO
    FO ---|"0,N"| Abonnement((Encadre))
    Abonnement ---|"1,1"| AD
    SI ---|"0,N"| Rattachement((Rattache))
    Rattachement ---|"1,1"| AD
    AD ---|"0,1"| Acces((Ouvre un accès))
    Acces ---|"0,1"| CT
    AD ---|"0,N"| Emprunt((Effectue))
    Emprunt ---|"1,1"| PRE
    PRE ---|"1,1"| PretCopie((Porte sur))
    PretCopie ---|"0,N"| EX
    AD ---|"0,N"| Demande((Dépose))
    Demande ---|"1,1"| RES
    OE ---|"0,N"| File((Organise la file))
    File ---|"1,1"| RES
    SI ---|"0,N"| Retrait((Accueille le retrait))
    Retrait ---|"1,1"| RES
    EX ---|"0,1"| Attribution((Sert une demande active))
    Attribution ---|"0,1"| RES
    PRE ---|"0,N"| Frais((Engendre))
    Frais ---|"1,1"| PEN
    EX ---|"0,N"| Deplacement((Se déplace))
    Deplacement ---|"1,1"| TR
    SI ---|"0,N"| Depart((Expédie))
    Depart ---|"1,1"| TR
    SI ---|"0,N"| Arrivee((Réceptionne))
    Arrivee ---|"1,1"| TR
~~~

- **Prêt.** Un adhérent, un exemplaire, une ouverture, une échéance et un retour éventuel. L’historique conserve plusieurs prêts pour le même exemplaire.
- **Réservation.** Une œuvre, un adhérent, un site de retrait, une date de demande et un statut. Une attribution active lie au plus un exemplaire à une réservation. Le délai commence lors de la disponibilité au site de retrait.
- **Compte.** Le lien avec l’adhérent est requis pour le rôle adhérent. Les comptes du personnel portent le rôle bibliothécaire ou administrateur.
- **Transfert.** Le départ et l’arrivée sont deux rôles distincts du site. La localisation de l’exemplaire change à la réception.

## Modèle logique des données

`PK` désigne une clé primaire, `FK` une clé étrangère, `U` une contrainte d’unicité et `?` une valeur facultative.

~~~text
catalog_work(id PK, title, type)
catalog_contributor(id PK, name)
catalog_contribution(id PK, work_id FK, contributor_id FK, role)
    U(work_id, contributor_id, role)
catalog_edition(id PK, work_id FK, publisher, publication_year, language, isbn U?, cover_url?)
catalog_copy(id PK, edition_id FK, site_id FK, barcode U, status)
library_site(id PK, name U, address)
subscription_plan(id PK, name U, max_loans, loan_days)
library_member(id PK, subscription_plan_id FK, home_site_id FK, first_name, last_name, email U, joined_at)
app_account(id PK, member_id FK U?, email U, password, role)
library_loan(id PK, copy_id FK, member_id FK, borrowed_at, due_at, returned_at?, renewal_count)
library_reservation(id PK, work_id FK, member_id FK, pickup_site_id FK, assigned_copy_id FK U?, requested_at, status, held_until?)
library_penalty(id PK, loan_id FK, amount_cents, reason, created_at, settled_at?)
library_transfer(id PK, copy_id FK, source_site_id FK, destination_site_id FK, requested_at, received_at?)
~~~

Les migrations Doctrine constituent le modèle physique MySQL. L’index de file combine l’œuvre, le statut et la date de demande.

## Modèle conceptuel des traitements

~~~mermaid
flowchart TD
    Request["Événement · demande de prêt"]
    Check["Opération · vérifier le quota et la disponibilité"]
    Allowed{"Conditions réunies"}
    Reject["Résultat · demande refusée avec motif"]
    Loan["Résultat · prêt ouvert et date de retour prévue"]
    Return["Événement · retour ou incident"]
    Close["Opération · clôturer le prêt et calculer les pénalités"]
    Waiting{"Exemplaire utilisable et demande en attente"}
    Stock["Résultat · état de l’exemplaire enregistré"]
    Pickup{"Site de retrait identique au site courant"}
    Hold["Résultat · exemplaire mis de côté pour 72 heures"]
    Send["Résultat · transfert ouvert pour le premier réservant"]
    Arrive["Événement · réception du transfert"]

    Request --> Check --> Allowed
    Allowed -->|Non| Reject
    Allowed -->|Oui| Loan
    Return --> Close --> Waiting
    Waiting -->|Non| Stock
    Waiting -->|Oui| Pickup
    Pickup -->|Oui| Hold
    Pickup -->|Non| Send --> Arrive --> Hold
~~~
