<?php

namespace Paheko\Plugin\Invoice;

use Paheko\Template;

use Paheko\Plugin\Invoice\Entities\Client;
use Paheko\Plugin\Invoice\Entities\Line;
use Paheko\Plugin\Invoice\ReceivedInvoices;

if ($plugin->needUpgrade()) {
	$plugin->upgrade();
}

$tpl = Template::getInstance();

$plugin_config = $plugin->getConfig() ?? (object) [
	'exemption_code' => Invoices::DEFAULT_VAT_EXEMPTION,
];

$tpl->register_modifier('get_unit_label', fn($code) => Line::UNITS[$code] ?? $code);
$tpl->register_modifier('format_vat_rate', fn($rate) => str_replace('.', ',', $rate) . ' %');
$tpl->register_modifier('get_contact_scheme_label', fn($scheme) => Client::SCHEMES[$scheme] ?? 'Numéro');

$tpl->assign('received_count', ReceivedInvoices::countNew());

$dev_mode = defined('Paheko\Plugin\Invoice\DEV_MODE') && constant('Paheko\Plugin\Invoice\DEV_MODE');
$tpl->assign(compact('plugin_config', 'dev_mode'));

Provider::set($plugin);

$tpl->assign('provider_name', Provider::name());
