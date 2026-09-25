<?php

namespace Paheko\Plugin\Invoice;

use Paheko\Entities\Plugin;

use Paheko\Plugin\Invoice\API\Providers\AbstractProvider;
use Paheko\Plugin\Invoice\API\Providers\SuperPDP;

class Providers
{
	static public function getName(Plugin $plugin): ?string
	{
		return $plugin->getConfig('superpdp_client_id') ? 'superpdp' : null;
	}

	static public function get(Plugin $plugin): ?AbstractProvider
	{
		static $provider = null;

		if (null === $provider && $plugin->getConfig('superpdp_client_id')) {
			$provider = new SuperPDP($plugin);
		}

		return $provider;
	}
}
