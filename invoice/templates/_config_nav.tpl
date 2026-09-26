
<nav class="tabs">
	<ul>
		{tabitem selected=$current name="index" href="./" label="Factures"}
		{tabitem selected=$current name="config" href="config.php" label="Configuration"}
		{if $dev_mode}
		{tabitem selected=$current name="provider" href="config_provider.php" label="Facturation électronique"}
		{/if}
	</ul>
</nav>