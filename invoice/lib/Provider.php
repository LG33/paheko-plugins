<?php

namespace Paheko\Plugin\Invoice;

use Paheko\Entities\Plugin;

use Paheko\Plugin\Invoice\API\Providers\AbstractProvider;
use Paheko\Plugin\Invoice\API\Providers\SuperPDP;

class Provider
{
	static protected ?AbstractProvider $provider = null;

	static public function set(Plugin $plugin): void
	{
		if ($plugin->getConfig('superpdp_client_id')) {
			self::$provider = new SuperPDP($plugin);
		}
	}

	static public function name(): ?string
	{
		$p = self::$provider;
		return $p ? $p::NAME : null;
	}

	static public function get(): ?AbstractProvider
	{
		return self::$provider;
	}
}
