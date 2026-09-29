<?php

namespace Paheko\Plugin\PIM\Entities;

use Paheko\DB;
use Paheko\Entity;

use Paheko\Plugin\PIM\Events;

class Event_Category extends Entity
{
	const TABLE = 'plugin_pim_events_categories';

	protected ?int $id = null;
	protected int $id_user;
	protected string $title;
	protected int $default_reminder = 0;
	protected ?int $color;
	protected bool $is_default = false;

	public function importForm(?array $source = null)
	{
		$source ??= $_POST;

		unset($source['id_user']);

		return parent::importForm($source);
	}

	protected function beforeSelfCheck(): void
	{
		if (!isset($this->color)) {
			$this->set('color', Events::getUniqueColor($this->title));
		}
	}

	protected function beforeDelete(): void
	{
		$db = DB::getInstance();

		$default = $db->firstColumn('SELECT id FROM plugin_pim_events_categories WHERE id_user = ? ORDER BY is_default DESC LIMIT 1;', $this->id_user);
		$db->exec(sprintf('UPDATE plugin_pim_events SET id_category = %d WHERE id_category = %d AND id_user = %d;',
			$default,
			$this->id(),
			$this->id_user
		));
	}
}
