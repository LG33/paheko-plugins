<?php

namespace Paheko\Plugin\Invoice\API\Providers;

use Paheko\Plugin\Invoice\Entities\Invoice;
use Paheko\Entities\Plugin;

abstract class AbstractProvider
{
	protected Plugin $plugin;

	abstract public function __construct(Plugin $plugin);
	abstract public function logout(): void;

	abstract public function send(Invoice $invoice): \stdClass;
	abstract public function refresh(): void;
	abstract public function refreshInvoiceEvents(string $id): void;
	abstract public function reject(string $id, string $code): void;
}
