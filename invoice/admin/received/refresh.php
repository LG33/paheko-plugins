<?php

namespace Paheko\Plugin\Invoice;

use Paheko\Utils;
use Paheko\Users\Session;
use Paheko\UserException;

use Paheko\Plugin\Invoice\Entities\ReceivedInvoice;

use const Paheko\PLUGIN_ROOT;

require __DIR__ . '/../_inc.php';

Session::getInstance()->requireAccess(Session::SECTION_ACCOUNTING, Session::ACCESS_WRITE);

$p = Provider::get();

if (!$p) {
	throw new UserException('Aucune plateforme configurée');
}

$p->refresh();

Utils::redirect('./?msg=SYNCED');
