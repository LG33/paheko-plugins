<?php

namespace Paheko\Plugin\Invoice;

use Paheko\Users\Session;

use Paheko\Plugin\Invoice\API\Providers\SuperPDP;

use KD2\Form;

use const Paheko\{
	HELP_PATTERN_URL,
	PLUGIN_ROOT
};

Session::getInstance()->requireAccess(Session::SECTION_CONFIG, Session::ACCESS_ADMIN);

require __DIR__ . '/_inc.php';

$csrf_key = 'invoice_config_provider';

$provider = new SuperPDP($plugin);

$form->runIf('save', function () use ($provider) {
	$provider->setClient(Form::getPostString('client_id'), Form::getPostString('client_secret'));
}, $csrf_key, './config_provider.php');

$form->runIf('logout', function () use ($provider) {
	$provider->logout();
}, $csrf_key, './config_provider.php');

$url_help = sprintf(HELP_PATTERN_URL, 'facturation-electronique');

$tpl->assign(compact('csrf_key', 'url_help'));

$tpl->display(PLUGIN_ROOT . '/templates/config_provider.tpl');
