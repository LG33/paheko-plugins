<?php

namespace Paheko\Plugin\Invoice\API\Providers;

use Paheko\Plugin\Invoice\Entities\Event;
use Paheko\Plugin\Invoice\Entities\Invoice;
use Paheko\Plugin\Invoice\Entities\ReceivedInvoice;

use Paheko\Plugin\Invoice\Invoices;
use Paheko\Plugin\Invoice\ReceivedInvoices;

use Paheko\Config;
use Paheko\DB;
use Paheko\Utils;
use Paheko\UserException;
use Paheko\Users\Session;
use Paheko\Security;

use Paheko\Plugins;
use Paheko\Entities\Plugin;

use KD2\HTTP\OAuth\Client;
use KD2\HTTP;

use stdClass;

use const Paheko\Plugin\Invoice\{
	SUPERPDP_CLIENT_ID,
	SUPERPDP_CLIENT_SECRET
};

class SuperPDP extends AbstractProvider
{
	const NAME = 'SuperPDP';

	const API_URL = 'https://api.superpdp.tech/';
	const AUTH_URL = self::API_URL . 'oauth2/authorize';
	const TOKEN_URL = self::API_URL . 'oauth2/token';
	const REVOKE_URL = self::API_URL . 'oauth2/revoke';

	protected string $afnor_api_url = 'https://api.superpdp.tech/afnor-flow/v1/';

	protected ?string $client_id = null;
	protected ?string $client_secret = null;
	protected ?string $access_token = null;
	protected ?string $refresh_token = null;
	protected ?int $expiry = null;

	protected Plugin $plugin;

	/**
	 * @see https://github.com/Dolibarr/dolibarr-community-modules/blob/main/einvoicing/doc/LIFECYCLE-STATUSES.md
	 */
	const FINAL_ERROR_CODES = [
		'fr:210', // refusé par destinataire
		'fr:213', // rejeté par PA
		'fr:501', // irrecevable
	];

	static public function hasFactoryCredentials(): bool
	{
		return defined('Paheko\Plugin\Invoice\SUPERPDP_CLIENT_SECRET') && defined('Paheko\Plugin\Invoice\SUPERPDP_CLIENT_ID');
	}

	public function __construct(Plugin $plugin)
	{
		$this->plugin = $plugin;
		$config = $this->plugin->getConfig();
		$this->expiry =  $config->superpdp_expiry ?? null;

		if (isset($config->superpdp_access_token)) {
			$this->access_token = Security::decryptWithPassword(null, $config->superpdp_access_token);
		}

		if (isset($config->superpdp_refresh_token)) {
			$this->refresh_token = Security::decryptWithPassword(null, $config->superpdp_refresh_token);
		}

		if (isset($config->superpdp_client_id)) {
			$this->client_id = Security::decryptWithPassword(null, $config->superpdp_client_id);
		}

		if (isset($config->superpdp_client_secret)) {
			$this->client_secret = Security::decryptWithPassword(null, $config->superpdp_client_secret);
		}

		// If there is an issue with decryption, logout
		if (!isset($this->client_id) && isset($config->superpdp_client_id)) {
			$this->logout();
		}
	}

	public function logout(): void
	{
		$http = new HTTP;
		$http->headers['Authorization'] = 'Bearer ' . $this->access_token;

		$token = $this->refresh_token ?? $this->access_token;

		if ($token) {
			$http->POST(self::REVOKE_URL, ['token' => $token]);
		}

		$this->plugin->setConfigProperty('superpdp_client_id', null);
		$this->plugin->setConfigProperty('superpdp_client_secret', null);
		$this->plugin->setConfigProperty('superpdp_access_token', null);
		$this->plugin->setConfigProperty('superpdp_expiry', null);
		$this->plugin->setConfigProperty('superpdp_refresh_token', null);
		$this->plugin->setConfigProperty('superpdp_last_invoice_id', null);
		$this->plugin->setConfigProperty('superpdp_last_event_id', null);
		$this->plugin->save();

		$this->access_token =
			$this->refresh_token =
			$this->expiry =
			$this->client_id =
			$this->client_secret = null;
	}

