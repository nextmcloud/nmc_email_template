<?php

declare(strict_types=1);

/**
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

namespace OCA\NmcEmailTemplate\Tests;

use OCA\MonthlyStatusEmail\Db\NotificationTracker;
use OCA\MonthlyStatusEmail\Service\MessageProvider as BaseMessageProvider;
use OCA\NmcEmailTemplate\EMailTemplate;
use OCA\NmcEmailTemplate\MessageProvider;
use OCP\IAppConfig;
use OCP\IConfig;
use OCP\IL10N;
use OCP\IURLGenerator;
use OCP\IUser;
use OCP\L10N\IFactory;
use OCP\Mail\IEMailTemplate;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;

class MessageProviderTest extends TestCase {
	private const int KB = 1024;
	private const int MB = 1024 ** 2;
	private const int GB = 1024 ** 3;
	private const int TB = 1024 ** 4;
	private const int PB = 1024 ** 5;

	private const string HOME_URL = 'https://magentacloud.example.com';

	private const string SHARE_URL
		= self::HOME_URL . '/index.php/apps/files/sharingout';

	private const string SHARE_IMAGE
		= '/customapps/nmctheme/img/email/shared.png';

	private const string STORAGE_PLANS_URL
		= 'https://cloud.telekom-dienste.de/tarife';

	private const string HELP_URL
		= 'https://cloud.telekom-dienste.de/hilfe';

	private const string SOFTWARE_URL
		= 'https://cloud.telekom-dienste.de/software-apps';

	private IConfig&MockObject $config;
	private IAppConfig&MockObject $appConfig;
	private IURLGenerator&MockObject $generator;
	private IFactory&MockObject $l10nFactory;
	private IL10N&MockObject $l10n;
	private IUser&MockObject $user;
	private IEMailTemplate&MockObject $template;

	private MessageProvider $provider;

	/** @var list<array{html: string, plain: string|bool}> */
	private array $bodyTexts = [];

	/** @var list<string> */
	private array $headings = [];

	private ?string $subject = null;

	private ?string $userLanguageOverride = null;

	protected function setUp(): void {
		parent::setUp();

		$this->bodyTexts = [];
		$this->headings = [];
		$this->subject = null;

		$this->config = $this->createMock(IConfig::class);
		$this->appConfig = $this->createMock(IAppConfig::class);
		$this->generator = $this->createMock(IURLGenerator::class);
		$this->l10nFactory = $this->createMock(IFactory::class);
		$this->l10n = $this->createMock(IL10N::class);
		$this->user = $this->createMock(IUser::class);
		$this->template = $this->createMock(IEMailTemplate::class);

		$this->config
			->method('getSystemValue')
			->willReturnCallback(
				static fn (string $key, mixed $default = null): mixed
					=> match ($key) {
						'mail_domain' => 'example.com',
						'mail_from_address' => 'no-reply',
						default => $default,
					},
			);

		$this->appConfig
			->method('getValueString')
			->willReturnCallback(
				static fn (
					string $app,
					string $key,
					string $default = '',
				): string => match ([$app, $key]) {
					['theming', 'name'] => 'MagentaCLOUD',
					default => $default,
				},
			);

		$this->l10n
			->method('t')
			->willReturnCallback(
				static function (
					string $text,
					array|string|int|float $parameters = [],
				): string {
					if ($parameters === []) {
						return $text;
					}

					return vsprintf(
						$text,
						is_array($parameters)
							? $parameters
							: [$parameters],
					);
				},
			);

		$this->l10nFactory
			->method('get')
			->willReturn($this->l10n);

		$this->l10nFactory
			->method('getUserLanguage')
			->willReturnCallback(
				fn (IUser $user): string
					=> $this->userLanguageOverride
						?? ($user === $this->user ? 'en' : 'de'),
			);

		$this->user
			->method('getUID')
			->willReturn('test-user');

		$this->user
			->method('getDisplayName')
			->willReturn('Test User');

		$this->generator
			->method('getAbsoluteURL')
			->willReturnCallback(
				static function (string $url): string {
					if (
						str_starts_with($url, 'https://')
						|| str_starts_with($url, 'http://')
					) {
						return $url;
					}

					return self::HOME_URL . '/' . ltrim($url, '/');
				},
			);

		$this->generator
			->method('linkToRouteAbsolute')
			->willReturn(self::SHARE_URL);

		$this->generator
			->method('imagePath')
			->willReturn(self::SHARE_IMAGE);

		$this->template
			->method('addBodyText')
			->willReturnCallback(
				function (
					string $html,
					$plainText = '',
				): void {
					$this->bodyTexts[] = [
						'html' => $html,
						'plain' => $plainText,
					];
				},
			);

		$this->template
			->method('addHeading')
			->willReturnCallback(
				function (string $heading): void {
					$this->headings[] = $heading;
				},
			);

		$this->template
			->method('setSubject')
			->willReturnCallback(
				function (string $subject): void {
					$this->subject = $subject;
				},
			);

		$this->provider = new MessageProvider(
			$this->generator,
			$this->l10n,
			$this->l10nFactory,
			$this->appConfig,
			$this->config,
		);
	}

	private function getHtml(): string {
		return implode(
			"\n",
			array_column($this->bodyTexts, 'html'),
		);
	}

	private function getPlainText(): string {
		return implode(
			"\n",
			array_filter(
				array_column($this->bodyTexts, 'plain'),
				static fn (mixed $value): bool => is_string($value),
			),
		);
	}

	/**
	 * @return array{quota: int, used: int, relative: float}
	 */
	private function storageInfo(
		int $quota,
		int $used,
		float $relative,
	): array {
		return [
			'quota' => $quota,
			'used' => $used,
			'relative' => $relative,
		];
	}

	public function testProviderExtendsBaseProvider(): void {
		self::assertInstanceOf(
			BaseMessageProvider::class,
			$this->provider,
		);
	}

	public function testFromAddress(): void {
		self::assertSame(
			'no-reply@example.com',
			$this->provider->getFromAddress(),
		);
	}

	public function testSetUser(): void {
		$this->l10nFactory
			->expects(self::exactly(2))
			->method('get')
			->withConsecutive(
				['monthly_status_email', 'en'],
				['nmc_email_template', 'en'],
			)
			->willReturn($this->l10n);

		$this->provider->setUser($this->user);
	}

	public function testUserLanguageChanges(): void {
		$germanUser = $this->createMock(IUser::class);

		$this->l10nFactory
			->expects(self::exactly(4))
			->method('get')
			->withConsecutive(
				['monthly_status_email', 'en'],
				['nmc_email_template', 'en'],
				['monthly_status_email', 'de'],
				['nmc_email_template', 'de'],
			)
			->willReturn($this->l10n);

		$this->provider->setUser($this->user);
		$this->provider->setUser($germanUser);
	}

	/**
	 * @dataProvider fileSizeProvider
	 */
	public function testHumanFileSize(
		int $bytes,
		int|float|string $expectedValue,
		string $expectedUnit,
	): void {
		$provider = new class($this->generator, $this->l10n, $this->l10nFactory, $this->appConfig, $this->config, ) extends MessageProvider {
			public function formatFileSize(int $bytes): array {
				return $this->humanFileSize($bytes);
			}
		};

		$result = $provider->formatFileSize($bytes);

		self::assertEquals($expectedValue, $result[0]);
		self::assertSame($expectedUnit, $result[1]);
	}

	public static function fileSizeProvider(): array {
		return [
			'negative value' => [-1, '?', ''],
			'zero bytes' => [0, 0, 'B'],
			'one byte' => [1, 1, 'B'],
			'1023 bytes' => [1023, 1023, 'B'],
			'one kilobyte' => [self::KB, 1, 'KB'],
			'kilobyte rounding' => [1536, 2, 'KB'],
			'one megabyte' => [self::MB, 1, 'MB'],
			'1.5 megabytes' => [self::MB + self::MB / 2, 1.5, 'MB'],
			'one gigabyte' => [self::GB, 1, 'GB'],
			'1.5 gigabytes' => [self::GB + self::GB / 2, 1.5, 'GB'],
			'one terabyte' => [self::TB, 1, 'TB'],
			'five terabytes' => [5 * self::TB, 5, 'TB'],
			'one petabyte' => [self::PB, 1, 'PB'],
			'rounding to next unit' => [self::MB - 1, 1, 'MB'],
		];
	}

	/**
	 * @dataProvider storageSectionProvider
	 */
	public function testStorageSection(
		string $method,
		float $relative,
		int $expectedPercentage,
		string $expectedContent,
	): void {
		$this->provider->{$method}(
			$this->template,
			$this->storageInfo(
				100 * self::GB,
				50 * self::GB,
				$relative,
			),
		);

		$this->provider->writeClosing($this->template);

		self::assertCount(1, $this->bodyTexts);

		$html = $this->getHtml();
		$plain = $this->getPlainText();

		self::assertStringContainsString(
			'<strong>' . $expectedPercentage . ' %</strong>',
			$html,
		);

		self::assertStringContainsString(
			$expectedContent,
			$html,
		);

		self::assertStringContainsString(
			$expectedPercentage . ' % ' . $expectedContent,
			$plain,
		);

		self::assertStringContainsString(
			'Storage space: 50 GB used.',
			$plain,
		);

		self::assertStringContainsString(
			self::STORAGE_PLANS_URL,
			$html,
		);

		self::assertStringContainsString(
			self::STORAGE_PLANS_URL,
			$plain,
		);
	}

	public static function storageSectionProvider(): array {
		return [
			'empty storage' => [
				'writeStorageSpaceLeft',
				0,
				100,
				'of your storage space is still available.',
			],
			'half full' => [
				'writeStorageSpaceLeft',
				50,
				50,
				'of your storage space is still available.',
			],
			'89 percent used' => [
				'writeStorageSpaceLeft',
				89,
				11,
				'of your storage space is still available.',
			],
			'90 percent warning' => [
				'writeStorageWarning',
				90,
				90,
				'Your storage usage is high.',
			],
			'95 percent warning' => [
				'writeStorageWarning',
				95,
				95,
				'Your storage usage is high.',
			],
			'98 percent warning' => [
				'writeStorageWarning',
				98,
				98,
				'Your storage usage is high.',
			],
			'99 percent full' => [
				'writeStorageFull',
				99,
				99,
				'Your storage is almost full.',
			],
			'100 percent full' => [
				'writeStorageFull',
				100,
				100,
				'Your storage is almost full.',
			],
			'quota exceeded' => [
				'writeStorageFull',
				120,
				100,
				'Your storage is almost full.',
			],
			'negative percentage' => [
				'writeStorageSpaceLeft',
				-10,
				100,
				'of your storage space is still available.',
			],
			'rounded percentage' => [
				'writeStorageWarning',
				95.6,
				96,
				'Your storage usage is high.',
			],
		];
	}

	public function testStorageWithoutQuota(): void {
		$this->provider->writeStorageNoQuota(
			$this->template,
			$this->storageInfo(-3, 250 * self::GB, 0),
		);

		$this->provider->writeClosing($this->template);

		self::assertCount(1, $this->bodyTexts);

		$html = $this->getHtml();
		$plain = $this->getPlainText();

		self::assertStringContainsString('Unlimited', $html);

		self::assertStringContainsString(
			'Your storage has no quota limit.',
			$html,
		);

		self::assertStringContainsString(
			'Your storage has no quota limit.',
			$plain,
		);

		self::assertStringContainsString(
			'Storage space: 250 GB used.',
			$plain,
		);

		self::assertStringNotContainsString(' %', $html);
		self::assertStringNotContainsString(' %', $plain);

		self::assertStringNotContainsString(
			self::STORAGE_PLANS_URL,
			$html,
		);

		self::assertStringNotContainsString(
			self::STORAGE_PLANS_URL,
			$plain,
		);
	}

	/**
	 * @dataProvider quotaUpgradeProvider
	 */
	public function testQuotaUpgradeButton(
		int $quota,
		bool $expected,
	): void {
		$this->provider->writeStorageSpaceLeft(
			$this->template,
			$this->storageInfo($quota, self::GB, 10),
		);

		$this->provider->writeClosing($this->template);

		self::assertCount(1, $this->bodyTexts);

		self::assertSame(
			$expected,
			str_contains(
				$this->getHtml(),
				self::STORAGE_PLANS_URL,
			),
		);

		self::assertSame(
			$expected,
			str_contains(
				$this->getPlainText(),
				self::STORAGE_PLANS_URL,
			),
		);
	}

	public static function quotaUpgradeProvider(): array {
		return [
			'15 GB' => [15 * self::GB, true],
			'100 GB' => [100 * self::GB, true],
			'500 GB' => [500 * self::GB, true],
			'1 TB' => [self::TB, true],
			'2 TB' => [2 * self::TB, true],
			'below 5 TB' => [5 * self::TB - 1, true],
			'5 TB' => [5 * self::TB, false],
			'above 5 TB' => [6 * self::TB, false],
			'negative quota' => [-1, false],
		];
	}

	public function testMissingRelativeStorageValue(): void {
		$this->provider->writeStorageSpaceLeft(
			$this->template,
			[
				'quota' => 100 * self::GB,
				'used' => 0,
			],
		);

		$this->provider->writeClosing($this->template);

		self::assertCount(1, $this->bodyTexts);

		self::assertStringContainsString(
			'<strong>100 %</strong>',
			$this->getHtml(),
		);
	}

	/**
	 * @dataProvider shareCountProvider
	 */
	public function testShareMessage(
		int $shareCount,
		int $expectedCount,
	): void {
		$this->generator
			->expects(self::once())
			->method('linkToRouteAbsolute')
			->with(
				'files.view.indexView',
				['view' => 'sharingout'],
			)
			->willReturn(self::SHARE_URL);

		$this->generator
			->expects(self::once())
			->method('imagePath')
			->with('nmctheme', 'email/shared.png')
			->willReturn(self::SHARE_IMAGE);

		$this->provider->writeShareMessage(
			$this->template,
			$shareCount,
		);

		$html = $this->getHtml();
		$plain = $this->getPlainText();

		self::assertStringContainsString(
			'You have shared ' . $expectedCount . ' items.',
			$html,
		);

		self::assertStringContainsString(
			'You have shared ' . $expectedCount . ' items.',
			$plain,
		);

		self::assertStringContainsString(
			self::SHARE_URL,
			$html,
		);

		self::assertStringContainsString(
			self::SHARE_URL,
			$plain,
		);

		self::assertStringContainsString(
			self::HOME_URL . self::SHARE_IMAGE,
			$html,
		);

		self::assertStringContainsString(
			'My share',
			$html,
		);
	}

	public static function shareCountProvider(): array {
		return [
			'negative count' => [-1, 0],
			'no shares' => [0, 0],
			'one share' => [1, 1],
			'multiple shares' => [42, 42],
			'100 shares' => [100, 100],
			'more than 100 shares' => [101, 101],
		];
	}

	/**
	 * @dataProvider genericMessageProvider
	 */
	public function testGenericMessage(
		int $messageId,
		string $expectedContent,
		?string $expectedLink,
	): void {
		$this->provider->writeGenericMessage(
			$this->template,
			$this->user,
			$messageId,
		);

		$html = $this->getHtml();
		$plain = $this->getPlainText();

		self::assertSame(
			'Your MagentaCLOUD status mail',
			$this->subject,
		);

		self::assertStringContainsString(
			'Hello Test User,',
			$html,
		);

		self::assertStringContainsString(
			'Hello Test User,',
			$plain,
		);

		self::assertStringContainsString(
			$expectedContent,
			$html,
		);

		self::assertStringContainsString(
			$expectedContent,
			$plain,
		);

		self::assertStringContainsString(
			'Your Telekom',
			$html,
		);

		self::assertStringContainsString(
			'Your Telekom',
			$plain,
		);

		self::assertStringContainsString(
			self::HOME_URL,
			$html,
		);

		self::assertStringContainsString(
			self::HOME_URL,
			$plain,
		);

		self::assertStringNotContainsString(
			'<p style="margin:0 0 16px;"></p>',
			$html,
		);

		if ($expectedLink !== null) {
			self::assertStringContainsString(
				$expectedLink,
				$html,
			);

			self::assertStringContainsString(
				$expectedLink,
				$plain,
			);
		} else {
			self::assertStringNotContainsString(
				self::HELP_URL,
				$html,
			);

			self::assertStringNotContainsString(
				self::SOFTWARE_URL,
				$html,
			);
		}
	}

	public static function genericMessageProvider(): array {
		$defaultContent
			= 'With the MagentaCLOUD status e-mail';

		return [
			'no file upload' => [
				MessageProvider::NO_FILE_UPLOAD,
				'This is how easy it is to upload files',
				null,
			],
			'file recovery tip' => [
				MessageProvider::TIP_FILE_RECOVERY,
				'This is how easy it is to upload files',
				null,
			],
			'no shares' => [
				MessageProvider::NO_SHARE_AVAILABLE,
				'You have not shared any files or folders yet.',
				null,
			],
			'no client connection' => [
				MessageProvider::NO_CLIENT_CONNECTION,
				'Do you already know the free MagentaCLOUD app?',
				null,
			],
			'no mobile client' => [
				MessageProvider::NO_MOBILE_CLIENT_CONNECTION,
				'Do you already know the free MagentaCLOUD app?',
				null,
			],
			'no desktop client' => [
				MessageProvider::NO_DESKTOP_CLIENT_CONNECTION,
				'Do you already know the free MagentaCLOUD synchronization software?',
				self::SOFTWARE_URL,
			],
			'recommend Nextcloud' => [
				MessageProvider::RECOMMEND_NEXTCLOUD,
				$defaultContent,
				self::HELP_URL,
			],
			'discover partner' => [
				MessageProvider::TIP_DISCOVER_PARTNER,
				$defaultContent,
				self::HELP_URL,
			],
			'email center' => [
				MessageProvider::TIP_EMAIL_CENTER,
				$defaultContent,
				self::HELP_URL,
			],
			'more storage' => [
				MessageProvider::TIP_MORE_STORAGE,
				$defaultContent,
				self::HELP_URL,
			],
			'no email upload' => [
				MessageProvider::NO_EMAIL_UPLOAD,
				$defaultContent,
				self::HELP_URL,
			],
			'default message' => [
				MessageProvider::DEFAULT_MESSAGE,
				$defaultContent,
				self::HELP_URL,
			],
			'unknown message' => [
				9999,
				$defaultContent,
				self::HELP_URL,
			],
		];
	}

	public function testGenericMessageEscapesDisplayName(): void {
		$user = $this->createMock(IUser::class);

		$user
			->method('getDisplayName')
			->willReturn('<script>alert("test")</script> & User');

		$this->provider->writeGenericMessage(
			$this->template,
			$user,
			MessageProvider::DEFAULT_MESSAGE,
		);

		$html = $this->getHtml();
		$plain = $this->getPlainText();

		self::assertStringNotContainsString(
			'<script>',
			$html,
		);

		self::assertStringContainsString(
			'&lt;script&gt;alert(&quot;test&quot;)&lt;/script&gt; &amp; User',
			$html,
		);

		self::assertStringContainsString(
			'<script>alert("test")</script> & User',
			$plain,
		);
	}

	public function testWelcomeMail(): void {
		$this->provider->writeWelcomeMail(
			$this->template,
			'Test User',
		);

		self::assertSame(
			['Welcome Test User!'],
			$this->headings,
		);

		self::assertCount(2, $this->bodyTexts);

		self::assertStringContainsString(
			'With the status mail for MagentaCLOUD',
			$this->getHtml(),
		);

		self::assertStringContainsString(
			'With the status mail for MagentaCLOUD',
			$this->getPlainText(),
		);

		self::assertStringContainsString(
			'href="' . self::HELP_URL . '"',
			$this->getHtml(),
		);

		self::assertStringContainsString(
			self::HELP_URL,
			$this->getPlainText(),
		);
	}

	public function testClosingDoesNotAddContent(): void {
		$this->template
			->expects(self::never())
			->method('addBodyText');

		$this->template
			->expects(self::never())
			->method('addFooter');

		$this->provider->writeClosing($this->template);

		self::assertSame([], $this->bodyTexts);
	}

	public function testOptOutDoesNotAddContent(): void {
		$notification = $this->createMock(
			NotificationTracker::class,
		);

		$this->template
			->expects(self::never())
			->method('addBodyText');

		$this->template
			->expects(self::never())
			->method('addFooter');

		$this->provider->writeOptOutMessage(
			$this->template,
			$notification,
		);

		self::assertSame([], $this->bodyTexts);
	}

	public function testCompleteMonthlyStatusMessage(): void {
		$this->provider->setUser($this->user);

		$this->provider->writeStorageSpaceLeft(
			$this->template,
			$this->storageInfo(
				100 * self::GB,
				25 * self::GB,
				25,
			),
		);

		$this->provider->writeShareMessage(
			$this->template,
			12,
		);

		$this->provider->writeGenericMessage(
			$this->template,
			$this->user,
			MessageProvider::DEFAULT_MESSAGE,
		);

		self::assertCount(2, $this->bodyTexts);

		$html = $this->getHtml();
		$plain = $this->getPlainText();

		self::assertStringContainsString(
			'class="monthly-details"',
			$html,
		);

		self::assertStringContainsString(
			'<strong>75 %</strong>',
			$html,
		);

		self::assertStringContainsString(
			'You have shared 12 items.',
			$html,
		);

		self::assertStringContainsString(
			'Storage space: 25 GB used.',
			$plain,
		);

		self::assertStringContainsString(
			'Hello Test User,',
			$plain,
		);

		self::assertStringContainsString(
			'Your Telekom',
			$plain,
		);

		self::assertSame(
			substr_count($html, '<table'),
			substr_count($html, '</table>'),
		);

		self::assertSame(
			substr_count($html, '<div'),
			substr_count($html, '</div>'),
		);

		self::assertSame(
			substr_count($html, '<td'),
			substr_count($html, '</td>'),
		);

		self::assertSame(
			substr_count($html, '<tr'),
			substr_count($html, '</tr>'),
		);
	}

	public function testStorageSectionIsDeferredUntilShareMessage(): void {
		$this->provider->writeStorageSpaceLeft(
			$this->template,
			$this->storageInfo(
				100 * self::GB,
				25 * self::GB,
				25,
			),
		);

		self::assertSame([], $this->bodyTexts);

		$this->provider->writeShareMessage(
			$this->template,
			12,
		);

		self::assertCount(1, $this->bodyTexts);

		$html = $this->getHtml();
		$plain = $this->getPlainText();

		self::assertStringContainsString(
			'class="monthly-details"',
			$html,
		);

		self::assertStringContainsString(
			'<strong>75 %</strong>',
			$html,
		);

		self::assertStringContainsString(
			'You have shared 12 items.',
			$html,
		);

		self::assertStringContainsString(
			'Storage space: 25 GB used.',
			$plain,
		);

		self::assertStringContainsString(
			'You have shared 12 items.',
			$plain,
		);
	}

	public function testStorageSectionIsFlushedOnClosing(): void {
		$this->provider->writeStorageWarning(
			$this->template,
			$this->storageInfo(
				100 * self::GB,
				95 * self::GB,
				95,
			),
		);

		self::assertSame([], $this->bodyTexts);

		$this->provider->writeClosing($this->template);

		self::assertCount(1, $this->bodyTexts);

		$html = $this->getHtml();
		$plain = $this->getPlainText();

		self::assertStringContainsString(
			'<strong>95 %</strong>',
			$html,
		);

		self::assertStringContainsString(
			'Your storage usage is high.',
			$html,
		);

		self::assertStringContainsString(
			'Storage space: 95 GB used.',
			$plain,
		);

		self::assertStringNotContainsString(
			self::SHARE_URL,
			$html,
		);

		foreach (['table', 'div', 'td', 'tr'] as $tag) {
			self::assertSame(
				substr_count($html, '<' . $tag),
				substr_count($html, '</' . $tag . '>'),
				'Unbalanced HTML tag: ' . $tag,
			);
		}
	}

	public function testPendingStorageSectionIsNotRenderedTwice(): void {
		$this->provider->writeStorageSpaceLeft(
			$this->template,
			$this->storageInfo(
				100 * self::GB,
				25 * self::GB,
				25,
			),
		);

		$this->provider->writeClosing($this->template);

		self::assertCount(1, $this->bodyTexts);

		$firstHtml = $this->getHtml();
		$firstPlain = $this->getPlainText();

		$this->provider->writeClosing($this->template);

		self::assertCount(1, $this->bodyTexts);
		self::assertSame($firstHtml, $this->getHtml());
		self::assertSame($firstPlain, $this->getPlainText());
	}

	public function testClosingDoesNotRepeatRenderedMonthlyDetails(): void {
		$this->provider->writeStorageSpaceLeft(
			$this->template,
			$this->storageInfo(
				100 * self::GB,
				25 * self::GB,
				25,
			),
		);

		$this->provider->writeShareMessage(
			$this->template,
			12,
		);

		self::assertCount(1, $this->bodyTexts);

		$html = $this->getHtml();
		$plain = $this->getPlainText();

		$this->provider->writeClosing($this->template);

		self::assertCount(1, $this->bodyTexts);
		self::assertSame($html, $this->getHtml());
		self::assertSame($plain, $this->getPlainText());
	}

	public function testPendingStorageSectionsAreIsolatedPerTemplate(): void {
		$secondTemplate = $this->createMock(IEMailTemplate::class);

		$secondBodyTexts = [];

		$secondTemplate
			->method('addBodyText')
			->willReturnCallback(
				static function (
					string $html,
					$plainText = '',
				) use (&$secondBodyTexts): void {
					$secondBodyTexts[] = [
						'html' => $html,
						'plain' => $plainText,
					];
				},
			);

		$this->provider->writeStorageSpaceLeft(
			$this->template,
			$this->storageInfo(
				100 * self::GB,
				25 * self::GB,
				25,
			),
		);

		$this->provider->writeStorageWarning(
			$secondTemplate,
			$this->storageInfo(
				100 * self::GB,
				95 * self::GB,
				95,
			),
		);

		self::assertSame([], $this->bodyTexts);
		self::assertSame([], $secondBodyTexts);

		$this->provider->writeShareMessage(
			$secondTemplate,
			42,
		);

		self::assertSame([], $this->bodyTexts);
		self::assertCount(1, $secondBodyTexts);

		$this->provider->writeShareMessage(
			$this->template,
			12,
		);

		self::assertCount(1, $this->bodyTexts);
		self::assertCount(1, $secondBodyTexts);

		$firstHtml = $this->getHtml();
		$firstPlain = $this->getPlainText();

		$secondHtml = $secondBodyTexts[0]['html'];
		$secondPlain = $secondBodyTexts[0]['plain'];

		self::assertStringContainsString(
			'<strong>75 %</strong>',
			$firstHtml,
		);

		self::assertStringContainsString(
			'<strong>95 %</strong>',
			$secondHtml,
		);

		self::assertStringContainsString(
			'Storage space: 25 GB used.',
			$firstPlain,
		);

		self::assertStringContainsString(
			'Storage space: 95 GB used.',
			$secondPlain,
		);

		self::assertStringContainsString(
			'You have shared 12 items.',
			$firstHtml,
		);

		self::assertStringContainsString(
			'You have shared 42 items.',
			$secondHtml,
		);

		self::assertStringNotContainsString(
			'You have shared 42 items.',
			$firstHtml,
		);

		self::assertStringNotContainsString(
			'You have shared 12 items.',
			$secondHtml,
		);

		$this->provider->writeClosing($this->template);
		$this->provider->writeClosing($secondTemplate);

		self::assertCount(1, $this->bodyTexts);
		self::assertCount(1, $secondBodyTexts);
	}

	public function testStandaloneShareMessageHasBalancedHtml(): void {
		$this->provider->writeShareMessage(
			$this->template,
			12,
		);

		self::assertCount(1, $this->bodyTexts);

		$html = $this->getHtml();

		self::assertStringContainsString(
			'You have shared 12 items.',
			$html,
		);

		self::assertStringContainsString(
			self::SHARE_URL,
			$html,
		);

		foreach (['table', 'div', 'td', 'tr'] as $tag) {
			self::assertSame(
				substr_count($html, '<' . $tag),
				substr_count($html, '</' . $tag . '>'),
				'Unbalanced HTML tag: ' . $tag,
			);
		}
	}

	/**
	 * @dataProvider localizedStorageValueProvider
	 */
	public function testLocalizedStorageValues(
		string $language,
		int $usedBytes,
		string $expectedValue,
		string $unexpectedValue,
	): void {
		$user = $this->createMock(IUser::class);

		$this->userLanguageOverride = $language;

		$this->provider->setUser($user);

		$this->provider->writeStorageSpaceLeft(
			$this->template,
			$this->storageInfo(
				self::GB,
				$usedBytes,
				50,
			),
		);

		$this->provider->writeClosing($this->template);

		self::assertCount(1, $this->bodyTexts);

		$html = $this->getHtml();
		$plain = $this->getPlainText();

		self::assertStringContainsString(
			'>' . $expectedValue . '</span>',
			$html,
		);

		self::assertStringContainsString(
			'Storage space: ' . $expectedValue . ' MB used.',
			$plain,
		);

		self::assertStringNotContainsString(
			'>' . $unexpectedValue . '</span>',
			$html,
		);

		self::assertStringNotContainsString(
			'Storage space: ' . $unexpectedValue . ' MB used.',
			$plain,
		);
	}

	public static function localizedStorageValueProvider(): array {
		return [
			'German' => [
				'de',
				self::MB + self::MB / 2,
				'1,5',
				'1.5',
			],
			'German Germany' => [
				'de_DE',
				self::MB + self::MB / 2,
				'1,5',
				'1.5',
			],
			'German hyphenated locale' => [
				'de-DE',
				self::MB + self::MB / 2,
				'1,5',
				'1.5',
			],
			'English' => [
				'en',
				self::MB + self::MB / 2,
				'1.5',
				'1,5',
			],
			'British English' => [
				'en_GB',
				self::MB + self::MB / 2,
				'1.5',
				'1,5',
			],
			'American English' => [
				'en_US',
				self::MB + self::MB / 2,
				'1.5',
				'1,5',
			],
			'German integer value' => [
				'de_DE',
				50 * self::MB,
				'50',
				'50,0',
			],
			'English integer value' => [
				'en_GB',
				50 * self::MB,
				'50',
				'50.0',
			],
		];
	}

	/**
	 * @dataProvider templateLanguageProvider
	 */
	public function testTemplateLanguageIsApplied(
		string $language,
	): void {
		$user = $this->createMock(IUser::class);

		$this->userLanguageOverride = $language;

		$template = $this->createMock(EMailTemplate::class);

		$template
			->expects(self::once())
			->method('setLanguage')
			->with($language);

		$this->provider->setUser($user);

		$this->provider->writeStorageSpaceLeft(
			$template,
			$this->storageInfo(
				100 * self::GB,
				25 * self::GB,
				25,
			),
		);

		$this->provider->writeClosing($template);
	}

	public static function templateLanguageProvider(): array {
		return [
			'German' => ['de'],
			'German Germany' => ['de_DE'],
			'English' => ['en'],
			'British English' => ['en_GB'],
		];
	}

	public function testTemplateLanguageIsNotOverriddenWithoutUser(): void {
		$template = $this->createMock(
			EMailTemplate::class,
		);

		$template
			->expects(self::never())
			->method('setLanguage');

		$this->provider->writeStorageSpaceLeft(
			$template,
			$this->storageInfo(
				100 * self::GB,
				25 * self::GB,
				25,
			),
		);

		$this->provider->writeClosing($template);
	}

	public function testTemplateLanguageChangesBetweenRecipients(): void {
		$germanUser = $this->createMock(IUser::class);

		$englishTemplate = $this->createMock(
			EMailTemplate::class,
		);

		$germanTemplate = $this->createMock(
			EMailTemplate::class,
		);

		$englishTemplate
			->expects(self::once())
			->method('setLanguage')
			->with('en');

		$germanTemplate
			->expects(self::once())
			->method('setLanguage')
			->with('de');

		$this->provider->setUser($this->user);

		$this->provider->writeStorageSpaceLeft(
			$englishTemplate,
			$this->storageInfo(
				100 * self::GB,
				25 * self::GB,
				25,
			),
		);

		$this->provider->writeClosing($englishTemplate);

		$this->provider->setUser($germanUser);

		$this->provider->writeStorageSpaceLeft(
			$germanTemplate,
			$this->storageInfo(
				100 * self::GB,
				50 * self::GB,
				50,
			),
		);

		$this->provider->writeClosing($germanTemplate);
	}
}
