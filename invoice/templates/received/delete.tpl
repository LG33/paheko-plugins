{include file="_head.tpl" title="Supprimer facture reçue" current="plugin_invoice"}

{include file="common/delete_form.tpl"
	legend="Supprimer la facture reçue ?"
	warning="Supprimer la facture reçue %s ?"|args:$invoice.number
}

{include file="_foot.tpl"}
