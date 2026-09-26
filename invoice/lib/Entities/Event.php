<?php

namespace Paheko\Plugin\Invoice\Entities;

use Paheko\Entity;

use stdClass;
use DateTime;

class Event extends Entity
{
	const TABLE = 'plugin_invoice_events';

	protected ?int $id = null;
	protected string $provider_name;
	protected string $provider_id;
	protected string $provider_invoice_id;
	protected DateTime $created;
	protected string $code;
	protected ?string $description;
	protected stdClass $data;
}
