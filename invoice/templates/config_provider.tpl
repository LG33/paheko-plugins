{include file="_head.tpl" title="Connexion à SuperPDP" current="plugin_invoice"}

{include file="./_config_nav.tpl" current="provider"}

{form_errors}


<form method="post" action="">

<div class="help block">
	<p>La connexion à SuperPDP permet de recevoir et transmettre des factures électroniques via cette plateforme agréée.</p>
	<p>{linkbutton shape="help" label="Aide sur la facturation électronique" href=$url_help target="_dialog"}</p>
</div>

{if $plugin_config.superpdp_client_id}
	<p class="confirm block">Vous êtes connecté à SuperPDP.</p>

	<p class="submit">
		{button type="submit" name="logout" label="Déconnexion" shape="delete"}
		{csrf_field key=$csrf_key}
	</p>
{else}
	<div class="help block">
		<p>Pour renseigner ces informations, rendez-vous sur <a href="https://www.superpdp.tech/app/applications/create" target="_blank">SuperPDP</a> et allez dans <em>«&nbsp;Applications&nbsp;»</em>, puis <em>«&nbsp;Nouvelle application&nbsp;»</em> et indiquez les informations suivantes&nbsp;:</p>
		<ul>
			<li><strong>Entreprise</strong>&nbsp;: sélectionnez la structure à utiliser</li>
			<li><strong>URLs de redirection</strong>&nbsp;: laisser vide</li>
			<li><strong>Format préféré de conversion AFNOR</strong>&nbsp;: Factur-X</li>
			<li><strong>Type d'application</strong>&nbsp;: confidentielle</li>
		</ul>
		<p>Validez et recopiez enfin l'identifiant et le secret ci-dessous.</p>
	</div>
	<fieldset>
		<legend>Connexion à SuperPDP</legend>
		<dl>
			{input type="text" name="client_id" label="Identifiant (client_id)" required=true}
			{input type="password" name="client_secret" label="Secret (client_secret)" required=true}
		</dl>
	</fieldset>

	<p class="submit">
		{button type="submit" name="save" label="Enregistrer" shape="right" class="main"}
		{csrf_field key=$csrf_key}
	</p>
{/if}

</form>

{include file="_foot.tpl"}
