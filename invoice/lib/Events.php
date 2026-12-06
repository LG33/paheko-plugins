<?php

namespace Paheko\Plugin\Invoice;

use Paheko\DynamicList;
use Paheko\Plugin\Invoice\Entities\Event;

class Events
{
	static public function getList(?int $id_invoice = null, ?int $id_received_invoice = null): DynamicList
	{
		$columns = [
			'id' => [],
			'created' => [
				'label' => 'Date',
			],
			'description' => [
				'label' => 'Message',
			],
			'code' => [
				'label' => 'Code',
			],
			'provider_name' => [
				'label' => 'Plateforme',
			],
			'provider_id' => [
				'label' => 'Numéro événement',
			],
		];

		$tables = Event::TABLE;
		$params = [];

		if ($id_invoice) {
			$conditions = 'id_invoice = :id';
			$params['id'] = $id_invoice;
		}
		else {
			$conditions = 'id_received_invoice = :id';
			$params['id'] = $id_received_invoice;
		}

		$list = new DynamicList($columns, $tables, $conditions);
		$list->setParameters($params);
		$list->orderBy('created', true);

		return $list;
	}
}
