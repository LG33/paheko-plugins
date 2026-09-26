<?php

namespace Paheko\Plugin\Invoice;

use Paheko\UserException;
use Paheko\Utils;
use Paheko\Users\Session;

use KD2\Form;

use const Paheko\PLUGIN_ROOT;

Session::getInstance()->requireAccess(Session::SECTION_ACCOUNTING, Session::ACCESS_WRITE);

require __DIR__ . '/../_inc.php';

$invoice = ReceivedInvoices::get(intval($_GET['id'] ?? 0));

if (!$invoice) {
	throw new UserException('Unknown invoice ID');
}

if (!$invoice->canReject()) {
	throw new UserException('Cannot reject invoice');
}

$csrf_key = 'reject_invoice';

$form->runIf('reject', function () use ($invoice) {
	$invoice->reject(Form::getPostString('reason'));
}, $csrf_key, '!p/invoice/received/details.php?id=' . $invoice->id());

$reasons = Invoices::getRejectReasons();

$tpl->assign(compact('invoice', 'csrf_key', 'reasons'));

$tpl->display(PLUGIN_ROOT . '/templates/received/reject.tpl');
