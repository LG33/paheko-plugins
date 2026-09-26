<?php

namespace Paheko\Plugin\Invoice\Entities;

use Paheko\Config;
use Paheko\DB;
use Paheko\Plugins;
use Paheko\UserException;
use Paheko\Utils;

use Paheko\Files\Files;
use Paheko\Entities\Files\File;

use Paheko\Plugin\Invoice\InvoiceParser;
use Paheko\Plugin\Invoice\Provider;

use KD2\Office\Money;
use KD2\DB\Date;
use KD2\DB\EntityManager as EM;

use stdClass;
use DateTime;

class ReceivedInvoice extends AbstractInvoice
{
	const TABLE = 'plugin_invoice_received';

	protected ?int $id = null;
	protected ?int $id_transaction = null;
	protected string $uuid;
	protected int $type;
	protected string $status = self::STATUS_NEW;
	protected ?string $reject_code = null;
	protected string $number;
	protected int $total;
	protected ?int $amount_due = null;
	protected ?string $person_name = null;
	protected ?string $person_id = null;
	protected Date $due_date;
	protected ?Date $issue_date = null;
	protected ?string $provider_name = null;
	protected ?string $provider_id = null;
	/**
	 * EN16931 JSON representation of invoice data
	 */
	protected stdClass $content;
	protected string $format;

	protected ?File $_file;

	const STATUS_NEW = 'new';
	const STATUS_ACCEPTED = 'accepted';
	const STATUS_PARTIAL = 'partial';
	const STATUS_PAID = 'paid';
	const STATUS_REJECTED = 'rejected';

	const STATUSES = [
		self::STATUS_NEW => 'Nouveau',
		self::STATUS_ACCEPTED => 'Acceptée',
		self::STATUS_PARTIAL => 'Paiement partiel',
		self::STATUS_PAID => 'Réglée',
		self::STATUS_REJECTED => 'Refusée',
	];

	const STATUSES_COLORS = [
		self::STATUS_NEW => 'orange',
		self::STATUS_ACCEPTED => 'greyblue',
		self::STATUS_PARTIAL => 'red',
		self::STATUS_PAID => 'green',
		self::STATUS_REJECTED => 'tan',
	];

	const FORMAT_JSON = 'superpdp';
	const FORMAT_CII = 'cii';
	const FORMAT_FACTURX = 'facturx';
	const FORMAT_UBL = 'ubl';

	const FORMATS = [
		self::FORMAT_JSON => 'JSON (SuperPDP)',
		self::FORMAT_CII => 'XML (CII)',
		self::FORMAT_FACTURX => 'PDF (Factur-X)',
		self::FORMAT_UBL => 'XML (UBL)',
	];

	const FILES_TYPES = [
		'application/json' => 'json',
		'application/xml'  => 'xml',
		'text/xml'         => 'xml',
		'application/pdf'  => 'pdf',
	];

	public function selfCheck(): void
	{
		parent::selfCheck();
		$db = DB::getInstance();

		$this->assert(strlen($this->number), 'Le numéro est vide');
		$this->assert(array_key_exists($this->format, self::FORMATS), 'Format inconnu');

		if ($this->reject_code) {
			$this->assert(in_array($this->reject_code, self::REJECT_CODES));
		}
	}

	public function getTypeLabel(): string
	{
		return self::TYPES[$this->type];
	}

	public function getStatusLabel(): string
	{
		return self::STATUSES[$this->status];
	}

	public function getStatusColor(): string
	{
		return self::STATUSES_COLORS[$this->status];
	}

	public function importForm(?array $source = null)
	{
		throw new \LogicException('Cannot edit a received invoice');
	}

	public function updateTotal(): void
	{
		$this->set('total', Utils::moneyToInteger($this->content->totals->total_with_vat));
		$this->saveOnly(['total']);
	}

	public function accept(): void
	{
		if ($this->status !== self::STATUS_NEW) {
			throw new \LogicException('Can only accept a new invoice');
		}

		$this->set('status', self::STATUS_ACCEPTED);
		$this->saveOnly(['status']);
	}

	public function markAsPaid(): void
	{
		if ($this->status !== self::STATUS_ACCEPTED && $this->status !== self::STATUS_PARTIAL) {
			throw new \LogicException('Cannot mark as paid');
		}

		$this->set('status', self::STATUS_PAID);
		$this->saveOnly(['status']);
	}

	public function reject(?string $code): void
	{
		if (!$this->canReject()) {
			throw new \LogicException('Cannot reject');
		}

		$this->set('status', self::STATUS_REJECTED);
		$this->set('reject_code', $code);

		if ($this->provider_id) {
			if (!$code || !in_array($code, self::REJECT_CODES, true)) {
				throw new UserException('La raison est obligatoire');
			}

			$p = Provider::get();

			if (!$p) {
				throw new UserException('Aucune plateforme configurée, mais cette facture est liée à une plateforme');
			}

			if ($p::NAME !== $this->provider_name) {
				//throw new \LogicException('The configured provider doesn\'t match the invoice provider');
			}

			$p->reject($this->provider_id, $code);
		}

		$this->saveOnly(['status', 'reject_code']);
	}

	public function delete(): bool
	{
		if ($file = $this->file()) {
			$file->delete();
		}

		return parent::delete();
	}

	public function isQuote(): bool
	{
		return false;
	}

	public function isDraft(): bool
	{
		return false;
	}

	public function isSellerOrg(): bool
	{
		return false;
	}

