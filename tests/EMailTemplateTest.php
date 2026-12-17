<?php

declare(strict_types=1);

/**
 * SPDX-FileCopyrightText: 2017 Morris Jobke <hey@morrisjobke.de>
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

namespace OCA\NmcEmailTemplate\Tests;

use OCA\NmcEmailTemplate\EMailTemplate;
use OCP\Defaults;
use OCP\IL10N;
use OCP\IURLGenerator;
use OCP\L10N\IFactory;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;

class EMailTemplateTest extends TestCase {
	private const BASE_URL = 'https://magentacloud.example.com';

	private Defaults&MockObject $defaults;
	private IURLGenerator&MockObject $urlGenerator;
	private IFactory&MockObject $l10nFactory;
	private IL10N&MockObject $l10n;

	protected function setUp(): void {
		parent::setUp();

		$this->defaults = $this->createMock(Defaults::class);
		$this->urlGenerator = $this->createMock(IURLGenerator::class);
		$this->l10nFactory = $this->createMock(IFactory::class);
		$this->l10n = $this->createMock(IL10N::class);

		$this->defaults
			->method('getName')
			->willReturn('MagentaCLOUD');

		$this->defaults
			->method('getDefaultColorPrimary')
			->willReturn('#e20074');

		$this->defaults
			->method('getDefaultTextColorPrimary')
			->willReturn('#ffffff');

		$this->urlGenerator
			->method('getAbsoluteURL')
			->willReturnCallback(
				static function (string $url): string {
					if (preg_match('~^https?://~i', $url) === 1) {
						return $url;
					}

					return self::BASE_URL . '/' . ltrim($url, '/');
				}
			);

		$this->urlGenerator
			->method('imagePath')
			->willReturnCallback(
				static fn (string $app, string $file): string
					=> '/customapps/' . $app . '/img/' . $file
			);

		$this->urlGenerator
			->method('linkToRouteAbsolute')
			->willReturnCallback(
				static function (string $route, array $parameters = []): string {
					$view = $parameters['view'] ?? '';

					return self::BASE_URL
						. '/index.php/apps/files/'
						. $view;
				}
			);

		$this->l10n
			->method('t')
			->willReturnCallback(
				static function (string $text, $parameters = []): string {
					if ($parameters === [] || $parameters === null) {
						return $text;
					}

					return vsprintf($text, (array)$parameters);
				}
			);

		$this->l10n
			->method('getLanguageCode')
			->willReturn('en');

		$this->l10nFactory
			->method('findLanguage')
			->willReturn('en');

		$this->l10nFactory
			->method('get')
			->willReturn($this->l10n);
	}

	private function createTemplate(
		string $emailId = 'settings.TestEmail',
		array $data = [],
		string $language = 'en',
	): EMailTemplate {
		$template = new EMailTemplate(
			$this->defaults,
			$this->urlGenerator,
			$this->l10nFactory,
			null,
			null,
			$emailId,
			$data,
		);

		$template->setLanguage($language);

		return $template;
	}

	private function assertCompleteHtml(string $html): void {
		self::assertStringContainsString('<html', $html);
		self::assertStringContainsString('</html>', $html);
		self::assertStringContainsString('<body', $html);
		self::assertStringContainsString('</body>', $html);

		self::assertSame(1, substr_count($html, '</html>'));
		self::assertSame(1, substr_count($html, '</body>'));

		self::assertStringNotContainsString('{{logoUrl}}', $html);
	}

	public function testSubject(): void {
		$template = $this->createTemplate();

		$template->setSubject('MagentaCLOUD Test');

		self::assertSame(
			'MagentaCLOUD Test',
			$template->renderSubject(),
		);
	}

	public function testDefaultHeader(): void {
		$template = $this->createTemplate();

		$template->addHeader();

		$html = $template->renderHtml();

		self::assertStringContainsString('class="header"', $html);
		self::assertStringContainsString('tlogocarrier.png', $html);
		self::assertStringContainsString('#e20074', $html);
		self::assertStringContainsString('Telekom', $html);

		$this->assertCompleteHtml($html);
	}

	public function testHeaderIsOnlyAddedOnce(): void {
		$template = $this->createTemplate();

		$template->addHeader();
		$template->addHeader();

		self::assertSame(
			1,
			substr_count($template->renderHtml(), 'class="header"'),
		);
	}

	public function testDefaultFooter(): void {
		$template = $this->createTemplate();

		$template->addHeader();
		$template->addBodyText('Test message');

		$html = $template->renderHtml();
		$text = $template->renderText();

		foreach ([$html, $text] as $content) {
			self::assertStringContainsString(
				'© Telekom Deutschland GmbH',
				$content,
			);

			self::assertStringContainsString(
				'https://www.telekom.de/impressum',
				$content,
			);

			self::assertStringContainsString(
				'https://static.magentacloud.de/licences/webui.htm',
				$content,
			);

			self::assertStringContainsString(
				'https://static.magentacloud.de/privacy/datenschutzhinweise_web.htm',
				$content,
			);

			self::assertStringContainsString(
				'https://cloud.telekom-dienste.de/hilfe',
				$content,
			);
		}

		$this->assertCompleteHtml($html);
	}

	public function testFooterIsOnlyAddedOnce(): void {
		$template = $this->createTemplate();

		$template->addHeader();
		$template->addBodyText('Test message');
		$template->addFooter();
		$template->addFooter();

		self::assertSame(
			1,
			substr_count(
				$template->renderHtml(),
				'© Telekom Deutschland GmbH',
			),
		);

		self::assertSame(
			1,
			substr_count(
				$template->renderText(),
				'© Telekom Deutschland GmbH',
			),
		);
	}

	public function testAdditionalFooterText(): void {
		$template = $this->createTemplate();

		$template->addFooter('First line<br>Second line');

		self::assertStringContainsString(
			'First line<br>Second line',
			$template->renderHtml(),
		);

		self::assertStringContainsString(
			'First line' . PHP_EOL . 'Second line',
			$template->renderText(),
		);
	}

	public function testTestEmail(): void {
		$template = $this->createTemplate();

		$template->setSubject('MagentaCLOUD Test');
		$template->addHeader();
		$template->addHeading('Test email');
		$template->addBodyText('This is a test email.');
		$template->addBodyButton(
			'Open MagentaCLOUD',
			self::BASE_URL,
		);

		$html = $template->renderHtml();
		$text = $template->renderText();

		self::assertSame(
			'MagentaCLOUD Test',
			$template->renderSubject(),
		);

		foreach ([$html, $text] as $content) {
			self::assertStringContainsString('Test email', $content);
			self::assertStringContainsString(
				'This is a test email.',
				$content,
			);
			self::assertStringContainsString(
				'Open MagentaCLOUD',
				$content,
			);
			self::assertStringContainsString(self::BASE_URL, $content);
		}

		$this->assertCompleteHtml($html);
	}

	public function testRenderingIsIdempotent(): void {
		$template = $this->createTemplate();

		$template->addHeader();
		$template->addHeading('Test email');
		$template->addBodyText('Test message');

		$html = $template->renderHtml();
		$text = $template->renderText();

		self::assertSame($html, $template->renderHtml());
		self::assertSame($text, $template->renderText());

		$this->assertCompleteHtml($html);
	}

	public function testRenderingPlainTextFirst(): void {
		$template = $this->createTemplate();

		$template->addHeader();
		$template->addBodyText('Test message');

		$text = $template->renderText();
		$html = $template->renderHtml();

		self::assertStringContainsString('Test message', $text);
		self::assertStringContainsString('Test message', $html);

		self::assertSame($text, $template->renderText());
		self::assertSame($html, $template->renderHtml());

		$this->assertCompleteHtml($html);
	}

	public function testBodyTextIsEscaped(): void {
		$template = $this->createTemplate();

		$input = '<script>alert("test")</script>';

		$template->addBodyText($input);

		$html = $template->renderHtml();
		$text = $template->renderText();

		self::assertStringNotContainsString('<script>', $html);
		self::assertStringContainsString('&lt;script&gt;', $html);
		self::assertStringContainsString($input, $text);
	}

	public function testExplicitHtmlBodyText(): void {
		$template = $this->createTemplate();

		$template->addBodyText(
			'<strong>Important message</strong>',
			'Important message',
		);

		self::assertStringContainsString(
			'<strong>Important message</strong>',
			$template->renderHtml(),
		);

		self::assertStringContainsString(
			'Important message',
			$template->renderText(),
		);

		self::assertStringNotContainsString(
			'<strong>',
			$template->renderText(),
		);
	}

	public function testPlainTextCanBeSuppressed(): void {
		$template = $this->createTemplate();

		$template->addBodyText('HTML only message', false);

		self::assertStringContainsString(
			'HTML only message',
			$template->renderHtml(),
		);

		self::assertStringNotContainsString(
			'HTML only message',
			$template->renderText(),
		);
	}

	public function testWelcomeEmail(): void {
		$template = $this->createTemplate(
			'settings.Welcome',
			[
				'displayname' => 'Max Mustermann',
			],
		);

		$template->addHeader();
		$template->addHeading('Welcome');
		$template->addBodyText('Welcome to MagentaCLOUD');

		$html = $template->renderHtml();

		self::assertSame(
			'Welcome to the MagentaCLOUD',
			$template->renderSubject(),
		);

		self::assertStringContainsString('Max Mustermann', $html);
		self::assertStringContainsString('welcome-banner.png', $html);
		self::assertStringContainsString('Open MagentaCLOUD', $html);

		$this->assertCompleteHtml($html);
	}

	public function testWelcomeEmailIsOnlyRenderedOnce(): void {
		$template = $this->createTemplate(
			'settings.Welcome',
			[
				'displayname' => 'Max Mustermann',
			],
		);

		$template->addHeader();
		$template->addHeading('Welcome');
		$template->addBodyText('First message');
		$template->addBodyText('Second message');

		self::assertSame(
			1,
			substr_count(
				$template->renderHtml(),
				'welcome-banner.png',
			),
		);
	}

	public function testWelcomeDisplayNameIsEscaped(): void {
		$template = $this->createTemplate(
			'settings.Welcome',
			[
				'displayname' => '<script>alert(1)</script>',
			],
		);

		$template->addHeader();
		$template->addHeading('Welcome');
		$template->addBodyText('Welcome message');

		$html = $template->renderHtml();

		self::assertStringNotContainsString('<script>', $html);
		self::assertStringContainsString('&lt;script&gt;', $html);
	}

	/**
	 * @dataProvider quotaWarningProvider
	 */
	public function testQuotaWarning(
		int $percentage,
		string $expectedSubject,
		string $expectedHeading,
	): void {
		$quotaBytes = 100 * 1024 ** 3;
		$usedBytes = (int)($quotaBytes * $percentage / 100);

		$template = $this->createTemplate(
			'quota_warning.Notification',
			[
				'displayName' => 'Max Mustermann',
				'quota' => $percentage,
				'quotaBytes' => $quotaBytes,
				'used' => $usedBytes,
			],
		);

		$template->addHeader();
		$template->addHeading('Storage warning');
		$template->addBodyText('Your storage quota is nearly full.');

		$html = $template->renderHtml();

		self::assertSame(
			$expectedSubject,
			$template->renderSubject(),
		);

		self::assertStringContainsString($expectedHeading, $html);
		self::assertStringContainsString('Max Mustermann', $html);
		self::assertStringContainsString('Expand storage', $html);
		self::assertStringContainsString('Empty recycle bin', $html);
		self::assertStringContainsString(
			'https://cloud.telekom-dienste.de/tarife',
			$html,
		);

		$this->assertCompleteHtml($html);
	}

	public static function quotaWarningProvider(): array {
		return [
			'90 percent' => [
				90,
				'Nearing your storage quota',
				'Quota warning',
			],
			'95 percent' => [
				95,
				'Nearing your storage quota',
				'Quota warning',
			],
			'99 percent' => [
				99,
				'Nearing your storage quota',
				'Quota warning',
			],
			'100 percent' => [
				100,
				'Your storage quota is full',
				'Storage full',
			],
			'quota exceeded' => [
				110,
				'Your storage quota is full',
				'Storage full',
			],
		];
	}

	public function testEmailVerification(): void {
		$link = self::BASE_URL . '/verify/token123';

		$template = $this->createTemplate(
			'core.EmailVerification',
			[
				'link' => $link,
			],
		);

		$template->addHeader();
		$template->addHeading('Email verification');
		$template->addBodyText('Confirm your email address.');
		$template->addBodyButton('Confirm your email', $link);

		$html = $template->renderHtml();
		$text = $template->renderText();

		self::assertSame(
			'MagentaCLOUD email verification',
			$template->renderSubject(),
		);

		self::assertStringContainsString('Confirm your email', $html);
		self::assertStringContainsString($link, $html);
		self::assertStringContainsString($link, $text);

		$this->assertCompleteHtml($html);
	}

	/**
	 * @dataProvider shareRecipientProvider
	 */
	public function testShareRecipientNotification(
		string $emailId,
		bool $withNote,
	): void {
		$link = self::BASE_URL . '/s/testshare';

		$template = $this->createTemplate(
			$emailId,
			[
				'shareWithDisplayName' => 'Max Mustermann',
				'initiator' => 'Erika Mustermann',
				'filename' => 'document.pdf',
				'link' => $link,
			],
		);

		$template->setSubject('New share');
		$template->addHeader();
		$template->addHeading('A file has been shared with you');
		$template->addBodyText(
			'Erika Mustermann shared document.pdf with you.',
		);

		$template->addBodyListItem(
			'document.pdf',
			'File',
		);

		if ($withNote) {
			$template->addBodyListItem(
				'Please review this document.',
				'Note',
			);
		}

		$template->addBodyButton('Open share', $link);

		$html = $template->renderHtml();
		$text = $template->renderText();

		self::assertStringContainsString('Max Mustermann', $html);

		foreach ([$html, $text] as $content) {
			self::assertStringContainsString(
				'Erika Mustermann',
				$content,
			);

			self::assertStringContainsString('document.pdf', $content);
			self::assertStringContainsString('Open share', $content);
			self::assertStringContainsString($link, $content);

			if ($withNote) {
				self::assertStringContainsString(
					'Please review this document.',
					$content,
				);
			} else {
				self::assertStringNotContainsString(
					'Please review this document.',
					$content,
				);
			}
		}

		$this->assertCompleteHtml($html);
	}

	public static function shareRecipientProvider(): array {
		return [
			'internal share with note' => [
				'files_sharing.RecipientNotification',
				true,
			],
			'internal share without note' => [
				'files_sharing.RecipientNotification',
				false,
			],
			'external share with note' => [
				'sharebymail.RecipientNotification',
				true,
			],
			'external share without note' => [
				'sharebymail.RecipientNotification',
				false,
			],
		];
	}

	/**
	 * @dataProvider shareNoteProvider
	 */
	public function testShareNote(string $emailId): void {
		$template = $this->createTemplate($emailId);

		$template->addHeader();
		$template->addHeading('New note');
		$template->addBodyText('Please review this document.');

		$html = $template->renderHtml();
		$text = $template->renderText();

		foreach ([$html, $text] as $content) {
			self::assertStringContainsString('New note', $content);
			self::assertStringContainsString(
				'Please review this document.',
				$content,
			);
		}

		$this->assertCompleteHtml($html);
	}

	public static function shareNoteProvider(): array {
		return [
			'internal share note' => [
				'defaultShareProvider.sendNote',
			],
			'external share note' => [
				'shareByMail.sendNote',
			],
		];
	}

	/**
	 * @dataProvider activityNotificationProvider
	 */
	public function testActivityNotification(
		array $data,
		string $expectedSubject,
	): void {
		$template = $this->createTemplate(
			'activity.Notification',
			$data,
		);

		$template->addHeader();
		$template->addHeading('Activity notification');
		$template->addBodyText('Recent activities');
		$template->addBodyListItem(
			'document.pdf was uploaded',
			'Today',
		);

		$html = $template->renderHtml();
		$text = $template->renderText();

		self::assertSame(
			$expectedSubject,
			$template->renderSubject(),
		);

		self::assertStringContainsString('Max Mustermann', $html);

		foreach ([$html, $text] as $content) {
			self::assertStringContainsString(
				'document.pdf was uploaded',
				$content,
			);
		}

		$this->assertCompleteHtml($html);
	}

	public static function activityNotificationProvider(): array {
		return [
			'regular notification' => [
				[
					'displayname' => 'Max Mustermann',
				],
				'Activity notification for MagentaCLOUD',
			],
			'daily summary' => [
				[
					'displayname' => 'Max Mustermann',
					'dailyActivity' => true,
				],
				'Daily activity summary for MagentaCLOUD',
			],
		];
	}

	public function testMonthlyStatusEmailTemplate(): void {
		$template = $this->createTemplate('quote.notification');

		$template->addHeader();
		$template->addHeading('Your storage overview');
		$template->addBodyText(
			'<strong>Storage used: 50 GB</strong>',
			'Storage used: 50 GB',
		);

		$html = $template->renderHtml();
		$text = $template->renderText();

		self::assertSame(
			'Your MagentaCLOUD status mail',
			$template->renderSubject(),
		);

		self::assertStringContainsString(
			'<strong>Storage used: 50 GB</strong>',
			$html,
		);

		self::assertStringContainsString(
			'Storage used: 50 GB',
			$text,
		);

		$this->assertCompleteHtml($html);
	}

	public function testMultipleButtons(): void {
		$template = $this->createTemplate('unknown.notification');

		$template->addHeader();
		$template->addBodyButtons(
			[
				[
					'text' => 'Open files',
					'url' => self::BASE_URL . '/files',
				],
				[
					'text' => 'Open settings',
					'url' => self::BASE_URL . '/settings',
				],
			],
			'Available actions',
		);

		$html = $template->renderHtml();
		$text = $template->renderText();

		foreach ([$html, $text] as $content) {
			self::assertStringContainsString(
				'Available actions',
				$content,
			);
			self::assertStringContainsString('Open files', $content);
			self::assertStringContainsString('Open settings', $content);
			self::assertStringContainsString(
				self::BASE_URL . '/files',
				$content,
			);
			self::assertStringContainsString(
				self::BASE_URL . '/settings',
				$content,
			);
		}

		$this->assertCompleteHtml($html);
	}

	public function testSuppressedCoreButtons(): void {
		$template = $this->createTemplate('quote.notification');

		$template->addHeader();
		$template->addBodyText('Storage overview');
		$template->addBodyButton(
			'Core button',
			self::BASE_URL . '/core-button',
		);

		self::assertStringNotContainsString(
			'Core button',
			$template->renderHtml(),
		);

		self::assertStringContainsString(
			'Core button',
			$template->renderText(),
		);

		self::assertStringContainsString(
			self::BASE_URL . '/core-button',
			$template->renderText(),
		);
	}

	public function testUnknownEmailIdFallsBackToCore(): void {
		$template = $this->createTemplate('unknown.notification');

		$template->setSubject('Unknown notification');
		$template->addHeader();
		$template->addHeading('Notification heading');
		$template->addBodyText('Notification content');
		$template->addBodyButton(
			'Open notification',
			self::BASE_URL . '/notification',
		);

		$html = $template->renderHtml();
		$text = $template->renderText();

		self::assertSame(
			'Unknown notification',
			$template->renderSubject(),
		);

		foreach ([$html, $text] as $content) {
			self::assertStringContainsString(
				'Notification heading',
				$content,
			);
			self::assertStringContainsString(
				'Notification content',
				$content,
			);
			self::assertStringContainsString(
				'Open notification',
				$content,
			);
		}

		$this->assertCompleteHtml($html);
	}

	/**
	 * @dataProvider languageProvider
	 */
	public function testHtmlLanguage(string $language): void {
		$template = $this->createTemplate(
			'settings.TestEmail',
			[],
			$language,
		);

		$template->addHeader();
		$template->addBodyText('Test message');

		$html = $template->renderHtml();

		self::assertStringContainsString(
			'lang="' . $language . '"',
			$html,
		);

		self::assertStringContainsString(
			'xml:lang="' . $language . '"',
			$html,
		);
	}

	public static function languageProvider(): array {
		return [
			'German' => ['de'],
			'English' => ['en'],
		];
	}

	public function testContentCannotBeAddedAfterFooter(): void {
		$template = $this->createTemplate();

		$template->addHeader();
		$template->addBodyText('Original message');
		$template->addFooter();

		$html = $template->renderHtml();
		$text = $template->renderText();

		$template->addHeading('Late heading');
		$template->addBodyText('Late message');
		$template->addBodyButton(
			'Late button',
			self::BASE_URL,
		);

		self::assertSame($html, $template->renderHtml());
		self::assertSame($text, $template->renderText());
	}

	private function createInlineImageTemplate(
		?string $logoPath,
	): EMailTemplate {
		$template = $this->getMockBuilder(EMailTemplate::class)
			->setConstructorArgs([
				$this->defaults,
				$this->urlGenerator,
				$this->l10nFactory,
				null,
				null,
				'settings.TestEmail',
				[],
			])
			->onlyMethods(['resolveLogoPath'])
			->getMock();

		$template
			->method('resolveLogoPath')
			->willReturn($logoPath);

		$template->setLanguage('en');

		return $template;
	}

	private function createTemporaryLogo(string $content): string {
		$path = tempnam(sys_get_temp_dir(), 'nmc-logo-');

		if ($path === false) {
			throw new \RuntimeException(
				'Could not create temporary logo file',
			);
		}

		if (file_put_contents($path, $content) === false) {
			unlink($path);

			throw new \RuntimeException(
				'Could not write temporary logo file',
			);
		}

		return $path;
	}

	public function testInlineImagesWithoutHeader(): void {
		$template = $this->createInlineImageTemplate(null);

		$template->addBodyText('Test message');

		self::assertSame(
			$template->renderHtml(),
			$template->renderHtmlWithInlineImages(),
		);

		self::assertSame([], $template->getInlineImages());
	}

	public function testInlineLogoIsEmbedded(): void {
		$content = base64_decode(
			'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+aXioAAAAASUVORK5CYII=',
			true,
		);

		self::assertNotFalse($content);

		$logoPath = $this->createTemporaryLogo($content);

		try {
			$template = $this->createInlineImageTemplate($logoPath);

			$template->addHeader();
			$template->addBodyText('Test message');

			$html = $template->renderHtmlWithInlineImages();

			self::assertStringContainsString(
				'src="cid:logo"',
				$html,
			);

			self::assertStringNotContainsString(
				'tlogocarrier.png',
				$html,
			);

			self::assertSame(
				[
					[
						'name' => 'logo',
						'content' => $content,
						'mimeType' => 'image/png',
					],
				],
				$template->getInlineImages(),
			);

			$this->assertCompleteHtml($html);
		} finally {
			unlink($logoPath);
		}
	}

	public function testInlineRenderingPreservesRegularHtml(): void {
		$logoPath = $this->createTemporaryLogo('test-image');

		try {
			$template = $this->createInlineImageTemplate($logoPath);

			$template->addHeader();
			$template->addBodyText('Test message');

			$regularHtml = $template->renderHtml();
			$plainText = $template->renderText();

			$inlineHtml = $template->renderHtmlWithInlineImages();

			self::assertStringContainsString(
				'tlogocarrier.png',
				$regularHtml,
			);

			self::assertStringNotContainsString(
				'src="cid:logo"',
				$regularHtml,
			);

			self::assertStringContainsString(
				'src="cid:logo"',
				$inlineHtml,
			);

			self::assertSame(
				$regularHtml,
				$template->renderHtml(),
			);

			self::assertSame(
				$plainText,
				$template->renderText(),
			);
		} finally {
			unlink($logoPath);
		}
	}

	public function testRepeatedInlineRenderingIsIdempotent(): void {
		$logoPath = $this->createTemporaryLogo('test-image');

		try {
			$template = $this->createInlineImageTemplate($logoPath);

			$template->addHeader();
			$template->addBodyText('Test message');

			$firstHtml = $template->renderHtmlWithInlineImages();
			$firstImages = $template->getInlineImages();

			$secondHtml = $template->renderHtmlWithInlineImages();
			$secondImages = $template->getInlineImages();

			self::assertSame($firstHtml, $secondHtml);
			self::assertSame($firstImages, $secondImages);
			self::assertCount(1, $secondImages);

			self::assertSame(
				1,
				substr_count($secondHtml, 'src="cid:logo"'),
			);
		} finally {
			unlink($logoPath);
		}
	}

	public function testInlineRenderingWithoutLogoPath(): void {
		$template = $this->createInlineImageTemplate(null);

		$template->addHeader();

		$html = $template->renderHtmlWithInlineImages();

		self::assertStringContainsString('tlogocarrier.png', $html);
		self::assertStringNotContainsString('src="cid:logo"', $html);
		self::assertSame([], $template->getInlineImages());
	}

	public function testInlineRenderingWithMissingLogoFile(): void {
		$logoPath = $this->createTemporaryLogo('test-image');

		unlink($logoPath);

		$template = $this->createInlineImageTemplate($logoPath);

		$template->addHeader();

		$html = $template->renderHtmlWithInlineImages();

		self::assertStringContainsString('tlogocarrier.png', $html);
		self::assertStringNotContainsString('src="cid:logo"', $html);
		self::assertSame([], $template->getInlineImages());
	}

	public function testInlineRenderingWithEmptyLogoFile(): void {
		$logoPath = $this->createTemporaryLogo('');

		try {
			$template = $this->createInlineImageTemplate($logoPath);

			$template->addHeader();

			$html = $template->renderHtmlWithInlineImages();

			self::assertStringContainsString(
				'tlogocarrier.png',
				$html,
			);

			self::assertStringNotContainsString(
				'src="cid:logo"',
				$html,
			);

			self::assertSame([], $template->getInlineImages());
		} finally {
			unlink($logoPath);
		}
	}

	public function testInlineImagesAreClearedWhenLogoDisappears(): void {
		$logoPath = $this->createTemporaryLogo('test-image');

		try {
			$template = $this->createInlineImageTemplate($logoPath);

			$template->addHeader();

			$firstHtml = $template->renderHtmlWithInlineImages();

			self::assertStringContainsString(
				'src="cid:logo"',
				$firstHtml,
			);

			self::assertCount(1, $template->getInlineImages());

			unlink($logoPath);

			$secondHtml = $template->renderHtmlWithInlineImages();

			self::assertStringContainsString(
				'tlogocarrier.png',
				$secondHtml,
			);

			self::assertStringNotContainsString(
				'src="cid:logo"',
				$secondHtml,
			);

			self::assertSame([], $template->getInlineImages());
		} finally {
			if (is_file($logoPath)) {
				unlink($logoPath);
			}
		}
	}
}
