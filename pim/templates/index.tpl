{include file="_head.tpl"
	title="Agenda"
	current="plugin_pim"
	hide_title=true
	plugin_css=['calendar.css']
	upload_here_url=$upload_url
	layout="calendar"}

<nav class="tabs">
	<aside class="months">
		{linkbutton label=$prev_year shape="left" href="?y=%d&m=%d"|args:$prev_year:$month class="year"}
		{linkbutton label=$prev|strftime:'%B' shape="left" href=$prev|strftime:'?y=%Y&m=%m' class="month"}
		{linkbutton label=$date|strftime:"%B %Y" href="./" class="current" title="Retourner à aujourd'hui"}
		{linkbutton label=$next|strftime:'%B' shape="right" href=$next|strftime:'?y=%Y&m=%m' class="right month"}
		{linkbutton label=$next_year shape="right" href="?y=%d&m=%d"|args:$next_year:$month class="right year"}
		{linkbutton shape="plus" label="Nouvel événement" href="edit.php" target="_dialog"}
	</aside>
	<ul>
		<li class="current"><a href="./">Agenda</a></li>
		<li><a href="contacts/">Contacts</a></li>
		<li><a href="config/">Configuration</a></li>
	</ul>
</nav>

{if $is_new}
<div class="alert block">
	<h3>Bienvenue dans votre agenda !</h3>
	<p>Cet agenda n'est visible <strong>que par vous-même</strong>, personne d'autre dans l'association n'y a accès.</p>
	<p>Il n'est pas encore possible de créer un agenda partagé.</p>
</div>
{/if}

{calendar navigation=false days=$days date=$date observance=true}

<script type="text/javascript" src="calendar.js"></script>

{include file="_foot.tpl"}
