{include file="_head.tpl" title="Refuser la facture" current="plugin_invoice"}

{include file="common/delete_form.tpl"
	legend="Refuser la facture reçue ?"
	warning="Refuser la facture %s ?"|args:$invoice.number
	button_label="Refuser"
}

{include file="_foot.tpl"}
