* Test PDF weasyprint (HS)
* Fix datetime timezone from superpdp (returned as UTC)
* Créer des méthodes Entity::preSave(): mixed et ::postSave(mixed $data) et preDelete/postDelete

save() {
...
$data = preSave();
savefor_real();
postSave($data);

beforeSave()

afterSave()

* lier les événements avec les id factures
* ajouter les envois de mail comme événements dans events
* ajouter un bouton pour récupérer les derniers événements, depuis la liste des événements d'une facture émise

* Support des remises au niveau de la facture (pas par ligne)

# Réception de facture

* Importer les événements SuperPDP à l'import d'une facture
* Pouvoir envoyer l'événement 210 "refusée"

# Envoi de factures

* Pouvoir indiquer
* Envoi de facture
* Envoyer l'événement 212 "encaissée" avec le montant à l'enregistrement d'un paiement
* Gérer événements, notamment :
	* facture refusée : la passer en annulée : https://www.dolibarr.fr/forum/t/module-officiel-e-invoicing-ex-pdpconnectfr-facture-electronique-update-v-1-2-0/51552/246?u=bohwaz

# Création d'écriture de facture

* Création d'écritures depuis les factures (facture, paiements, remboursements)
* Enregistrer l'association libellé de la ligne -> numéro de compte du plan comptable, pour pouvoir pré-remplir l'écriture la prochaine fois

# Clients

* Secret professionnel : https://www.compta-online.com/facturation-electronique-et-secret-professionnel-ao8798
* Fiche client
* Pouvoir chercher un client

# Plus tard

* Récupération d'anciennes factures émises depuis la PA
* Pouvoir voir toutes les factures d'un client
* Pouvoir associer un code de compte à un client (s'il n'existe pas dans le plan comptable cible, le créer)
* Pouvoir créer un avoir manuellement (dans ce cas il faudra indiquer numéro de l'ancienne facture + date d'émission, obligatoire pour Factur-X)
* Support des factures d'acomptes (type 386) ? 

# Trucs demandés, à surveiller

* Recevoir une copie du mail envoyant la facture / devis
* Pouvoir avoir un "catalogue" de lignes qu'on peut re-ajouter aux nouveaux devis / factures* Rajouter un champ "notes" sur les fiches client