	public function setClient(
		string $id,
		#[\SensitiveParameter]
		string $secret
	): void
	{
		$oauth = new Client($id, $secret, self::TOKEN_URL);

		try {
			$r = $oauth->fetchToken();
		}
		catch (\RuntimeException $e) {
			throw new UserException('Erreur de connexion : ' . $e->getMessage(), 0, $e);
		}

		$this->access_token= $r->access_token;
		$this->expiry = time() + ($r->expires_in ?? 3000);

		$this->verifyBusinessNumber();

		$this->plugin->setConfigProperty('superpdp_client_id', Security::encryptWithPassword(null, $id));
		$this->plugin->setConfigProperty('superpdp_access_token', Security::encryptWithPassword(null, $r->access_token));
		$this->plugin->setConfigProperty('superpdp_expiry', $this->expiry);

		if (isset($r->refresh_token)) {
			$this->plugin->setConfigProperty('superpdp_refresh_token', Security::encryptWithPassword(null, $r->refresh_token));
		}
		else {
			$this->plugin->setConfigProperty('superpdp_client_secret', Security::encryptWithPassword(null, $secret));
		}

		$this->plugin->save();
	}

	/**
	 * Return TRUE is auth was done, or FALSE if user is redirected, and script execution should stop
	 */
	public function handleFactoryAuth(Session $session, bool $allow_start): bool
	{
		if (!$this->hasFactoryCredentials()) {
			throw new \LogicException('No credentials have been set');
		}

		$url = Utils::getSelfURL();
		$oauth = new Client(SUPERPDP_CLIENT_ID, SUPERPDP_CLIENT_SECRET, self::TOKEN_URL, self::AUTH_URL, $url);

		$session->start(true);

		try {
			try {
				$r = $oauth->handleResponse($_SESSION);
			}
			catch (\UnexpectedValueException $e) {
				throw new UserException('Erreur à la connexion : ' . $e->getMessage(), 0, $e);
			}
			catch (\RuntimeException $e) {
				throw new UserException('Erreur de connexion : ' . $e->getMessage(), 0, $e);
			}

			if ($r) {
				$this->access_token = $r->access_token;
				$this->expiry = time() + ($r->expires_in ?? 3000);

				$this->verifyBusinessNumber();

				$this->plugin->setConfigProperty('superpdp_access_token', Security::encryptWithPassword(null, $r->access_token));
				$this->plugin->setConfigProperty('superpdp_expiry', time() + ($r->expires_in ?? 3000));
				$this->plugin->setConfigProperty('superpdp_refresh_token', Security::encryptWithPassword(null, $r->refresh_token));
				$this->plugin->save();
				return true;
			}

			if (!$allow_start) {
				throw new \LogicException('Cannot start factory auth');
			}

			$config = Config::getInstance();
			$url = $oauth->getAuthorizationURL($_SESSION, [
				'login_hint' => $config->org_email,
				//'superpdp_company_number' => substr($config->org_business_number ?? '', 0, 9),
				//'superpdp_company_number_scheme' => 'fr_siren',
			]);
		}
		finally {
			$session->close();
		}

		Utils::redirect($url);
		return false;
	}

	protected function refreshToken(): void
	{
		if (!$this->refresh_token) {
			if (!isset($this->client_id, $this->client_secret)) {
				throw new \LogicException('Cannot refresh token by using client_credentials: no credentials!');
			}

			$this->setClient($this->client_id, $this->client_secret);
			return;
		}

		$client_id = $this->client_id;

		if (!$client_id) {
			if (!$this->hasFactoryCredentials()) {
				throw new \LogicException('Missing client_id');
			}

			$client_id = SUPERPDP_CLIENT_ID;
		}

		$oauth = new Client($client_id, null, self::TOKEN_URL);
		$r = $oauth->refreshToken($this->refresh_token);

		$this->plugin->setConfigProperty('superpdp_access_token', Security::encryptWithPassword(null, $r->access_token));
		$this->plugin->setConfigProperty('superpdp_expiry', time() + ($r->expires_in ?? 3000));

		if (isset($r->refresh_token)) {
			$this->plugin->setConfigProperty('superpdp_refresh_token', Security::encryptWithPassword(null, $r->refresh_token));
		}
	}

	public function verifyCredit(): ?string
	{
		if (!Plugins::hasSignal('superpdp.credit.verify')) {
			return null;
		}

		$signal = Plugins::fire('superpdp.credit.verify');
		return $signal->getOut('message');
	}

