<?php

namespace Paheko\Plugin\Caisse\Entities;

use Paheko\DB;
use Paheko\UserException;

use Paheko\Plugin\Caisse\POS;
use Paheko\Plugin\Caisse\Products;
use Paheko\Plugin\Caisse\Tabs;
use Paheko\Entity;
use Paheko\Utils;
use Paheko\ValidationException;

use Paheko\Services\Services_User;

class TabItem extends Entity
{
	const TABLE = POS::TABLES_PREFIX . 'tabs_items';

	protected ?int $id;
	protected int $tab;
	protected \DateTime $added;
	protected ?int $product = null;
	protected int $qty;
	protected int $price;
	protected ?int $weight = null;
	protected int $total;
	protected string $name;
	protected string $category_name;
	protected ?string $description = null;
	protected ?string $account = null;
	protected int $type;
	protected int $pricing = self::PRICING_QTY;

	protected ?int $id_fee = null;
	protected ?int $id_subscription = null;

	/**
	 * This is for when we have an item and children items, ie. an annual subscription
	 * bringing a mandatory federal fee
	 */
	protected ?int $id_parent_item = null;

	/**
	 * Used for payoff/credit payments, to link item with method
	 */
	protected ?int $id_method = null;

	protected ?Product $_product = null;

	const TYPE_PRODUCT = 0;
	const TYPE_PAYOFF = 1;
	const TYPE_CREDIT = 2;

	const PRICING_QTY = 0;
	const PRICING_QTY_WEIGHT = 1;
	const PRICING_SINGLE = 2;

	public function selfCheck(): void
	{
		$this->assert(in_array($this->type, [self::TYPE_PRODUCT, self::TYPE_PAYOFF, self::TYPE_CREDIT], true));
		$this->assert(in_array($this->pricing, [self::PRICING_QTY, self::PRICING_QTY_WEIGHT, self::PRICING_SINGLE], true));

		if ($this->type === self::TYPE_CREDIT || $this->type === self::TYPE_PAYOFF) {
			$this->assert(!is_null($this->id_method));
		}
	}

	public function validateSubscription(Tab $tab): void
	{
		if (!$this->id_fee) {
			return;
		}

		if (!$tab->user_id) {
			throw new UserException('Aucun membre n\'a été sélectionné pour la note, hors une inscription est associée à un produit, et nécessite donc de lier la note à un membre.');
		}

		$su = Services_User::createFromFee($this->id_fee, $tab->user_id, $this->total, true, $this->qty);
		$su->selfCheck();
	}

	public function validatePayoff(Tab $tab): void
	{
		if ($this->type !== self::TYPE_PAYOFF) {
			return;
		}

		// We allow for anonymous debts and payoffs, in that case don't allow to refund more than the global anonymous balance
		if (!$tab->user_id) {
			$amount = Tabs::getGlobalAnonymousDebtBalance();
		}
		// Get amount for this user
		else {
			$amount = $tab->getUserDebt($this->id_method);
		}

		// get due amount without this item
		if ($this->exists() && $this->isModified('price')) {
			$amount -= $this->getModifiedProperty('price');
		}
		elseif ($this->exists()) {
			$amount -= $this->price;
		}

		if ($this->price > abs($amount)) {
			throw new UserException(sprintf('Le paiement d\'ardoise (%s) est supérieur à l\'ardoise dûe (%s)', Utils::money_format($this->price), Utils::money_format(abs($amount))));
		}
	}

	protected function beforeSelfCheck(): void
	{
		if (!$this->exists()
			|| $this->isModified('qty')
			|| $this->isModified('price')
			|| $this->isModified('weight')) {
			$this->recaculateTotal();
		}
	}

	public function product(): ?Product
	{
		if (null === $this->_product && null !== $this->product) {
			$this->_product = Products::get($this->product);
		}

		return $this->_product;
	}

	public function recaculateTotal(): void
	{
		$total = $this->qty * $this->price;

		if ($this->pricing === self::PRICING_QTY_WEIGHT) {
			// Cents * grams = Centsgrams / 1000 = cents/kg
			$total = intval(($total * $this->weight) / 1000);
		}

		$this->set('total', $total);
	}

	public function canChangeQty(): bool
	{
		return $this->pricing !== self::PRICING_SINGLE;
	}
}
