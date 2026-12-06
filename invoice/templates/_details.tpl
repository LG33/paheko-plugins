<dl class="describe">
	<dt>Type</dt>
	<dd>{$invoice->getTypeLabel()}</dd>
	<dt>Statut</dt>
	<dd>
		{tag label=$invoice->getStatusLabel() status=$invoice->getStatusColor()}
	</dd>
	<dt>Numéro</dt>
	<dd>{if $invoice->isDraft()}(En attente de validation){else}{$invoice->getReference()}{/if}</dd>

	{if $invoice.label}
		<dt>Objet</dt>
		<dd><h2>{$invoice.label}</h2></dd>
	{/if}

	{if $invoice.id_invoice && !$invoice->isQuote() && !$invoice->isCredit()}
		<dt>Devis lié</dt>
		<dd>{linkbutton shape="link" href="details.php?id=%d"|args:$invoice.id_invoice label="Voir le devis lié"}
	{elseif $invoice.id_invoice}
		<dt>Facture liée</dt>
		<dd>{linkbutton shape="link" href="details.php?id=%d"|args:$invoice.id_invoice label="Voir la facture liée"}
	{/if}

	<dt>Date</dt>
	<dd>{$invoice.issue_date|date_short}</dd>
	<dt>Date d'échéance</dt>
	<dd>{$invoice.due_date|date_short}</dd>

	{if $invoice.provider_name}
		<dt>Plateforme de facturation</dt>
		<dd>{$invoice.provider_name} (référence&nbsp;: {$invoice.provider_id})</dd>
	{/if}

	{if $invoice.sent_date}
		<dt>Date d'envoi</dt>
		<dd>{$invoice.sent_date|date_short}</dd>
	{/if}

	{if isset($client)}
		<dt>Rester à payer</dt>
		<dd>{$invoice->getDueAmount()|money_currency:true|raw}</dd>

		<dt>Client</dt>
		<dd>
			<strong>{$client.name}</strong>
		</dd>

		{if $client.id_user}
		<dd>
			{linkbutton shape="user" href="!users/details.php?id=%d"|args:$client.id_user label="Voir la fiche de membre"}
		</dd>
		{/if}

		{if $invoice.operation_type}
			<dt>Nature de la facture</dt>
			<dd>{$invoice->getOperationTypeLabel()}</dd>
		{/if}

		<dt>Notes</dt>
		<dd>{if $invoice.notes}{$invoice.notes|escape|nl2br}{else}—{/if}</dd>

	{else}
		{* Received invoice *}

		<dt>Émetteur de la facture</dt>
		<dd>
			<strong>{$invoice.person_name}</strong>
		</dd>

		{if $person.legal_registration_identifier.value}
			<dt>{$person.legal_registration_identifier.scheme|get_contact_scheme_label}</dt>
			<dd>{$person.legal_registration_identifier.value}
		{/if}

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

		{if !empty($export.notes)}
			<dt>Notes</dt>

			{foreach from=$export.notes item="note"}
				<dd>{$note.note|escape|nl2br}</dd>
			{/foreach}
		{/if}

		{if $export.payment_instructions.payment_means_text}
			<dt>Instructions de paiement</dt>
			<dd>{$export.payment_instructions.payment_means_text}</dd>
		{/if}
		{if $invoice->getBIC()}
			<dt>BIC</dt>
			<dd>{$invoice->getBIC()}</dd>
		{/if}
		{if $invoice->getIBAN()}
			<dt>IBAN</dt>
			<dd>{$invoice->getIBAN()}</dd>
		{/if}
	{/if}

	{if $invoice.id_transaction}
	<dt>Écriture comptable</dt>
	<dd>{link class="num" href="!acc/transactions/details.php?id=%d"|args:$invoice.id_transaction label=$invoice.id_transaction}</dd>
	{/if}
</dl>