	public function consumeCredits(int $credits): void
	{
		if (!Plugins::hasSignal('superpdp.credit.consume')) {
			return;
		}

		Plugins::fire('superpdp.credit.consume', false, compact('credits'));
	}

	public function api(string $method, string $url, ?string $type = null, $data = null): stdClass|string
	{
		if ($this->expiry <= time()) {
			$this->refreshToken();
		}

		$url = self::API_URL . $url;

		$http = new HTTP;
		$http->headers['Authorization'] = 'Bearer ' . $this->access_token;

		if ($type !== null) {
			$http->headers['Content-Type'] = $type;
		}

		if ($type === 'application/json') {
			$data = json_encode($data);
		}

		$r = $http->request($method, $url, $data);

		if ($r->status !== 200) {
			$e = new \RuntimeException(sprintf("API error on %s %s: %d\n%s", $method, $url, $r->status, $r->body), $r->status);
			$data = json_decode($r->body);

			if (isset($data->http_status_code, $data->message)) {
				throw new UserException(sprintf("Erreur SuperPDP (%d) :\n%s", $data->http_status_code, $data->message));
			}

			throw $e;
		}

		if ($r->headers['content-type'] === 'application/json') {
			$data = json_decode($r->body, false, 100, JSON_THROW_ON_ERROR);
		}
		else {
			$data = $r->body;
		}

		return $data;
	}

	public function verifyBusinessNumber(): void
	{
		$config = Config::getInstance();
		$local_number = $config->org_business_number;

		$r = $this->api('GET', 'v1.beta/companies/me');

		if ($r->number_scheme === 'fr_siren' || $r->number_scheme === 'sandbox') {
			$local_number = substr($local_number ?? '', 0, 9);

			if ($local_number !== $r->number) {
				throw new UserException(sprintf('Le numéro de SIREN dans SuperPDP (%s) ne correspond pas à celui renseigné dans la configuration (%s). Merci de modifier le numéro de SIREN dans la configuration avant de recommencer.', $r->number, $local_number));
			}
		}
		elseif ($r->number_scheme === 'be_numero_entreprise') {
			if ($r->number !== $local_number) {
				throw new UserException(sprintf('Le numéro d\'entreprise dans SuperPDP (%s) ne correspond pas à celui renseigné dans la configuration (%s).', $r->number, $local_number));
			}
		}
		else {
			throw new UserException('Type d\'entreprise inconnu : ' . $r->number_scheme);
		}
	}

	public function searchCompany(string $search): array
	{
		$search = trim($search);

		if (ctype_digit($search)) {
			$q = ['number' => substr($search, 0, 9)];
		}
		else {
			$q = ['formal_name_starts_with' => $search];
		}

		$url = 'v1.beta/french_directory/companies?' . http_build_query($q);
		$r = $this->api('GET', $url);

		if (!empty($r->data)) {
			return [];
		}

		$out = [];

		foreach ($r->data as $row) {
			$row['name'] = $row['formal_name'];
			$row['business_number'] = $row['number'];
			$out[] = $row;
		}

		return $out;
	}

	public function send(Invoice $invoice): stdClass
	{
		if ($msg = $this->verifyCredit()) {
			throw new UserException($msg);
		}

		$export = $invoice->exportAs('cii');
		$url = sprintf('v1.beta/invoices?external_id=%d', $invoice->id);

		$r = $this->api('POST', $url, 'text/xml', $export);
		$this->consumeCredits(1);

		foreach ($r->events ?? [] as $e) {
			$this->addEvent($e);
			$last_id = $e->id;
		}

		return (object) [
			'date' => new \DateTime($r->created_at),
			'id'   => (string) $r->id,
		];
	}

