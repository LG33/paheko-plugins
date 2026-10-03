<?php

namespace Paheko\Plugin\Invoice;

use Paheko\Utils;

use KD2\Form;

use const Paheko\PLUGIN_ROOT;

require __DIR__ . '/_inc.php';

$id = Form::getQueryInt('id');
$id_received = Form::getQueryInt('id_received');

if ($id) {
	$invoice = Invoices::get($id);
}
else {
	$invoice = ReceivedInvoices::get($id_received);
}

if (!$invoice) {
	throw new UserException('Facture introuvable', 404);
}

$csrf_key = 'events_' . $invoice->id;

$form->runIf('refresh', function () use ($invoice, $id, $id_received) {
	$invoice->refreshEvents();
	Utils::redirectSelf(sprintf('?id=%s&id_received=%d&msg=SYNCED', $id, $id_received));
}, $csrf_key);

$list = Events::getList($id, $id_received);

$tpl->assign(compact('list', 'id', 'id_received', 'invoice', 'csrf_key'));

$tpl->display(PLUGIN_ROOT . '/templates/events.tpl');
