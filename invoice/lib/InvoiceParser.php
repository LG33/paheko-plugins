<?php

namespace Paheko\Plugin\Invoice;

use DOMDocument;
use DOMXPath;
use DOMNode;
use stdClass;

class InvoiceParser
{
	protected DOMDocument $doc;
	protected DOMXPath $xpath;
	protected string $format;

	public function __construct(string $format, string $str)
	{
		if ($format === 'facturx') {
			$str = $this->extractXMLFromFacturX($str);
			$format = 'cii';
		}

		$this->format = $format;

		// Basic schema validation of XML file
		libxml_use_internal_errors(true);
		libxml_clear_errors();

		$this->doc = new DOMDocument;
		$this->doc->loadXML($str);

		if (false !== libxml_get_last_error()) {
			throw new \InvalidArgumentException('Invalid XML file: ' . json_encode(libxml_get_errors(), JSON_PRETTY_PRINT));
		}

		$this->xpath = new DOMXPath($this->doc);

		if ($this->format === 'cii') {
			$this->xpath->registerNamespace('rsm', 'urn:un:unece:uncefact:data:standard:CrossIndustryInvoice:100');
			$this->xpath->registerNamespace('ram', 'urn:un:unece:uncefact:data:standard:ReusableAggregateBusinessInformationEntity:100');
			$this->xpath->registerNamespace('udt', 'urn:un:unece:uncefact:data:standard:UnqualifiedDataType:100');
		}
		elseif ($this->format === 'ubl') {
			$this->xpath->registerNamespace('cbc', 'urn:oasis:names:specification:ubl:schema:xsd:CommonBasicComponents-2');
			$this->xpath->registerNamespace('cac', 'urn:oasis:names:specification:ubl:schema:xsd:CommonAggregateComponents-2');
		}
		else {
			throw new \LogicException('Unknown format: ' . $format);
		}
	}

	public function validate(): void
	{
		if ($this->format === 'cii') {
			$r = $this->doc->schemaValidate(__DIR__ . '/../factur-x/Factur-X_1.09_EN16931.xsd');

			if (!$r) {
				throw new \InvalidArgumentException('Invalid XML file: ' . json_encode(libxml_get_errors(), JSON_PRETTY_PRINT));
			}

			// Some basic checks
			if ($this->xpath->query('/rsm:CrossIndustryInvoice')->count() === 0) {
				throw new \InvalidArgumentException('Missing root element rsm:CrossIndustryInvoice');
			}

			if ($this->xpath->query('//ram:IncludedSupplyChainTradeLineItem')->count() === 0) {
				throw new \InvalidArgumentException('No line found in invoice (missing ram:IncludedSupplyChainTradeLineItem)');
			}

			if ($this->xpath->query('//ram:SellerTradeParty')->count() === 0) {
				throw new \InvalidArgumentException('No seller found (BG-4)');
			}

			if ($this->xpath->query('//ram:BuyerTradeParty')->count() === 0) {
				throw new \InvalidArgumentException('No buyer found (BG-7)');
			}
		}
		else {
			// Some basic checks
			if ($this->xpath->query('//cbc:UBLVersionID')->count() === 0) {
				throw new \InvalidArgumentException('Missing element cbc:UBLVersionID');
			}

			if ($this->xpath->query('//cac:InvoiceLine')->count() === 0) {
				throw new \InvalidArgumentException('No line found in invoice (missing cac:InvoiceLine)');
			}

			if ($this->xpath->query('//cbc:TaxExclusiveAmount')->count() === 0) {
				throw new \InvalidArgumentException('No total found in invoice (missing cbc:TaxExclusiveAmount)');
			}

			if ($this->xpath->query('//cac:AccountingCustomerParty/cac:Party')->count() === 0) {
				throw new \InvalidArgumentException('No buyer found (BG-7)');
			}

			if ($this->xpath->query('//cac:AccountingSupplierParty/cac:Party')->count() === 0) {
				throw new \InvalidArgumentException('No seller found (BG-4)');
			}
		}
	}

