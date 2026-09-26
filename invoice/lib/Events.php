<?php

namespace Paheko\Plugin\Invoice;

use Paheko\DynamicList;
use Paheko\Plugin\Invoice\Entities\Event;

class Events
{
	static public function getList(string $provider_name, string $provider_invoice_id): DynamicList
	{
		$columns = [
			'id' => [],
			'provider_name' => [
				'label' => 'Plateforme',
			],
			'provider_id' => [
				'label' => 'Numéro événement',
			],
			'created' => [
				'label' => 'Date',
			],
			'code' => [
				'label' => 'Code',
			],
			'description' => [
				'label' => 'Message',
			],
		];

		$tables = Event::TABLE;
		$conditions = 'provider_name = :name AND provider_invoice_id = :id';

		$list = new DynamicList($columns, $tables, $conditions);
		$list->setParameter('name', $provider_name);
		$list->setParameter('id', $provider_invoice_id);
		$list->orderBy('created', true);

		return $list;
	}
}
