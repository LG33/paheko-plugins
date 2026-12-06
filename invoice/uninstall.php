<?php

namespace Paheko\Plugin\Invoice;

use Paheko\DB;

$db = DB::getInstance();

$db->exec('
	DROP TABLE IF EXISTS plugin_invoice_events;
	DROP TABLE IF EXISTS plugin_invoice_lines;
	DROP TABLE IF EXISTS plugin_invoice_payments;
	DROP TABLE IF EXISTS plugin_invoice_invoices;
	DROP TABLE IF EXISTS plugin_invoice_clients;
	DROP TABLE IF EXISTS plugin_invoice_received;
');