
* Test PDF weasyprint (HS)

# Émission de factures

* Support des remises au niveau de la facture (pas par ligne)

# Création d'écriture de facture

* {transaction_form }
* Création d'écritures depuis les factures (facture, paiements, remboursements)
* Reçu de paiement de la facture, qui reprenne les infos de la facture (montant, date, numéro, client…) affiche la liste des règlements reçus, et si la facture est payée intégralement un logo "Facture acquittée".

* Enregistrer l'association libellé de la ligne -> numéro de compte du plan comptable, pour pouvoir pré-remplir l'écriture la prochaine fois

# Clients

* Secret professionnel : https://www.compta-online.com/facturation-electronique-et-secret-professionnel-ao8798
* Fiche client
* Pouvoir chercher un client

# Plus tard

* E-reporting
* Récupération d'anciennes factures émises depuis la PA
* Pouvoir voir toutes les factures d'un client
* Pouvoir associer un code de compte à un client (s'il n'existe pas dans le plan comptable cible, le créer)
* Pouvoir créer un avoir manuellement (dans ce cas il faudra OBLIGATOIREMENT indiquer le numéro de l'ancienne facture + date d'émission, obligatoire pour Factur-X)
* Support des factures d'acomptes (type 386) ? 
* Pouvoir créer un nouvel avoir à partir de la facture, si l'avoir a été annulé
* Envoyer l'événement 212 "encaissée" avec le montant à l'enregistrement d'un paiement

# Trucs demandés, à surveiller

* Recevoir une copie du mail envoyant la facture / devis
* Pouvoir avoir un "catalogue" de lignes qu'on peut re-ajouter aux nouveaux devis / factures* Rajouter un champ "notes" sur les fiches client