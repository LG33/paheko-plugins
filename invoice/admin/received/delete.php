<?php

namespace Paheko\Plugin\Invoice;

use Paheko\UserException;
use Paheko\Utils;
use Paheko\Users\Session;

use const Paheko\PLUGIN_ROOT;

Session::getInstance()->requireAccess(Session::SECTION_ACCOUNTING, Session::ACCESS_WRITE);

require __DIR__ . '/../_inc.php';

$invoice = ReceivedInvoices::get(intval($_GET['id'] ?? 0));

if (!$invoice) {
	throw new UserException('Unknown invoice ID');
}

if (!$invoice->canDelete()) {
	throw new UserException('Cannot delete invoice from platform');
}

$csrf_key = 'delete_invoice';

$form->runIf('delete', function () use ($invoice) {
	$invoice->delete();
	Utils::redirectParent('!p/invoice/received/');
}, $csrf_key);

$tpl->assign(compact('invoice', 'csrf_key'));

$tpl->display(PLUGIN_ROOT . '/templates/received/delete.tpl');
