<?php

namespace Paheko\Plugin\HelloAsso\Entities;

use Paheko\DB;
use Paheko\Entity;
use Paheko\ValidationException;

use DateTime;

class Payment extends Entity
{
	const TABLE = 'plugin_helloasso_payments';

	protected int $id;
	protected int $id_order;
	protected int $id_form;
	protected ?int $id_user;
	protected int $amount;
	protected ?string $method;
	protected string $state;
	protected ?\DateTime $transfer_date;
	protected \DateTime $date;
	protected ?string $receipt_url;
	protected string $raw_data;

	const STATES = [
		'Pending'               => 'À venir',
		'Authorized'            => 'Autorisé',
		'Refused'               => 'Refusé',
		'Unknown'               => 'Inconnu',
		'Registered'            => 'Enregistré',
		'Error'                 => 'Erreur',
		'Refunded'              => 'Remboursé',
		'Abandoned'             => 'Abandonné',
		'Refunding'             => 'En cours de remboursement',
		'Canceled'              => 'Annulé',
		'Contested'             => 'Contesté',
		'WaitingBankValidation' => 'Attente de validation de la banque',
		'WaitingBankWithdraw'   => 'Attente retrait de la banque',
	];

	const METHOD_CHEQUE = 'Chèque';
	const METHOD_CASH = 'Espèces';
	const METHOD_TRANSFER = 'Virement';

	const METHODS = [
		'None'         => 'Aucun',
		'Card'         => 'Carte',
		'Sepa'         => 'Prélèvement',
		'Check'        => self::METHOD_CHEQUE,
		'Cash'         => self::METHOD_CASH,
		'BankTransfer' => self::METHOD_TRANSFER,
		'Other'        => 'Autre',
	];

	const PAID_STATES = [
		'Authorized', // Card payments
		'Registered', // Manual payments
	];

	const CASH_OUT_OK = 'CashedOut';

	const PAYER_FIELDS = [
		'firstName'   => 'Prénom',
		'lastName'    => 'Nom',
		'company'     => 'Organisme',
		'email'       => 'Adresse E-Mail',
		'address'     => 'Adresse postale',
		'zipCode'     => 'Code postal',
		'city'        => 'Ville',
		'country'     => 'Pays',
		'dateOfBirth' => 'Date de naissance',
	];

	static public function getPayerName(\stdClass $payer)
	{
		$names = [!empty($payer->company) ? $payer->company . ' — ' : null, $payer->firstName ?? null, $payer->lastName ?? null];
		$names = array_filter($names);

		$names = implode(' ', $names);

		if (!empty($payer->city)) {
			$names .= sprintf(' (%s)', $payer->city);
		}

		return $names;
	}

	static public function getPayerInfos(\stdClass $payer, ?DateTime $payment_date = null)
	{
		$data = [];

		foreach (self::PAYER_FIELDS as $key => $name) {
			if (!isset($payer->$key)) {
				continue;
			}

			$value = $payer->$key;

			if ($key === 'dateOfBirth') {
				$value = new \DateTime($value);

				// In some cases, helloasso fills the dateOfBirth with the date of the payment
				if (null !== $payment_date
					&& $value->format('Ymd') === $payment_date->format('Ymd')) {
					continue;
				}
			}

			$data[$name] = $value;
		}

		return $data;
	}
}
