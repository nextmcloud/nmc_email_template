<?php

declare(strict_types=1);

/**
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

namespace OCA\NmcEmailTemplate\Tests;

use PHPUnit\Framework\TestCase;

class TranslationTest extends TestCase {
	private const APP_ROOT = __DIR__ . '/..';

	private function loadTranslations(string $language): array {
		$path = self::APP_ROOT . '/l10n/' . $language . '.json';

		self::assertFileExists($path);

		$data = json_decode(
			file_get_contents($path),
			true,
			512,
			JSON_THROW_ON_ERROR,
		);

		self::assertIsArray($data);
		self::assertArrayHasKey('translations', $data);
		self::assertArrayHasKey('pluralForm', $data);
		self::assertIsArray($data['translations']);
		self::assertIsString($data['pluralForm']);

		return $data;
	}

	private function getUsedTranslationKeys(): array {
		$keys = [];

		foreach (['lib', 'template'] as $directory) {
			$iterator = new \RecursiveIteratorIterator(
				new \RecursiveDirectoryIterator(
					self::APP_ROOT . '/' . $directory,
					\FilesystemIterator::SKIP_DOTS,
				),
			);

			foreach ($iterator as $file) {
				if ($file->getExtension() !== 'php') {
					continue;
				}

				$tokens = token_get_all(
					file_get_contents($file->getPathname()),
				);

				$tokens = array_values(
					array_filter(
						$tokens,
						static fn ($token): bool
							=> !is_array($token)
							|| !in_array(
								$token[0],
								[
									T_WHITESPACE,
									T_COMMENT,
									T_DOC_COMMENT,
								],
								true,
							),
					),
				);

				$count = count($tokens);

				for ($i = 0; $i < $count - 3; $i++) {
					$operator = $tokens[$i];
					$method = $tokens[$i + 1];
					$argument = $tokens[$i + 3];

					if (
						!is_array($operator)
						|| $operator[0] !== T_OBJECT_OPERATOR
						|| !is_array($method)
						|| $method[0] !== T_STRING
						|| $method[1] !== 't'
						|| $tokens[$i + 2] !== '('
						|| !is_array($argument)
						|| $argument[0] !== T_CONSTANT_ENCAPSED_STRING
					) {
						continue;
					}

					// Translations obtained from sharebymail belong to
					// that app, not to nmc_email_template.
					$receiver = $tokens[$i - 1] ?? null;

					if (
						is_array($receiver)
						&& $receiver[0] === T_VARIABLE
						&& $receiver[1] === '$shareL10n'
					) {
						continue;
					}

					$literal = $argument[1];
					$value = substr($literal, 1, -1);

					if ($literal[0] === "'") {
						$value = str_replace(
							['\\\\', "\\'"],
							['\\', "'"],
							$value,
						);
					} else {
						$value = stripcslashes($value);
					}

					$keys[] = $value;
				}
			}
		}

		$keys = array_values(array_unique($keys));

		sort($keys);

		return $keys;
	}

	public function testGermanTranslationsAreComplete(): void {
		$data = $this->loadTranslations('de_DE');
		$usedKeys = $this->getUsedTranslationKeys();

		self::assertNotEmpty($usedKeys);

		$missing = array_diff(
			$usedKeys,
			array_keys($data['translations']),
		);

		self::assertSame(
			[],
			array_values($missing),
			"Missing German translations:\n"
				. implode("\n", $missing),
		);
	}

	/**
	 * @dataProvider languageProvider
	 */
	public function testTranslationsAreNotEmpty(
		string $language,
	): void {
		$data = $this->loadTranslations($language);

		foreach ($data['translations'] as $key => $translation) {
			self::assertIsString($translation, $key);

			self::assertNotSame(
				'',
				trim($translation),
				'Empty translation: ' . $key,
			);
		}
	}

	/**
	 * @dataProvider languageProvider
	 */
	public function testTranslationPlaceholders(
		string $language,
	): void {
		$data = $this->loadTranslations($language);

		foreach ($data['translations'] as $key => $translation) {
			self::assertSame(
				$this->getPlaceholders($key),
				$this->getPlaceholders($translation),
				'Placeholder mismatch: ' . $key,
			);
		}
	}

	private function getPlaceholders(string $text): array {
		preg_match_all(
			'/%%|%(?:(\d+)\$)?([sdif])/u',
			$text,
			$matches,
			PREG_SET_ORDER,
		);

		$placeholders = [];
		$position = 0;

		foreach ($matches as $match) {
			if ($match[0] === '%%') {
				continue;
			}

			$argument = $match[1] !== ''
				? (int)$match[1]
				: ++$position;

			$placeholders[] = $argument . ':' . $match[2];
		}

		sort($placeholders);

		return $placeholders;
	}

	/**
	 * @dataProvider languageProvider
	 */
	public function testJavaScriptTranslationsMatchJson(
		string $language,
	): void {
		$data = $this->loadTranslations($language);

		$path = self::APP_ROOT . '/l10n/' . $language . '.js';

		self::assertFileExists($path);

		$content = file_get_contents($path);

		$matched = preg_match(
			'/^\s*OC\.L10N\.register\s*\(\s*'
			. '"nmc_email_template"\s*,\s*'
			. '(\{.*\})\s*,\s*'
			. '("(?:[^"\\\\]|\\\\.)*")\s*'
			. '\)\s*;\s*$/s',
			$content,
			$matches,
		);

		self::assertSame(
			1,
			$matched,
			'Invalid JavaScript translation file: ' . $language,
		);

		$translations = json_decode(
			$matches[1],
			true,
			512,
			JSON_THROW_ON_ERROR,
		);

		$pluralForm = json_decode(
			$matches[2],
			true,
			512,
			JSON_THROW_ON_ERROR,
		);

		$expected = $data['translations'];

		ksort($expected);
		ksort($translations);

		self::assertSame($expected, $translations);
		self::assertSame($data['pluralForm'], $pluralForm);
	}

	public static function languageProvider(): array {
		return [
			'German' => ['de_DE'],
			'British English' => ['en_GB'],
		];
	}
}
