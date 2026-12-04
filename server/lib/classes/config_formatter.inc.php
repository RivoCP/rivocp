<?php
/**
 * RivoCP Server Daemon Config Pretty-Formatter
 *
 * Keeps generated Apache2, NGINX, and PHP-FPM configuration files (including
 * `conf-custom` templates and custom directives) clean, consistently indented,
 * and free of blank-line spam before writing to disk.
 */

if (!function_exists('rivo_strip_nginx_comment_and_quotes')) {
	function rivo_strip_nginx_comment_and_quotes($line) {
		$inSingle = false;
		$inDouble = false;
		$escaped = false;
		$result = '';
		$len = strlen($line);

		for ($i = 0; $i < $len; $i++) {
			$ch = $line[$i];
			if ($escaped) {
				$escaped = false;
				continue;
			}
			if ($ch === '\\' && ($inSingle || $inDouble)) {
				$escaped = true;
				continue;
			}
			if ($ch === "'" && !$inDouble) {
				$inSingle = !$inSingle;
				continue;
			}
			if ($ch === '"' && !$inSingle) {
				$inDouble = !$inDouble;
				continue;
			}
			if ($ch === '#' && !$inSingle && !$inDouble) {
				break;
			}
			if (!$inSingle && !$inDouble) {
				$result .= $ch;
			}
		}

		return $result;
	}
}

if (!function_exists('rivo_format_nginx_config')) {
	function rivo_format_nginx_config($raw) {
		$lines = preg_split('/\r\n|\r|\n/', str_replace("\t", '    ', (string)$raw));
		if (!is_array($lines)) {
			return (string)$raw;
		}
		$out = array();
		$indent = 0;
		$prevBlank = true;

		foreach ($lines as $rawLine) {
			$trimmed = trim($rawLine);
			if ($trimmed === '') {
				if (!$prevBlank && !empty($out)) {
					$out[] = '';
					$prevBlank = true;
				}
				continue;
			}

			$leadingCloses = 0;
			if (preg_match('/^(\}+)/', $trimmed, $m)) {
				$leadingCloses = strlen($m[1]);
				$indent = max(0, $indent - $leadingCloses);
				while (!empty($out) && end($out) === '') {
					array_pop($out);
				}
			}

			if (
				!$prevBlank
				&& !empty($out)
				&& preg_match('/^(server|upstream|location|map|limit_req_zone)\b/', $trimmed)
				&& substr(end($out), -1) !== '{'
			) {
				$out[] = '';
			}

			$out[] = str_repeat('    ', $indent) . $trimmed;
			$prevBlank = false;

			$codePart = rivo_strip_nginx_comment_and_quotes($trimmed);
			$opens = substr_count($codePart, '{');
			$closes = substr_count($codePart, '}') - $leadingCloses;
			$indent = max(0, $indent + $opens - max(0, $closes));
		}

		return rtrim(implode("\n", $out)) . "\n";
	}
}

if (!function_exists('rivo_format_apache_config')) {
	function rivo_format_apache_config($raw) {
		$lines = preg_split('/\r\n|\r|\n/', str_replace("\t", '    ', (string)$raw));
		if (!is_array($lines)) {
			return (string)$raw;
		}
		$out = array();
		$indent = 0;
		$prevBlank = true;

		foreach ($lines as $rawLine) {
			$trimmed = trim($rawLine);
			if ($trimmed === '') {
				if (!$prevBlank && !empty($out)) {
					$out[] = '';
					$prevBlank = true;
				}
				continue;
			}

			$isClosingTag = (bool)preg_match('/^<\/[A-Za-z][A-Za-z0-9_-]*\s*>$/', $trimmed);
			$isOpeningTag = !$isClosingTag && (bool)preg_match('/^<[A-Za-z][A-Za-z0-9_-]*(\s+[^>]*)?>$/', $trimmed);

			if ($isClosingTag) {
				$indent = max(0, $indent - 1);
				while (!empty($out) && end($out) === '') {
					array_pop($out);
				}
			}

			if (
				$isOpeningTag
				&& !$prevBlank
				&& !empty($out)
				&& !preg_match('/^<[A-Za-z]/', trim((string)end($out)))
			) {
				$out[] = '';
			}

			$out[] = str_repeat('    ', $indent) . $trimmed;
			$prevBlank = false;

			if ($isOpeningTag) {
				$indent++;
			}
		}

		return rtrim(implode("\n", $out)) . "\n";
	}
}

if (!function_exists('rivo_format_ini_config')) {
	function rivo_format_ini_config($raw) {
		$lines = preg_split('/\r\n|\r|\n/', (string)$raw);
		if (!is_array($lines)) {
			return (string)$raw;
		}
		$out = array();
		$prevBlank = true;

		foreach ($lines as $rawLine) {
			$trimmed = trim($rawLine);
			if ($trimmed === '') {
				if (!$prevBlank && !empty($out)) {
					$out[] = '';
					$prevBlank = true;
				}
				continue;
			}

			if (substr($trimmed, 0, 1) === '[' && substr($trimmed, -1) === ']' && !$prevBlank && !empty($out)) {
				$out[] = '';
			}

			$out[] = $trimmed;
			$prevBlank = false;
		}

		return rtrim(implode("\n", $out)) . "\n";
	}
}
