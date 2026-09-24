<dl class="describe">
	<dt>Type</dt>
	<dd>{$invoice->getTypeLabel()}</dd>
	<dt>Statut</dt>
	<dd>
		{tag label=$invoice->getStatusLabel() status=$invoice->getStatusColor()}
	</dd>
	<dt>Numéro</dt>
	<dd>{if $invoice->isDraft()}(En attente de validation){else}{$invoice->getReference()}{/if}</dd>
	<dt>Date</dt>
	<dd>{$invoice.issue_date|date_short}</dd>
	<dt>Date d'échéance</dt>
	<dd>{$invoice.due_date|date_short}</dd>
	<dt>Émetteur de la facture</dt>
	<dd>
		<strong>{$invoice.person_name}</strong>
	</dd>
	<dt>Adresse</dt>
	{if $person.postal_address.address_line1}
		<dd>{$person.postal_address.address_line1}</dd>
	{/if}
	{if $person.postal_address.address_line2}
		<dd>{$person.postal_address.address_line2}</dd>
	{/if}
	{if $person.postal_address.address_line3}
		<dd>{$person.postal_address.address_line3}</dd>
	{/if}
	{if $person.postal_address.post_code || $person.postal_address.city}
		<dd>{$person.postal_address.post_code} {$person.postal_address.city}</dd>
	{/if}
	<dd>{$person.postal_address.country_code|get_country_name}</dd>

	{*FIXME: add SIREN/SIRET*}

	<dt>Notes</dt>

	{foreach from=$export.notes item="note"}
		<dd>{$note.note|escape|nl2br}</dd>
	{/foreach}

	{if $invoice.id_transaction}
	<dt>Écriture comptable</dt>
	<dd>{link class="num" href="!acc/transactions/details.php?id=%d"|args:$invoice.id_transaction label="#%d"|args:$invoice.id_transaction}</dd>
	{/if}
</dl>
