{include file="_head.tpl" title="Événements" current="plugin_invoice"}

<form method="post" action="">

{csrf_field key=$csrf_key}

{if $provider_name}
	<p class="actions">
		{button name="refresh" label="Rafraîchir les événements" shape="reload" type="submit"}
	</p>
{/if}

{form_errors}

{if $_GET.msg === 'SYNCED'}
	<p class="confirm block">La sychronisation a été effectuée.</p>
{/if}

{if $list->count()}
	{include file="common/dynamic_list_head.tpl"}
	{foreach from=$list->iterate() item="row"}
		<tr>
			<td>{$row.created|date:'d/m/Y H:i:s'}</td>
			<td>{$row.description}</td>
			<td>{$row.code}</td>
			<td>{$row.provider_name}</td>
			<td>{$row.provider_id}</td>
			<td></td>
		</tr>
	{/foreach}
	</tbody>
	</table>
	{$list->getHTMLPagination()|raw}
{else}
	<p class="alert block">Il n'y a aucun événement.</p>
{/if}

</form>

{include file="_foot.tpl"}