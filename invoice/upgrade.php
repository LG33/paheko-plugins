<?php

namespace Paheko;

use KD2\DB\EntityManager;

use Paheko\Plugin\Invoice\Entities\Invoice;

$db = DB::getInstance();

$old_version = $plugin->oldVersion();

if (version_compare($old_version, '0.1.1', '<')) {
	$db->exec('ALTER TABLE plugin_invoice_clients ADD COLUMN self_billing INTEGER NOT NULL DEFAULT 0;');
}

if (version_compare($old_version, '0.1.2', '<')) {
	$db->exec('ALTER TABLE plugin_invoice_clients ADD COLUMN electronic_address TEXT NULL;');
}

if (version_compare($old_version, '0.1.3', '<')) {
	$db->exec('ALTER TABLE plugin_invoice_clients ADD COLUMN id_user INTEGER NULL REFERENCES users (id) ON DELETE SET NULL;');
}

if (version_compare($old_version, '0.1.4', '<')) {
	$db->exec('ALTER TABLE plugin_invoice_clients ADD COLUMN e_invoicing INTEGER NOT NULL DEFAULT 0;
		UPDATE plugin_invoice_clients SET e_invoicing = 1 WHERE business_number IS NOT NULL AND country = \'FR\';');
}

if (version_compare($old_version, '0.1.5', '<')
	&& $db->firstColumn('SELECT 1 FROM sqlite_master WHERE name = \'plugin_invoice_invoices\' AND sql LIKE \'%contract_reference%\';')) {
	$db->exec('ALTER TABLE plugin_invoice_invoices RENAME COLUMN contract_reference TO purchase_order_reference');

	// Rename contract_reference field
	foreach ($db->iterate('SELECT id, content FROM plugin_invoice_invoices WHERE content IS NOT NULL;') as $row) {
		$content = json_decode($row->content);
		$content->purchase_order_reference = $content->contract_reference;
		unset($content->contract_reference);
		$content = json_encode($content);

		$db->update('plugin_invoice_invoices', compact('content'), 'id = ' . (int) $row->id);
	}
}

if (version_compare($old_version, '0.3.0', '<')) {
	if (!array_key_exists('chorus_buyer_ref', $db->getTableSchema('plugin_invoice_clients')['columns'])) {
		$db->exec('ALTER TABLE plugin_invoice_clients ADD COLUMN chorus_buyer_ref TEXT NULL;');
	}

	$db->exec('
	CREATE TABLE IF NOT EXISTS plugin_invoice_received (
		id INTEGER NOT NULL PRIMARY KEY,
		id_transaction INTEGER NULL REFERENCES acc_transactions (id) ON DELETE SET NULL,
		uuid TEXT NOT NULL,
		type INTEGER NOT NULL,
		status TEXT NOT NULL,
		number TEXT NOT NULL,
		total INTEGER NOT NULL,
		amount_due INTEGER NOT NULL,
		person_name TEXT NULL,
		person_id TEXT NULL,
		issue_date TEXT NOT NULL CHECK (issue_date = date(issue_date)),
		due_date TEXT NULL CHECK (due_date = date(due_date)),
		provider_name TEXT NULL,
		provider_id TEXT NULL,
		content TEXT NOT NULL,
		format TEXT NOT NULL
	);

	CREATE TABLE IF NOT EXISTS plugin_invoice_received_events (
		id INTEGER NOT NULL PRIMARY KEY,
		id_invoice INTEGER NOT NULL REFERENCES plugin_invoices_received (id) ON DELETE CASCADE,
		"datetime" DATETIME NOT NULL CHECK ("datetime" = datetime("datetime")),
		code TEXT NULL,
		description TEXT NULL,
		data TEXT NOT NULL
	);

	-- Mark invoices for re-generation
	UPDATE plugin_invoice_invoices SET content = NULL;
	');
}

if (version_compare($old_version, '0.3.1', '<')) {
	// Fix empty business_process_type for quotes
	$db->exec('
		UPDATE plugin_invoice_invoices SET content = json_set(
			json_set(content,
				\'$.process_control.business_process_type\',
				\'urn:fdc:peppol.eu:2017:poacc:billing:01:1.0\'),
			\'$.process_control.specification_identifier\',
			\'urn:cen.eu:en16931:2017#compliant#urn:fdc:peppol.eu:2017:poacc:billing:3.0\')
			WHERE content IS NOT NULL
				AND operation_type is NULL;
	');
}

if (version_compare($old_version, '0.3.2', '<')) {
	// Fix empty business_process_type for quotes
	$db->exec('
		ALTER TABLE plugin_invoice_invoices RENAME COLUMN date_created TO issue_date;
		ALTER TABLE plugin_invoice_invoices RENAME COLUMN date_expiry TO due_date;
		ALTER TABLE plugin_invoice_invoices RENAME COLUMN date_sent TO sent_date;
	');
}

if (version_compare($old_version, '0.3.3', '<')) {
	if (!array_key_exists('paid_total', $db->getTableSchema('plugin_invoice_invoices')['columns'])) {
		$db->exec('ALTER TABLE plugin_invoice_invoices ADD COLUMN paid_total INTEGER NOT NULL DEFAULT 0;');
	}
}

if (version_compare($old_version, '0.3.5', '<')) {
	if (!array_key_exists('reject_code', $db->getTableSchema('plugin_invoice_received')['columns'])) {
		$db->exec('ALTER TABLE plugin_invoice_received ADD COLUMN reject_code TEXT NULL;');
	}
}

if (version_compare($old_version, '0.3.6', '<')) {
	$db->exec('
		DROP TABLE IF EXISTS plugin_invoice_received_events;
		DROP TABLE IF EXISTS plugin_invoice_events;

		CREATE TABLE IF NOT EXISTS plugin_invoices_events (
			id INTEGER NOT NULL PRIMARY KEY,
			id_invoice INTEGER NULL REFERENCES plugin_invoice_invoices (id) ON DELETE CASCADE,
			id_received_invoice INTEGER NULL REFERENCES plugin_invoice_received (id) ON DELETE CASCADE,
			created DATETIME NOT NULL CHECK (created = datetime(created)),
			provider_name TEXT NULL,
			provider_id TEXT NULL,
			provider_invoice_id TEXT NULL,
			code TEXT NULL,
			description TEXT NULL,
			reason TEXT NULL,
			data TEXT NULL,
			CHECK (id_invoice IS NOT NULL OR id_received_invoice IS NOT NULL)
		);

		CREATE UNIQUE INDEX IF NOT EXISTS plugin_invoice_events_provider ON plugin_invoices_events(provider_name, provider_id);
		CREATE INDEX IF NOT EXISTS plugin_invoice_events_id_invoice ON plugin_invoices_events(id_invoice);
		CREATE INDEX IF NOT EXISTS plugin_invoice_events_id_received_invoice ON plugin_invoices_events(id_received_invoice);
	');
}
