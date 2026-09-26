{include file="_head.tpl" title=$title current="plugin_invoice"}

<nav class="tabs">
	<aside>
		{if $session->canAccess($session::SECTION_ACCOUNTING, $session::ACCESS_WRITE)
			&& $invoice->canDelete()}
			{linkbutton shape="delete" label="Supprimer" href="delete.php?id=%d"|args:$invoice.id target="_dialog"}
		{/if}
		{if $invoice.provider_id}
			{linkbutton shape="history" label="Voir les événements" href="../events.php?provider=%s&invoice_id=%s"|args:$invoice.provider_name:$invoice.provider_id target="_dialog"}
		{/if}
		{linkbutton shape="eye" label="Visualiser" href="?id=%d&print"|args:$invoice.id target="_dialog"}
		{linkbutton shape="download" label="Télécharger" href="?id=%d&download"|args:$invoice.id}
	</aside>
	{linkbutton shape="left" label="Retour à la liste" href="./"}
</nav>

{form_errors}

<form method="post" action="">

{if $session->canAccess($session::SECTION_ACCOUNTING, $session::ACCESS_WRITE)}
	{if $invoice.status === $invoice::STATUS_NEW}
		<div class="alert block">
			<h3>Statut&nbsp;: nouveau</h3>
			<p class="submit">
				{button shape="check" name="accept" label="Accepter" type="submit" class="main"}
				{linkbutton shape="delete" label="Refuser" href="reject.php?id=%d"|args:$invoice.id}
			</p>
		</div>
	{elseif $invoice.status === $invoice::STATUS_ACCEPTED}
		<div class="alert block">
			<h3>Statut&nbsp;: à payer</h3>
			{*<p>{linkbutton shape="plus" label="Saisir un paiement" href="payment.php?id=%s"|args:$invoice.id target="_dialog"}</p>*}
			<p>
				{button shape="check" name="mark_paid" label="Marquer comme payée" type="submit"}
				{linkbutton shape="delete" label="Refuser" href="reject.php?id=%d"|args:$invoice.id}
			</p>
		</div>
	{/if}
{/if}


{include file="../_details.tpl"}

{if $invoice.provider_name}
	<p class="alert block">
		Document généré automatiquement à partir d'une facture électronique.<br />
		La facture électronique archivée par votre plateforme agréée demeure le seul document légal faisant foi.
	</p>
{/if}

{if $export.lines}
	{include file="../_lines.tpl"}
{else}
	<p class="alert block">
		Aucune ligne dans ce document.<br />
	</p>
{/if}

{csrf_field key=$csrf_key}
</form>

{include file="../_payments.tpl"}

{include file="_foot.tpl"}