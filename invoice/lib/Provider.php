<?php

namespace Paheko\Plugin\Invoice;

use Paheko\Entities\Plugin;

use Paheko\Plugin\Invoice\API\Providers\AbstractProvider;
use Paheko\Plugin\Invoice\API\Providers\SuperPDP;

class Provider
{
	static protected ?AbstractProvider $provider = null;
	static protected ?string $name = null;
	static protected ?Plugin $plugin = null;

	static public function set(Plugin $plugin): void
	{
		self::$plugin = $plugin;

		if ($plugin->getConfig('superpdp_access_token')) {
			self::$name = SuperPDP::NAME;
		}
	}

	static public function name(): ?string
	{
		return self::$name;
	}

	static public function get(): ?AbstractProvider
	{
		if (self::$plugin->getConfig('superpdp_access_token')) {
			self::$provider ??= new SuperPDP(self::$plugin);
		}

		return self::$provider;
	}
}
