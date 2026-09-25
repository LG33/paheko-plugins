<nav class="tabs">
	<aside>
	{if $session->canAccess($session::SECTION_ACCOUNTING, $session::ACCESS_WRITE)}
		{if $current === 'clients' && isset($client->key)}
			{linkbutton shape="edit" href="edit.php?id=%s"|args:$client.id label="Modifier"}
			{linkbutton shape="delete" href="delete.php?key=%d"|args:$client.id label="Supprimer"}
		{elseif $current === 'clients'}
			{linkbutton href="edit.php" label="Créer un client" shape="plus"}
		{else}
			{if $current === 'all' || $current === 'quotes'}
				{linkbutton href="edit.php?type=231" label="Créer un devis" shape="plus"}
			{/if}
			{if $current === 'all' || $current === 'invoices'}
				{linkbutton href="edit.php?type=380" label="Créer une facture" shape="plus"}
			{/if}
			{if $current === 'received'}
				{if $provider_name}
					{linkbutton href="refresh.php" label="Synchroniser les factures" shape="reload"}
				{/if}
				{linkbutton href="upload.php" label="Importer" shape="upload" target="_dialog"}
			{/if}
			{if $session->canAccess($session::SECTION_CONFIG, $session::ACCESS_ADMIN)}
				{linkbutton href="!p/invoice/config.php" label="Configuration" shape="settings"}
			{/if}
		{/if}
	{/if}
	</aside>

	<ul>
		{tabitem selected=$current name="all" href="!p/invoice/" label="Tous les documents"}
		{tabitem selected=$current name="invoices" href="!p/invoice/?type=380" label="Factures"}
		{tabitem selected=$current name="quotes" href="!p/invoice/?type=231" label="Devis"}
		{tabitem selected=$current name="credits" href="!p/invoice/?type=381" label="Avoirs"}
		<li{if $current === 'received'} class="current"{/if}><a href="{"!p/invoice/received/"|local_url}">Reçues{if $received_count} <span style="display: inline-block; padding: .1em .4em; background: #ffc; color: #000; border-radius: .5em; font-size: .8em; font-weight: normal; border: 1px solid #ccc; line-height: 1em">{$received_count}</span>{/if}</a></li>
		{tabitem selected=$current name="clients" href="!p/invoice/clients/" label="Clients"}
	</ul>
</nav>

{if $current === 'invoices' || $current === 'quotes' || $current === 'credits' || $current === 'received'}
	<nav class="actions">
		<div class="filter">
			<strong>Filtrer&nbsp;:</strong>
			<ul>
				{foreach from=$statuses item="s"}
					<li{if $s.status == $status} aria-selected="true" class="selected"{/if}>
						<a href="{"?type=%d&status=%s"|args:$type:$s.status}">{tag status=$s.color label=$s.label}</a>
					</li>
				{/foreach}
			</ul>
		</div>
	</nav>
{/if}
