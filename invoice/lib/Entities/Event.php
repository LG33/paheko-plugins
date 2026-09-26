<?php

namespace Paheko\Plugin\Invoice\Entities;

use Paheko\Entity;

use stdClass;
use DateTime;

class Event extends Entity
{
	const TABLE = 'plugin_invoice_events';

	protected ?int $id = null;
	protected ?int $id_invoice = null;
	protected ?int $id_received_invoice = null;
	protected DateTime $created;
	protected ?string $provider_name;
	protected ?string $provider_id;
	protected ?string $provider_invoice_id;
	protected ?string $code;
	protected ?string $description;
	protected ?stdClass $data;
}
