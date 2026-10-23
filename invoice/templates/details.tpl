{include file="_head.tpl" title=$title current="plugin_invoice"}

<nav class="tabs">
	{if $session->canAccess($session::SECTION_ACCOUNTING, $session::ACCESS_WRITE)}
	<aside>
		{linkbutton shape="eye" label="Visualiser" href="?id=%d&print"|args:$invoice.id target="_dialog"}
		{if $invoice.provider_id || $invoice.status !== $invoice::STATUS_DRAFT}
			{linkbutton shape="history" label="Voir les événements" href="events.php?id=%d"|args:$invoice.id target="_dialog"}
		{/if}

		{if $invoice->type !== $invoice::TYPE_CREDIT}
			{linkbutton shape="plus" label="Dupliquer" href="duplicate.php?id=%d"|args:$invoice.id}
		{/if}
		{if $dev_mode}
			{linkbutton shape="check" label="Validateur CII" href="?id=%d&validate"|args:$invoice.id target="_dialog"}
		{/if}
		{if $invoice->canDelete()}
			{linkbutton shape="delete" label="Supprimer" href="delete.php?id=%d"|args:$invoice.id target="_dialog"}
		{elseif $invoice->canCancel()}
			{linkbutton shape="delete" label="Annuler" href="cancel.php?id=%d"|args:$invoice.id target="_dialog"}
		{/if}
		{if $invoice->canEdit()}
			{linkbutton shape="edit" label="Modifier" href="edit.php?id=%d"|args:$invoice.id target="_dialog"}
		{/if}
		{if !$invoice->isDraft() && $facturx_enabled}
			{if $invoice->isQuote() || !$client->isBusiness()}
				{linkbutton shape="download" label="Télécharger" href="?id=%d&download"|args:$invoice.id}
			{else}
				{linkmenu shape="download" label="Télécharger…" right=true}
					{linkbutton shape="pdf" label="Format PDF (Factur-X)" href="?id=%d&download"|args:$invoice.id}
					{if $client->canChorusPro()}
						{linkbutton shape="download" label="Format Chorus Pro" href="?id=%d&download=choruspro"|args:$invoice.id}
					{/if}
					{linkbutton shape="code" label="Format CII (XML)" href="?id=%d&download=cii"|args:$invoice.id}
				{/linkmenu}
			{/if}
		{/if}
	</aside>
	{/if}
	{linkbutton shape="left" label="Retour à la liste" href="./"}
</nav>

{form_errors}

<form method="post" action="">

{if $_GET.msg === 'ACCEPTED'}
	<div class="confirm block">
		<h3>Le devis a été accepté, voici la facture créée à partir du devis.</h3>
		<p>Vérifiez que la facture est conforme à la commande avant de la valider.</p>
		<p>Le devis reste disponible dans la liste des documents.</p>
	</div>
{elseif $_GET.msg === 'CREDIT'}
	<p class="confirm block">
		La facture a été annulée, voici l'avoir correspondant.<br />
		Vérifiez les montants à rembourser avant de valider.
	</p>
{/if}

{if $session->canAccess($session::SECTION_ACCOUNTING, $session::ACCESS_WRITE)}
	{if $invoice->isDraft() && $invoice.total && $export.lines}
		<div class="alert block">
			<h3>Statut&nbsp;: brouillon</h3>
			<p class="submit">{button shape="check" name="validate" label="Valider" type="submit" class="main"}</p>
			<p>
				{if $invoice->isQuote()}
					En cliquant sur ce bouton, le devis sera verrouillé, il ne pourra plus être modifié, ni supprimé.
				{else}
					En cliquant sur ce bouton, la facture sera verrouillée, et ne pourra plus être modifiée, ni supprimée.
				{/if}
			</p>
		</div>
	{elseif $invoice->isQuote()}
		{if $invoice.status === $invoice::STATUS_AWAITING_SEND}
			<div class="alert block">
				<h3>Statut&nbsp;: à envoyer au client</h3>
				<p>
					{button shape="mail" name="send_email" label="Envoyer par e-mail" type="submit" class="main"}
					{button shape="check" name="mark_sent" label="Marquer comme envoyé" type="submit"}
				</p>
			</div>
		{elseif $invoice.status === $invoice::STATUS_AWAITING_VALIDATION}
			<div class="alert block">
				<h3>Statut&nbsp;: en attente de validation par le client</h3>
				<p>{button shape="delete" name="cancel" label="Annuler" type="submit"}</p>
				<p>{button shape="right" name="accept" label="Accepter et transformer en facture" type="submit"}</p>
			</div>
		{elseif $invoice.status === $invoice::STATUS_ACCEPTED}
			<div class="alert block">
				<h3>Statut&nbsp;: devis accepté</h3>
				<p>{button shape="delete" name="cancel" label="Annuler" type="submit"}</p>
			</div>
		{/if}
	{else}
		{if $invoice.status === $invoice::STATUS_AWAITING_SEND}
			<div class="alert block">
				<h3>Statut&nbsp;: à envoyer au client</h3>
				<p>
					{if $provider_name && $client->requiresEInvoicing()}
						{button shape="export" name="send_provider" label="Envoyer à %s"|args:$provider_name type="submit" class="main"}
					{else}
						{button shape="mail" name="send_email" label="Envoyer par e-mail" type="submit" class="main"}
						{if $invoice->isCredit()}
							{button shape="check" name="mark_sent" label="Marquer comme envoyé" type="submit"}
						{else}
							{button shape="check" name="mark_sent" label="Marquer comme envoyée" type="submit"}
						{/if}
					{/if}
				</p>
			</div>
		{elseif $invoice.status === $invoice::STATUS_AWAITING_PAYMENT}
			<div class="alert block">
				<h3>Statut&nbsp;: en attente de paiement</h3>
				<p>Envoyée le {$invoice.sent_date|date_short}</p>
				{*<p>{linkbutton shape="plus" label="Saisir un paiement" href="payment.php?id=%s"|args:$invoice.id target="_dialog"}</p>*}
				<p>
					{button shape="check" name="mark_paid" label="Marquer comme payée" type="submit"}
					{button shape="delete" name="cancel" label="Annuler" type="submit"}
				</p>
			</div>
		{elseif $invoice.status === $invoice::STATUS_AWAITING_REFUND}
			<div class="alert block">
				<h3>Statut&nbsp;: en attente de remboursement</h3>
				{*<p>{linkbutton shape="plus" label="Saisir un remboursement" href="refund.php?id=%s"|args:$invoice.id target="_dialog"}</p>*}
				<p>
					{button shape="check" name="mark_refunded" label="Marquer comme remboursé" type="submit"}
				</p>
			</div>
		{/if}
	{/if}
{/if}

{if $invoice.sent_date}
<p class="actions">
	{button shape="mail" name="send_email" label="Renvoyer par e-mail" type="submit"}
</p>
{/if}

{include file="./_details.tpl"}

{if $invoice->canEdit()}
	<p class="actions">
		{linkbutton shape="plus" label="Ajouter une ligne" href="line.php?id_invoice=%d"|args:$invoice.id target="_dialog"}
	</p>
{/if}

{if $export.lines}
	{include file="./_lines.tpl"}
{else}
	<p class="alert block">
		Aucune ligne dans ce document.<br />
	</p>
{/if}

{csrf_field key=$csrf_key}
</form>

{include file="./_payments.tpl"}

{include file="_foot.tpl"}