	public function parse(): stdClass
	{
		if ($this->format === 'cii') {
			$buyer_prefix = './/rsm:SupplyChainTradeTransaction/ram:ApplicableHeaderTradeAgreement/ram:BuyerTradeParty';
			$seller_prefix = './/rsm:SupplyChainTradeTransaction/ram:ApplicableHeaderTradeAgreement/ram:SellerTradeParty';
			$tax_xpath = './/rsm:SupplyChainTradeTransaction/ram:ApplicableHeaderTradeSettlement/ram:ApplicableTradeTax';
			$notes_xpath = './/rsm:ExchangedDocument/ram:IncludedNote';
			$line_xpath = './/rsm:SupplyChainTradeTransaction/ram:IncludedSupplyChainTradeLineItem';
		}
		else {
			$buyer_prefix = './/cac:AccountingCustomerParty/cac:Party';
			$seller_prefix = './/cac:AccountingSupplierParty/cac:Party';
			$tax_xpath = './/cac:TaxTotal/cac:TaxSubtotal';
			$notes_xpath = './/cbc:Note';
			$line_xpath = './/cac:InvoiceLine';
		}

		$root = __DIR__ . '/../models';
		$schema = json_decode(file_get_contents($root . '/invoice_xml.json'), true);
		$person_schema = json_decode(file_get_contents($root . '/person_xml.json'), true);
		$line_schema = json_decode(file_get_contents($root . '/line_xml.json'), true);
		$tax_schema = json_decode(file_get_contents($root . '/tax_xml.json'), true);

		$data = $this->extractXMLData($schema, null);
		$data->seller = $this->extractXMLData($person_schema, $seller_prefix);
		$data->buyer = $this->extractXMLData($person_schema, $buyer_prefix);
		$data->lines = [];
		$data->vat_break_down = [];
		$data->notes = [];

		// Required, but doesn't exist in XML
		if (!empty($data->payment_instructions->credit_transfers[0]->payment_account_identifier->value)) {
			$data->payment_instructions->credit_transfers[0]->payment_account_identifier->scheme = 'IBAN';
		}

		// Force type
		$data->type_code = (int) $data->type_code;

		// Unify date format to YYYY-MM-DD
		if ($this->format === 'cii') {
			if (isset($data->issue_date)) {
				$data->issue_date = \DateTime::createFromFormat('Ymd', $data->issue_date)->format('Y-m-d');
			}

			if (isset($data->payment_due_date)) {
				$data->payment_due_date = \DateTime::createFromFormat('Ymd', $data->payment_due_date)->format('Y-m-d');
			}
		}

		// Parse lines
		foreach ($this->xpath->query($line_xpath) as $node) {
			$data->lines[] = $this->extractXMLData($line_schema, $node);
		}

		// Parse tax subtotals
		foreach ($this->xpath->query($tax_xpath) as $node) {
			$data->vat_break_down[] = $this->extractXMLData($tax_schema, $node);
		}

		// Parse notes
		foreach ($this->xpath->query($notes_xpath) as $node) {
			if ($this->format === 'cii') {
				$code = $this->xpath->query('.//ram:SubjectCode', $node)?->item(0)?->nodeValue;
				$note = $this->xpath->query('.//ram:Content', $node)?->item(0)?->nodeValue;
			}
			else {
				$note = $node->nodeValue;

				// Weird notation in XML tags:
				// <cbc:Note>#AAB#Aucun escompte pour paiement anticipé.</cbc:Note>
				if (preg_match('/^#(\w{3})#/i', $note, $match)) {
					$note = substr($note, strlen($match[0]));
					$code = $match[1];
				}
			}
		}

		return $data;
	}

	protected function extractXMLData(array $schema, null|string|DOMNode $context): stdClass
	{
		$found = [];
		$format = $this->format;

		if (is_string($context)) {
			$node = $this->xpath->query($context)?->item(0);

			if (!$node) {
				throw new \LogicException('Cannot find node for: ' . $context);
			}
		}
		else {
			$node = $context;
		}

		foreach ($schema as $key => $path) {
			$search = $path[$format];

			if (substr($search, 0, 1) === '(') {
				$search = '(./' . substr($search, 1);
			}
			else {
				$search = './' . $search;
			}

			$result = $this->xpath->query($search, $node);

			if ($result === false) {
				throw new \LogicException('Invalid XPath: ' . $search);
			}

			$found[$key] = $result?->item(0)?->nodeValue;
		}

		$found = array_filter($found, fn($v) => $v !== null);

		return $this->transformArray($found);
	}

	protected function transformArray($input)
	{
		$result = [];

		foreach ($input as $key => $value) {
			$parts = explode('.', (string) $key);
			$target =& $result;

			foreach ($parts as $part) {
				if (ctype_digit($part)) {
					$part = (int) $part;
				}

				if (!isset($target[$part]) || !is_array($target[$part])) {
					$target[$part] = [];
				}

				$target =& $target[$part];
			}

			$target = $value;
			unset($target);
		}

		$result = $this->arrayToObject($result);

		return $result;
	}

	protected function arrayToObject(array $result)
	{
		if (!is_int(key($result))) {
			$result = (object) $result;
		}

		foreach ($result as &$value) {
			if (!is_array($value)) {
				continue;
			}

			$value = $this->arrayToObject($value);
		}

		unset($value);
		return $result;
	}

	public function extractXMLFromFacturX(string $pdf): ?string
	{
		if (!$pdf) {
			throw new \RuntimeException('Cannot fetch file contents');
		}

		// 1. Build objects map
		if (!preg_match_all('/(\d+)\s+0\s+obj\b([\s\S]*?)endobj\b/m', $pdf, $matches, PREG_SET_ORDER)) {
			throw new \RuntimeException('Failed to find object map');
		}

		$objects_map = [];
		foreach ($matches as $m) {
			$num  = (int)$m[1];
			$objects_map[$num] = $m[2];
		}

		// 2. Find Filespec object that contains /Type /Filespec
		$found = null;

		foreach ($objects_map as $num => $obj) {
			if (strpos($obj, '/Type /Filespec') !== false) {
				$found = $num;
				break;
			}
		}

		if ($found === null) {
			throw new \RuntimeException('Failed to find Filespec object');
		}

		$object = $objects_map[$found];

		// Clean-up memory
		unset($found, $pdf);

		// 3. Find EmbeddedFile object referenced in /EF << /F X 0 R >>
		if (!preg_match('/\/EF\s*<<[\s\S]*?\/F\s+(\d+)\s+0\s+R/', $object, $m)) {
			throw new \RuntimeException('Failed to find EmbeddedFile object');
		}

		$xml_obj_num = (int)$m[1];

		if (!isset($objects_map[$xml_obj_num])) {
			return null;
		}

		$xml_obj = $objects_map[$xml_obj_num];

		// 4. Extract stream
		if (!preg_match('/stream[\r\n]+([\s\S]*?)endstream/', $xml_obj, $m)) {
			throw new \RuntimeException('Failed to find PDF stream');
		}

		$raw = $m[1];

		// 5. Uncompressed object FlateDecode, if needed
		if (0 !== strpos($raw, '<?xml')) {
			$xml = @gzuncompress($raw);

			if ($xml === false) {
				$xml = @gzinflate($raw);
			}

			if ($xml === false) {
				throw new \RuntimeException('Failed to decompress PDF object');
			}
		}

		return $xml;
	}
}
