{include file="_head.tpl" title=$title current="plugin_invoice"}

<nav class="tabs">
	<aside>
		{if $session->canAccess($session::SECTION_ACCOUNTING, $session::ACCESS_WRITE)
			&& $invoice->canDelete()}
			{linkbutton shape="delete" label="Supprimer" href="delete.php?id=%d"|args:$invoice.id target="_dialog"}
		{/if}
		{linkbutton shape="eye" label="Visualiser" href="?id=%d&print"|args:$invoice.id target="_dialog"}
		{linkbutton shape="download" label="Télécharger" href="?id=%d&download"|args:$invoice.id}
	</aside>
	{linkbutton shape="left" label="Retour à la liste" href="./"}
</nav>

{form_errors}

<form method="post" action="">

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