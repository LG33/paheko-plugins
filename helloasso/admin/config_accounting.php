<?php

namespace Paheko;

use Paheko\Plugin\HelloAsso\HelloAsso;

require_once __DIR__ . '/_inc.php';

$session->requireAccess($session::SECTION_CONFIG, $session::ACCESS_ADMIN);

$csrf_key = 'hello_config_acc';
$ha = HelloAsso::getInstance();

$form->runIf('save', function () use ($ha) {
	$data = [
		'bank_account_code'          => null,
		'provider_account_code'      => null,
		'donation_account_code'      => null,
		'payment_account_code'       => null,
		'cheque_account_code'        => null,
		'cash_account_code'          => null,
		'bank_transfer_account_code' => null,
	];

	if (!empty($_POST['enabled'])) {
		foreach ($data as $key => &$value) {
			$value = $_POST[$key] ?? null;
		}
		unset($value);
	}

	$ha->saveConfig($data);
}, $csrf_key, './config.php?msg=SAVED');

$plugin_config = $ha->getConfig();

$bank_account = !empty($plugin_config->bank_account_code) ? [$plugin_config->bank_account_code => $plugin_config->bank_account_code] : null;
$provider_account = !empty($plugin_config->provider_account_code) ? [$plugin_config->provider_account_code => $plugin_config->provider_account_code] : null;
$donation_account = !empty($plugin_config->donation_account_code) ? [$plugin_config->donation_account_code => $plugin_config->donation_account_code] : null;
$payment_account = !empty($plugin_config->payment_account_code) ? [$plugin_config->payment_account_code => $plugin_config->payment_account_code] : null;
$cheque_account = !empty($plugin_config->cheque_account_code) ? [$plugin_config->cheque_account_code => $plugin_config->cheque_account_code] : null;
$cash_account = !empty($plugin_config->cash_account_code) ? [$plugin_config->cash_account_code => $plugin_config->cash_account_code] : null;
$bank_transfer_account = !empty($plugin_config->bank_transfer_account_code) ? [$plugin_config->bank_transfer_account_code => $plugin_config->bank_transfer_account_code] : null;

$tpl->assign(compact(
	'csrf_key',
	'plugin_config',
	'bank_account',
	'provider_account',
	'donation_account',
	'payment_account',
	'cheque_account',
	'cash_account',
	'bank_transfer_account'
));

$tpl->display(PLUGIN_ROOT . '/templates/config_accounting.tpl');
