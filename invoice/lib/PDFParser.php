<?php

namespace Paheko\Plugin\Invoice;

class PDFParser
{
	protected array $objects;

	public function __construct(string $str)
	{
		$this->objects = [];

		// Object boundaries are whitespace-delimited in PDF syntax.
		preg_match_all(
			'~\b\d+\s+\d+\s+obj\b(.*?)\bendobj\b~s',
			$str,
			$matches
		);

		foreach ($matches[1] ?? [] as $object) {
			$options = $this->getObjectOptions($object) ?? [];
			$stream = $this->extractStream($object, $options);

			if ($stream === null) {
				continue;
			}

			$data = $this->getDecodedStream($stream, $options);

			if ($data === '') {
				continue;
			}

			$this->objects[] = [
				'data'    => $data,
				'options' => $options,
			];
		}
	}

	protected function extractStream(string $object, array $options = []): ?string
	{
		$streamPos = strpos($object, 'stream');

		if ($streamPos === false) {
			return null;
		}

		$start = $streamPos + 6;

		// A stream must be followed by either LF, CR, or CRLF.
		if (substr($object, $start, 2) === "\r\n") {
			$start += 2;
		}
		elseif (($object[$start] ?? '') === "\r" || ($object[$start] ?? '') === "\n") {
			$start++;
		}
		else {
			return null;
		}

		$length = null;

		if (isset($options['Length']) && preg_match('/^\d+$/', (string) $options['Length'])) {
			$length = (int) $options['Length'];
		}

		// Prefer the declared stream length.
		if ($length !== null) {
			return substr($object, $start, $length);
		}

		// Fallback for malformed PDFs or indirect /Length values.
		$end = strrpos($object, 'endstream');

		if ($end === false || $end < $start) {
			return null;
		}

		return substr($object, $start, $end - $start);
	}

	protected function decodeFlate(string $data): string
	{
		return @gzinflate($data)
			?: @gzuncompress($data)
			?: '';
	}

	protected function extractDictionary(string $object): ?string
	{
		$start = strpos($object, '<<');

		if ($start === false) {
			return null;
		}

		$pos = $start + 2;
		$depth = 1;
		$length = strlen($object);

		while ($pos < $length && $depth > 0) {
			if (substr($object, $pos, 2) === '<<') {
				++$depth;
				$pos += 2;
				continue;
			}

			if (substr($object, $pos, 2) === '>>') {
				--$depth;
				$pos += 2;
				continue;
			}

			++$pos;
		}

		if ($depth !== 0) {
			return null;
		}

		return substr($object, $start + 2, $pos - $start - 4);
	}

	protected function getObjectOptions(string $object): ?array
	{
		$dict = $this->extractDictionary($object);

		if (!$dict) {
			return null;
		}

		$length = strlen($dict);

		$out = [];
		$i = 0;

		while ($i < $length) {

			while ($i < $length && ctype_space($dict[$i])) {
				$i++;
			}

			if ($i >= $length || $dict[$i] !== '/') {
				$i++;
				continue;
			}

			// Read key
			$i++;
			$key = '';

			while ($i < $length) {
				$c = $dict[$i];

				if (ctype_space($c) || $c === '/' || $c === '<' || $c === '[') {
					break;
				}

				$key .= $c;
				$i++;
			}

			while ($i < $length && ctype_space($dict[$i])) {
				$i++;
			}

			// Nested dictionary
			if (substr($dict, $i, 2) === '<<') {

				$depth = 1;
				$start = $i;
				$i += 2;

				while ($i < $length && $depth > 0) {
					if (substr($dict, $i, 2) === '<<') {
						$depth++;
						$i += 2;
						continue;
					}

					if (substr($dict, $i, 2) === '>>') {
						$depth--;
						$i += 2;
						continue;
					}

					$i++;
				}

				$out[$key] = substr($dict, $start, $i - $start);
				continue;
			}

			// Array
			if (($dict[$i] ?? '') === '[') {

				$depth = 1;
				$start = $i++;

				while ($i < $length && $depth > 0) {
					if ($dict[$i] === '[') {
						$depth++;
					}
					elseif ($dict[$i] === ']') {
						$depth--;
					}

					$i++;
				}

				$out[$key] = substr($dict, $start, $i - $start);
				continue;
			}

			// Name object
			if (($dict[$i] ?? '') === '/') {

				$i++;
				$value = '';

				while (
					$i < $length
					&& !ctype_space($dict[$i])
					&& $dict[$i] !== '/'
				) {
					$value .= $dict[$i++];
				}

				$out[$key] = $value;
				continue;
			}

			// Literal string
			if (($dict[$i] ?? '') === '(') {

				$start = $i++;
				$depth = 1;

				while ($i < $length && $depth > 0) {
					if ($dict[$i] === '(') {
						$depth++;
					}
					elseif ($dict[$i] === ')') {
						$depth--;
					}

					$i++;
				}

				$out[$key] = substr($dict, $start, $i - $start);
				continue;
			}

			// Integer/reference
			$start = $i;

			while (
				$i < $length
				&& !ctype_space($dict[$i])
				&& $dict[$i] !== '/'
			) {
				$i++;
			}

			$out[$key] = substr($dict, $start, $i - $start);
		}

		return $out;
	}

	protected function getDecodedStream(string $stream, array $options): string
	{
		$filters = $options['Filter'] ?? '';

		if (false !== strpos($filters, 'FlateDecode')) {
			return $this->decodeFlate($stream);
		}

		return $stream;
	}

	public function getEmbeddedFileForType(string $type): ?string
	{
		$type = strtolower($type);
		$type = str_replace('/', '#2f', $type);

		foreach ($this->objects as $i => $object) {
			if (($object['options']['Type'] ?? null) !== 'EmbeddedFile') {
				continue;
			}

			if (!isset($object['options']['Subtype'])
				|| $type !== strtolower($object['options']['Subtype'])) {
				continue;
			}

			return $object['data'];
		}

		return null;
	}
}
