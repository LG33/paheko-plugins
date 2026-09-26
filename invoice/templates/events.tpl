{include file="_head.tpl" title="Événements" current="plugin_invoice"}

{if $list->count()}
	{include file="common/dynamic_list_head.tpl"}
	{foreach from=$list->iterate() item="row"}
		<tr>
			<td>{$row.provider_name}</td>
			<td>{$row.provider_id}</td>
			<td>{$row.created|date:'d/m/Y H:i:s'}</td>
			<td>{$row.code}</td>
			<td>{$row.description}</td>
			<td></td>
		</tr>
	{/foreach}
	</tbody>
	</table>
	{$list->getHTMLPagination()|raw}
{else}
	<p class="alert block">Il n'y a aucun événement.</p>
{/if}

{include file="_foot.tpl"}