	public function refresh(): void
	{
		$params = [
			'direction' => 'in',
			'order'     => 'asc',
			'limit'     => 100,
			'expand'    => [
				'en_invoice',
				'en_invoice.lines',
				'en_invoice.seller',
				'en_invoice.buyer',
				'en_invoice.notes',
				'en_invoice.preceding_invoice_references',
				'en_invoice.payment_instructions',
				'en_invoice.vat_break_down',
				'events',
			],
		];

		if ($id = $this->plugin->getConfig('superpdp_last_invoice_id')) {
			$params['starting_after_id'] = $id;
		}

		$url = sprintf('v1.beta/invoices?%s', http_build_query($params));
		$r = $this->api('GET', $url);
		$last_id = null;
		$credits = 0;

		foreach ($r->data ?? [] as $data) {
			$i = new ReceivedInvoice;
			$i->provider_id = (string) $data->id;
			$i->provider_name = self::NAME;

			try {
				$i->importFromJSON($data);
				$i->save(true, true); // use INSERT IGNORE
			}
			catch (\KD2\JSONSchema_Exception $e) {
				//echo "<pre>$e<hr>"; echo json_encode($data, JSON_PRETTY_PRINT);
				throw $e;
			}

			// Download original file
			$d = $this->api('GET', sprintf('v1.beta/invoices/%s?format=original', $data->id));
			$i->storeFile($d);

			$last_id = $data->id;
			$credits++;
		}

		if ($last_id) {
			$this->plugin->setConfigProperty('superpdp_last_invoice_id', $last_id);
		}

		if ($credits) {
			$this->consumeCredits($credits);
		}

		$this->fetchEvents();

		$this->plugin->save();
	}

	protected function fetchEvents(): void
	{
		$params = [
			'order' => 'asc',
			'limit' => 500,
		];

		if ($id = $this->plugin->getConfig('superpdp_received_event_id')) {
			$params['starting_after_id'] = $id;
		}

		$url = sprintf('v1.beta/invoice_events?%s', http_build_query($params));
		$r = $this->api('GET', $url);
		$last_id = null;

		foreach ($r->data ?? [] as $data) {
			$this->addEvent($data);
			$last_id = $data->id;
		}

		if ($last_id) {
			$this->plugin->setConfigProperty('superpdp_received_event_id', $last_id);
		}
	}

	public function refreshInvoiceEvents(string $id): void
	{
		$params = [
			'invoice_id' => $id,
		];

		$url = sprintf('v1.beta/invoice_events?%s', http_build_query($params));
		$r = $this->api('GET', $url);

		foreach ($r->data ?? [] as $data) {
			$this->addEvent($data);
		}
	}

	protected function addEvent(stdClass $data): void
	{
		static $invoices = [];
		static $received_invoices = [];

		$db = DB::getInstance();

		// Try to find matching invoice
		$invoices[$data->invoice_id] ??= $db->firstColumn('SELECT id FROM plugin_invoice_invoices WHERE provider_name = ? AND provider_id = ?;', $this::NAME, (string)$data->invoice_id) ?: null;

		if (null === $invoices[$data->invoice_id]) {
			$received_invoices[$data->invoice_id] ??= $db->firstColumn('SELECT id FROM plugin_invoice_received WHERE provider_name = ? AND provider_id = ?;', $this::NAME, (string)$data->invoice_id) ?: null;
		}

		$config = Config::getInstance();
		$date = new \DateTime($data->created_at);
		$date->setTimeZone(new \DateTimeZone($config->timezone));

		$event = new Event;
		$event->id_invoice = $invoices[$data->invoice_id];
		$event->id_received_invoice = $received_invoices[$data->invoice_id] ?? null;
		$event->provider_name = self::NAME;
		$event->provider_id = (string)$data->id;
		$event->provider_invoice_id = (string)$data->invoice_id;
		$event->created = $date;
		$event->code = $data->status_code;
		$event->description = $data->status_text;
		$event->data = $data;
		$event->save(true, true);

		// Mark received invoice as rejected
		if ($event->id_received_invoice
			&& $data->status_code === 'fr:210') {
			$i = ReceivedInvoices::get($event->id_received_invoice);

			if ($i->status !== $i::STATUS_REJECTED) {
				$i->set('status', $i::STATUS_REJECTED);
				$i->saveOnly(['status']);
			}
		}
		elseif ($event->id_invoice
			&& in_array($data->status_code, self::FINAL_ERROR_CODES)) {
			$i = Invoices::get($event->id_invoice);

			if ($i->status !== $i::STATUS_ERROR) {
				$i->set('status', $i::STATUS_ERROR);
				$i->saveOnly(['status']);
			}
		}
	}

	public function reject(string $id, string $code): void
	{
		$params = [
			'invoice_id'  => (int)$id,
			'status_code' => 'fr:210',
			'details'     => [['reason' => $code]],
		];

		$url = 'v1.beta/invoice_events';

		$this->api('POST', $url, 'application/json', $params);
	}
}
