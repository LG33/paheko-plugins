<?php

namespace Paheko\Plugin\Invoice;

use Paheko\UserException;
use Paheko\Utils;
use Paheko\Users\Session;

use Paheko\Plugin\Invoice\Entities\Client;

use KD2\Form;

use const Paheko\PLUGIN_ROOT;

Session::getInstance()->requireAccess(Session::SECTION_ACCOUNTING, Session::ACCESS_WRITE);

require __DIR__ . '/../_inc.php';

if ($id = Form::getQueryInt('id')) {
	$client = Clients::get($id);

	if (!$client) {
		throw new UserException('Unknown client ID');
	}

	$title = 'Modifier un client';
}
else {
	$client = new Client;
	$client->created = new \DateTime;
	$title = 'Nouveau client';

	if ($user = Form::getQueryArray('from_user')) {
		$client->set('id_user', (int) key($user));
		$client->reloadUserData();
	}
}

$disabled = isset($client->id_user);
$csrf_key = 'edit_client';

if ($type = Form::getQueryInt('type')) {
	$back_url = '!p/invoice/edit.php?type=' . $type;
}
else {
	$back_url = '!p/invoice/clients/';
}

$form->runIf('save', function () use ($client) {
	$client->importForm();
	$client->save();
}, $csrf_key, $back_url);

$tpl->assign(compact('client', 'title', 'csrf_key', 'disabled'));

$tpl->display(PLUGIN_ROOT . '/templates/clients/edit.tpl');
