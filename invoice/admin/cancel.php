<?php

namespace Paheko\Plugin\Invoice;

use Paheko\UserException;
use Paheko\Utils;
use Paheko\Users\Session;

use Paheko\Plugin\Invoice\Entities\Invoice;

use const Paheko\PLUGIN_ROOT;

Session::getInstance()->requireAccess(Session::SECTION_ACCOUNTING, Session::ACCESS_WRITE);

require __DIR__ . '/_inc.php';

$invoice = Invoices::get(intval($_GET['id'] ?? 0));

if (!$invoice) {
	throw new UserException('Unknown invoice ID');
}

if (!$invoice->canCancel()) {
	throw new UserException('Cannot cancel invoice');
}

$csrf_key = 'cancel_invoice_' . $invoice->id();

$form->runIf('delete', function () use ($invoice) {
	$new = $invoice->cancel();

	if ($new) {
		$args = 'msg=CREDIT&id=' . $new->id();
	}
	else {
		$args = 'id=' . $invoice->id();
	}

	Utils::redirectParent('!p/invoice/details.php?' . $args);
}, $csrf_key);

$details = null;

if ($invoice->isQuote()) {
	$question = 'Annuler le devis ?';
	$details = 'Il ne sera plus possible de transformer le devis en facture.';
}
elseif ($invoice->isCredit()) {
	$question = 'Annuler l\'avoir ?';
}
else {
	$question = 'Annuler la facture ?';

	if (!$invoice->isDraft()) {
		$details = 'Un avoir sera automatiquement créé.';
	}
}

$tpl->assign(compact('invoice', 'csrf_key', 'question', 'details'));

$tpl->display(PLUGIN_ROOT . '/templates/cancel.tpl');