	public function getExport(): stdClass
	{
		return $this->content;
	}

	public function getReference(): ?string
	{
		return $this->number;
	}

	public function canDelete(): bool
	{
		return !isset($this->provider_name);
	}

	public function canEdit(): bool
	{
		return false;
	}

	public function canReject(): bool
	{
		return in_array($this->status, [self::STATUS_ACCEPTED, self::STATUS_NEW], true);
	}

	public function download(): void
	{
		$file = $this->file();
		$file->serve($this->number . '.' . self::FILES_TYPES[$file->mime]);
	}

	public function exportAs(string $format, ?string $parent_format = null): string
	{
		// Factur-X: it is simpler
		if ($format !== 'html' || $parent_format) {
			throw new \LogicException('Cannot export other than HTML');
		}

		return parent::exportAs('html');
	}

	public function getFilePath(): string
	{
		$this->uuid ??= Utils::uuid();
		return Plugins::getStorageRoot('invoice') . '/received/' . $this->uuid;
	}

	public function file(): ?File
	{
		$this->_file ??= Files::get($this->getFilePath());
		return $this->_file;
	}

	public function storeFile(string $str): void
	{
		Files::createFromString($this->getFilePath(), $str);
	}

	public function upload(string $key): File
	{
		$path = $this->getFilePath();
		$file = Files::upload(Utils::dirname($path), Utils::basename($path), null, $this->uuid);

		if (!array_key_exists($file->mime, self::FILES_TYPES)) {
			$file->delete();
			throw new UserException('Ce fichier n\'est pas un fichier JSON, XML ou PDF valide.');
		}

		$this->_file = $file;

		try {
			$this->importFromFile();
		}
		catch (\InvalidArgumentException $e) {
			$file->delete();
			$this->_file = null;
			throw new UserException($e->getMessage(), 0, $e);
		}

		return $this->_file;
	}

	public function importFromJSON(stdClass $data): void
	{
		if (!isset($data->en_invoice, $data->id, $data->company_id, $data->direction)) {
			throw new UserException('Format JSON invalide.');
		}

		if ($data->direction !== 'in') {
			throw new \LogicException('Cannot import emitted invoice as received.');
		}

		$this->set('person_id', (string) $data->company_id);

		// TODO: import events

		$this->set('format', self::FORMAT_JSON);

		$this->importFromInvoiceJSON($data->en_invoice);
	}

	public function importFromInvoiceJSON(stdClass $data)
	{
		$this->uuid ??= Utils::uuid();

		try {
			$this->validateInvoiceSchema($data);
		}
		catch (\RuntimeException $e) {
			throw new UserException('Erreur de validation de la facture : ' . $e->getMessage(), 0, $e);
		}

		foreach ($data->lines as $line) {
			$vat_rate = Money::calc($line->vat_information->invoiced_item_vat_rate, '*', '0.01');
			$line->line_vat_amount ??= Money::round2(Money::calc($line->net_amount, '*', $vat_rate));
			$line->line_with_vat_net_amount ??= Money::round2(Money::calc($line->line_vat_amount, '+', $line->net_amount));
		}

		unset($line);

		$this->set('content', $data);

		$this->assert(array_key_exists($data->type_code, self::TYPES), 'Type de facture inconnu : ' . $data->type_code);
		$this->set('type', $data->type_code);

		$this->assert(strlen($data->number) <= 100);
		$this->assert(strlen($data->number));
		$this->set('number', $data->number);

		$this->assert(isset($data->totals->total_with_vat));
		$this->set('total', Utils::moneyToInteger($data->totals->total_with_vat));
		$this->set('amount_due', Utils::moneyToInteger($data->totals->amount_due_for_payment));
		$this->set('issue_date', new \DateTime($data->issue_date));
		$this->set('due_date', new \DateTime($data->payment_due_date));

		if ($this->type === self::TYPE_SELF_BILLING) {
			$this->set('person_name', $data->buyer->name);
		}
		else {
			$this->set('person_name', $data->seller->name);
		}
	}

	public function importFromFile(): void
	{
		$str = $this->file()->fetch();

		if ($this->file()->mime === 'application/json') {
			$data = json_decode($str);

			if (null === $data) {
				throw new UserException('Format JSON corrompu.');
			}

			$this->importFromJSON($data);
			return;
		}

		if ($this->file()->mime === 'application/pdf') {
			$format = 'facturx';
		}
		elseif (false !== strpos($str, 'CrossIndustryInvoice')) {
			$format = 'cii';
		}
		elseif (false !== strpos($str, 'UBLVersionID')) {
			$format = 'ubl';
		}
		else {
			throw new UserException('Format inconnu');
		}

		$parser = new InvoiceParser($format, $str);
		$parser->validate();

		$data = $parser->parse();
		//FIXME: extract attachments (eg. encoded PDF) from XML

		$this->set('format', $format);
		$this->importFromInvoiceJSON($data);
	}

	public function getPerson(): stdClass
	{
		if ($this->type === self::TYPE_SELF_BILLING) {
			return $this->content->buyer;
		}
		else {
			return $this->content->seller;
		}
	}

	public function getBIC(): ?string
	{
		return $this->content->payment_instructions->credit_transfers[0]->payment_service_provider_identifier ?? null;
	}

	public function getIBAN(): ?string
	{
		return $this->content->payment_instructions->credit_transfers[0]->payment_account_identifier->value ?? null;
	}
}
