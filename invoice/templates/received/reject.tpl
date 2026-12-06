{include file="_head.tpl" title="Refuser la facture" current="plugin_invoice"}

{form_errors}

<form method="post" action="{$self_url}" data-focus="1">

	<fieldset>
		<legend>Refuser la facture ?</legend>
		<dl>
			<dt>Numéro de facture</dt>
			<dd>{$invoice.number}</dd>
			{if $invoice.provider_id}
				<dt><strong>Indiquer la raison du rejet&nbsp;:</strong></dt>
				<dd class="help">Cette raison sera envoyée à la plateforme et à l'émetteur de la facture.</dd>
				{foreach from=$reasons item="reason"}
					{input type="radio-btn" name="reason" value=$reason.code label=$reason.label help=$reason.help required=true}
				{/foreach}
			{/if}
		</dl>
	</fieldset>

	<p class="submit">
		{csrf_field key=$csrf_key}
		{button type="submit" name="reject" label="Refuser" shape="delete" class="main"}
	</p>

</form>

{include file="_foot.tpl"}
