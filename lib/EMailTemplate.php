<?php

declare(strict_types=1);

namespace OCA\NmcEmailTemplate;

use OC\Mail\EMailTemplate as ParentTemplate;
use OCP\App\IAppManager;
use OCP\IL10N;
use OCP\Server;

class EMailTemplate extends ParentTemplate {
	private const string APP_ID = 'nmc_email_template';
	private const string THEME_APP_ID = 'nmctheme';
	private const string LOGO_PATH = 'telekom/tlogocarrier.png';
	private const string LOGO_CID = 'logo';

	private const array INLINE_IMAGE_ASSETS = [
		'logo' => [
			'appId' => self::THEME_APP_ID,
			'path' => self::LOGO_PATH,
		],
		'shared' => [
			'appId' => self::THEME_APP_ID,
			'path' => 'email/shared.png',
		],
		'checkmark' => [
			'appId' => self::THEME_APP_ID,
			'path' => 'email/checkmark.png',
		],
		'mobile' => [
			'appId' => self::THEME_APP_ID,
			'path' => 'email/mobile.png',
		],
		'computer' => [
			'appId' => self::THEME_APP_ID,
			'path' => 'email/computer.png',
		],
		'welcome-banner' => [
			'appId' => self::APP_ID,
			'path' => 'welcome-banner.png',
		],
	];

	protected string $urlPath = '';
	protected string $bodyText = '%s';

	protected string $heading = <<<EOF
<table align="center" class="container main-heading float-center" style="margin:0 auto;background:0 0!important;border-collapse:collapse;border-spacing:0;float:none;padding:0;text-align:center;vertical-align:top;width:580px">
	<tbody>
		<tr style="padding:0;text-align:left;vertical-align:top;">
			<td style="-moz-hyphens:auto;-webkit-hyphens:auto;border-collapse:collapse!important;color:#0a0a0a;font-family:-apple-system,BlinkMacSystemFont,'Segoe UI',Roboto,Oxygen-Sans,Ubuntu,Cantarell,'Helvetica Neue',Arial,sans-serif;font-size:16px;font-weight:400;hyphens:auto;line-height:1.3;margin:0;padding:0;text-align:left;vertical-align:top;word-wrap:break-word">
				<h1 class="text-center" style="margin:20px 0 10px;color:inherit;font-family:-apple-system,BlinkMacSystemFont,'Segoe UI',Roboto,Oxygen-Sans,Ubuntu,Cantarell,'Helvetica Neue',Arial,sans-serif;font-size:24px;font-weight:400;line-height:1.3;padding:0;text-align:center;word-wrap:normal">%s</h1>
			</td>
		</tr>
	</tbody>
</table>
<table class="spacer float-center" style="margin:0 auto;border-collapse:collapse;border-spacing:0;float:none;padding:0;text-align:center;vertical-align:top;width:100%%">
	<tbody>
		<tr style="padding:0;text-align:left;vertical-align:top">
			<td height="36" style="border-collapse:collapse!important;font-size:40px;line-height:36px;margin:0;padding:0;">&#xA0;</td>
		</tr>
	</tbody>
</table>
EOF;

	protected string $head = <<<EOF
<!doctype html>
<html lang="en" xml:lang="en">
<head>
	<meta name="viewport" content="width=device-width">
	<meta http-equiv="Content-Type" content="text/html; charset=UTF-8">
	<title>MagentaCLOUD</title>
	<style>
	@media only screen and (max-width:620px) {
		table[class=body] h1 { font-size:28px!important; margin-bottom:10px!important; }
		table[class=body] .content { padding:0!important; }
		table[class=body] .container { padding:0!important; width:100%!important; }
		table[class=body] .main { border-left-width:0!important; border-radius:0!important; border-right-width:0!important; }
		table[class=body] .btn table { width:100%!important; }
		table[class=body] .btn a { width:100%!important; }
		table[class=body] .img-responsive { height:auto!important; max-width:100%!important; width:auto!important; }
		table[class=footer-section] .copy-right,
		table[class=footer-section] .footer-link { width:100%!important; float:left; text-align:center!important; box-sizing:border-box; padding-left:0!important; padding-right:0!important; }
		table[class=monthly-details] .monthly-storage { width:100%!important; float:left; padding:0!important; margin-bottom:16px; }
		table[class=quota-details] .quota-info { box-sizing:border-box; width:100%!important; float:left; }
		table[class=quota-details] .warning-info { text-align:center!important; }
		table[class=quota-details] .warning-info a { padding:12px!important; }
	}
	@media all {
		.ExternalClass { width:100%; }
		.ExternalClass,
		.ExternalClass p,
		.ExternalClass span,
		.ExternalClass font,
		.ExternalClass td,
		.ExternalClass div { line-height:100%; }
		.apple-link a { color:inherit!important; font-family:inherit!important; font-size:inherit!important; font-weight:inherit!important; line-height:inherit!important; text-decoration:none!important; }
		#MessageViewBody a { color:inherit; text-decoration:none; font-size:inherit; font-family:inherit; font-weight:inherit; line-height:inherit; }
		.btn-primary table td:hover { background-color:#e20074!important; }
		.btn-primary a:hover { background-color:#e20074!important; border-color:#e20074!important; }
	}
	</style>
</head>
<body style="background-color:#fff;font-family:sans-serif;-webkit-font-smoothing:antialiased;font-size:14px;line-height:1.4;margin:0;padding:0;-ms-text-size-adjust:100%;-webkit-text-size-adjust:100%;">
<table role="presentation" border="0" cellpadding="0" cellspacing="0" class="body" style="border-collapse:separate;mso-table-lspace:0pt;mso-table-rspace:0pt;width:100%;background-color:#fff;">
	<tr>
		<td style="font-family:sans-serif;font-size:14px;vertical-align:top;">&nbsp;</td>
		<td class="container" style="font-family:sans-serif;font-size:14px;display:block;margin:0 auto;max-width:600px;width:600px;">
EOF;

	protected string $tail = <<<EOF
		</td>
		<td style="font-family:sans-serif;font-size:14px;vertical-align:top;">&nbsp;</td>
	</tr>
</table>
</body>
</html>
EOF;

	protected string $header = <<<EOF
<div class="header" style="clear:both;text-align:center;width:100%;border-bottom:2px solid #e5e5e5;">
	<table role="presentation" border="0" cellpadding="0" cellspacing="0" style="border-collapse:separate;mso-table-lspace:0pt;mso-table-rspace:0pt;width:100%;">
		<tbody>
			<tr style="background:#e20074;">
				<td class="content-block" style="padding:16px 24px;">
					<img src="{{logoUrl}}" style="width:35px;" alt="Telekom">
				</td>
				<td style="width:100%;padding:16px 0;text-align:left;"></td>
			</tr>
		</tbody>
	</table>
	<table role="presentation" border="0" cellpadding="0" cellspacing="0" style="border-collapse:separate;mso-table-lspace:0pt;mso-table-rspace:0pt;width:100%;">
		<tbody>
			<tr>
				<td class="content-block" style="font-family:sans-serif;vertical-align:top;padding:10px 0 10px 24px;font-size:12px;">
					<p style="color:#191919;font-size:25px;text-align:left;font-weight:bold;margin:4px 0;">Magenta<span style="font-weight:normal;">CLOUD</span></p>
				</td>
			</tr>
		</tbody>
	</table>
</div>
EOF;

	protected string $bodyBegin = <<<EOF
<div class="content" style="box-sizing:border-box;display:block;margin:0 auto;max-width:600px;">
EOF;

	protected string $bodyEnd = <<<EOF
</div>
EOF;

	private string $shareNoteHeading = <<<EOF
<h1 style="margin:20px 0 10px;padding:0 24px;color:#191919;font-family:TeleNeo,sans-serif;font-size:16px;font-weight:400;line-height:1.3;text-align:left;word-wrap:normal">%s:</h1>
EOF;

	private string $shareNoteBodyBegin = <<<EOF
<div style="box-sizing:border-box;font-size:16px;font-family:TeleNeo,sans-serif;color:#191919;padding:0 24px 48px;">
EOF;

	private ?IL10N $nmcL10n = null;
	private ?string $nmcLanguage = null;
	private ?string $nmcLogoUrl = null;

	/** @var array<string, bool> */
	private array $renderedTemplates = [];

	private ?string $shareRecipientHeading = null;

	/** @var list<array{type: string, text: string, meta?: string}> */
	private array $shareRecipientContent = [];

	/** @var array{text: string, url: string}|null */
	private ?array $shareRecipientButton = null;

	private bool $shareRecipientRendered = false;

	public function setLanguage(string $language): void {
		$this->nmcLanguage = $language !== '' ? $language : null;
		$this->nmcL10n = null;
	}

	private function getL10n(): IL10N {
		if ($this->nmcL10n === null) {
			$language = $this->nmcLanguage
				?? $this->l10nFactory->findLanguage();

			$this->nmcL10n = $this->l10nFactory->get(
				self::APP_ID,
				$language !== '' ? $language : null,
			);
		}

		return $this->nmcL10n;
	}

	private function getUrlPath(): string {
		if ($this->urlPath === '') {
			$this->urlPath = rtrim(
				$this->urlGenerator->getAbsoluteURL('/'),
				'/',
			) . '/';
		}

		return $this->urlPath;
	}

	private function getImageUrl(string $appId, string $imagePath): string {
		return $this->urlGenerator->getAbsoluteURL(
			$this->urlGenerator->imagePath($appId, $imagePath),
		);
	}

	private function escape(string $value): string {
		return htmlspecialchars(
			$value,
			ENT_QUOTES | ENT_SUBSTITUTE,
			'UTF-8',
		);
	}

	private function toPlainText(string $value): string {
		$value = str_ireplace(
			['<br>', '<br/>', '<br />'],
			PHP_EOL,
			$value,
		);

		return trim(html_entity_decode(
			strip_tags($value),
			ENT_QUOTES | ENT_HTML5,
			'UTF-8',
		));
	}

	private function applyDocumentLanguage(string $html): string {
		$language = $this->nmcLanguage
			?? $this->l10nFactory->findLanguage();

		$language = str_replace('_', '-', $language);

		if ($language === '') {
			$language = 'en';
		}

		$language = $this->escape($language);

		return str_replace(
			'<html lang="en" xml:lang="en">',
			'<html lang="' . $language . '" xml:lang="' . $language . '">',
			$html,
		);
	}

	/**
	 * @param array<string, mixed> $variables
	 */
	private function renderTemplate(
		string $templateName,
		array $variables = [],
	): string {
		$templatePath = __DIR__ . '/../template/' . $templateName;

		if (!is_file($templatePath)) {
			throw new \RuntimeException(
				'Email template not found: ' . $templatePath,
			);
		}

		extract($variables, EXTR_SKIP);

		$template = include $templatePath;

		if (!is_string($template)) {
			throw new \UnexpectedValueException(
				'Email template must return a string: ' . $templatePath,
			);
		}

		return $template;
	}

	/**
	 * @param array<string, mixed> $variables
	 */
	private function appendTemplateOnce(
		string $key,
		string $templateName,
		array $variables,
	): void {
		if ($this->footerAdded || isset($this->renderedTemplates[$key])) {
			return;
		}

		$template = $this->renderTemplate($templateName, $variables);

		$this->ensureBodyListClosed();
		$this->ensureBodyIsOpened();

		$this->htmlBody .= $template;
		$this->renderedTemplates[$key] = true;
	}

	private function isShareNoteMail(): bool {
		return in_array($this->emailId, [
			'defaultShareProvider.sendNote',
			'shareByMail.sendNote',
		], true);
	}

	private function isShareRecipientMail(): bool {
		return in_array($this->emailId, [
			'sharebymail.RecipientNotification',
			'files_sharing.RecipientNotification',
		], true);
	}

	private function suppressCoreButtons(): bool {
		return in_array($this->emailId, [
			'settings.Welcome',
			'defaultShareProvider.sendNote',
			'shareByMail.sendNote',
			'sharebymail.RecipientNotification',
			'files_sharing.RecipientNotification',
			'quote.notification',
			'quota_warning.Notification',
			'activity.Notification',
			'core.EmailVerification',
		], true);
	}

	private function getQuotaPercentage(): int {
		return max(
			0,
			min(100, (int)round((float)($this->data['quota'] ?? 0))),
		);
	}

	/**
	 * @return array{
	 *     used: array{0: float|string, 1: string},
	 *     quota: array{0: float|string, 1: string}
	 * }
	 */
	private function formatQuotaStorage(
		int $usedBytes,
		int $quotaBytes,
	): array {
		if ($usedBytes < 0 || $quotaBytes <= 0) {
			return [
				'used' => ['?', ''],
				'quota' => ['?', ''],
			];
		}

		$quotaGb = $quotaBytes / 1024 ** 3;

		if ($quotaGb <= 5) {
			$used = [
				round($usedBytes / 1024 ** 2, 1),
				'MB',
			];
		} else {
			$used = [
				round($usedBytes / 1024 ** 3, 1),
				'GB',
			];
		}

		return [
			'used' => $used,
			'quota' => $quotaGb < 1
				? [round($quotaBytes / 1024 ** 2, 1), 'MB']
				: [round($quotaGb, 1), 'GB'],
		];
	}

	private function formatQuotaValue(int|float|string $value): string {
		$language = strtolower(
			str_replace(
				'-',
				'_',
				$this->getL10n()->getLanguageCode(),
			),
		);

		return $language === 'de' || str_starts_with($language, 'de_')
			? str_replace('.', ',', (string)$value)
			: (string)$value;
	}

	private function renderShareRecipientMail(): void {
		if ($this->shareRecipientRendered) {
			return;
		}

		$this->ensureBodyListClosed();
		$this->ensureBodyIsOpened();

		$l = $this->getL10n();

		$displayName = trim(
			(string)($this->data['shareWithDisplayName'] ?? ''),
		);

		$hello = $this->escape($l->t('Hello'));

		$greeting = $displayName !== ''
			? $hello . ' ' . $this->escape($displayName) . ','
			: $hello . ',';

		$heading = $this->escape(
			$this->shareRecipientHeading ?? $this->subject,
		);

		$isInternalShare = $this->emailId === 'files_sharing.RecipientNotification';

		$mainText = $isInternalShare ? $heading : '';
		$detailsHtml = '';
		$shareL10n = null;

		if ($isInternalShare) {
			$language = $this->nmcLanguage
				?? $this->l10nFactory->findLanguage();

			$shareL10n = $this->l10nFactory->get(
				'sharebymail',
				$language !== '' ? $language : null,
			);

			// Internal share notifications provide the expiration date
			// as template data without adding a corresponding list item.
			$expiration = $this->data['expiration'] ?? null;

			if ($expiration instanceof \DateTimeInterface) {
				$dateString = (string)$shareL10n->l(
					'date',
					$expiration,
					['width' => 'medium'],
				);

				$this->addBodyListItem(
					$shareL10n->t(
						'This share is valid until %s at midnight',
						[$dateString],
					),
					$shareL10n->t('Expiration:'),
				);
			}
		}

		foreach ($this->shareRecipientContent as $item) {
			// Internal share notifications provide the note as body text
			// instead of a list item.
			if ($shareL10n !== null && $item['type'] === 'text') {
				if ($item['text'] === '') {
					continue;
				}

				$item['type'] = 'list';
				$item['meta'] = $shareL10n->t('Note:');
			}

			if ($item['type'] === 'text') {
				$text = $this->escape($item['text']);

				if ($text === '') {
					continue;
				}

				if ($mainText === '') {
					$mainText = $text;
				} else {
					$detailsHtml .= <<<EOF
<div style="margin-top:16px;font-size:12px;color:#555;">
	{$text}
</div>
EOF;
				}

				continue;
			}

			if ($item['type'] !== 'list') {
				continue;
			}

			$meta = $this->escape($item['meta'] ?? '');
			$text = $this->escape($item['text']);

			if ($meta !== '') {
				$detailsHtml .= <<<EOF
<div style="margin-top:16px;padding-top:16px;border-top:1px solid #d9d9d9;">
	<div style="font-size:12px;font-weight:bold;color:#191919;margin-bottom:4px;">{$meta}</div>
	<div style="font-size:12px;color:#555;">{$text}</div>
</div>
EOF;
			} elseif ($text !== '') {
				$detailsHtml .= <<<EOF
<div style="margin-top:16px;padding-top:16px;border-top:1px solid #d9d9d9;font-size:12px;color:#555;">{$text}</div>
EOF;
			}
		}

		if ($mainText === '') {
			$mainText = $heading;
		}

		$buttonText = $this->shareRecipientButton['text']
			?? $l->t('Open share');

		$buttonUrl = $this->shareRecipientButton['url']
			?? (string)($this->data['link'] ?? '');

		$buttonHtml = '';

		if ($buttonUrl !== '') {
			$escapedButtonUrl = $this->escape($buttonUrl);
			$escapedButtonText = $this->escape($buttonText);

			$buttonHtml = <<<EOF
<p style="margin:24px 0 0;">
	<a href="{$escapedButtonUrl}" target="_blank" rel="noopener noreferrer" style="display:inline-block;background:#e20074;color:#fff;text-decoration:none;border-radius:8px;padding:12px 24px;font-size:12px;font-weight:bold;">{$escapedButtonText}</a>
</p>
EOF;
		}

		$this->htmlBody .= <<<EOF
<div style="font-family:sans-serif;font-size:14px;color:#191919;padding:24px 24px 48px;">
	<p style="font-weight:bold;margin:0 0 16px;">{$greeting}</p>
	<div style="background:#f1f1f1;border-radius:4px;padding:24px;margin:0;">
		<div style="font-size:16px;font-weight:bold;line-height:1.5;">{$mainText}</div>
		{$detailsHtml}
	</div>
	{$buttonHtml}
</div>
EOF;

		$this->shareRecipientRendered = true;
	}

	#[\Override]
	public function addHeader(): void {
		if ($this->headerAdded || $this->footerAdded) {
			return;
		}

		$this->nmcLogoUrl = $this->getImageUrl(
			self::THEME_APP_ID,
			self::LOGO_PATH,
		);

		$this->htmlBody .= str_replace(
			'{{logoUrl}}',
			$this->escape($this->nmcLogoUrl),
			$this->header,
		);

		$this->headerAdded = true;
	}

	protected function resolveImagePath(
		string $appId,
		string $imagePath,
	): ?string {
		try {
			$appManager = Server::get(IAppManager::class);
			$appPath = $appManager->getAppPath($appId);

			return $appPath . '/img/' . $imagePath;
		} catch (
			\OCP\App\AppPathNotFoundException
			|\Psr\Container\ContainerExceptionInterface $e
		) {
			return null;
		}
	}

	protected function resolveLogoPath(): ?string {
		return $this->resolveImagePath(
			self::THEME_APP_ID,
			self::LOGO_PATH,
		);
	}

	/**
	 * Renders the email with known MagentaCLOUD image assets
	 * embedded as inline images.
	 *
	 * Falls back to the original image URLs if the corresponding
	 * local files cannot be loaded.
	 */
	public function renderHtmlWithInlineImages(): string {
		$html = $this->renderHtml();
		$this->inlineImages = [];

		foreach (self::INLINE_IMAGE_ASSETS as $cid => $asset) {
			if ($cid === self::LOGO_CID) {
				$imageUrl = $this->nmcLogoUrl;
			} else {
				$imageUrl = $this->getImageUrl(
					$asset['appId'],
					$asset['path'],
				);
			}

			if ($imageUrl === null || $imageUrl === '') {
				continue;
			}

			$escapedUrl = $this->escape($imageUrl);
			$imageSrc = 'src="' . $escapedUrl . '"';

			if (!str_contains($html, $imageSrc)) {
				continue;
			}

			$imagePath = $cid === self::LOGO_CID
				? $this->resolveLogoPath()
				: $this->resolveImagePath(
					$asset['appId'],
					$asset['path'],
				);

			if (
				$imagePath === null
				|| !is_file($imagePath)
				|| !is_readable($imagePath)
			) {
				continue;
			}

			$content = file_get_contents($imagePath);

			if ($content === false || $content === '') {
				continue;
			}

			$this->inlineImages[] = [
				'name' => $cid,
				'content' => $content,
				'mimeType' => 'image/png',
			];

			$html = str_replace(
				$imageSrc,
				'src="cid:' . $cid . '"',
				$html,
			);
		}

		return $html;
	}

	/**
	 * Returns the images referenced by the last inline HTML rendering.
	 *
	 * @return array<array{name: string, content: string, mimeType: string}>
	 */
	public function getInlineImages(): array {
		return $this->inlineImages;
	}

	#[\Override]
	public function addHeading(string $title, $plainTitle = ''): void {
		if ($this->footerAdded) {
			return;
		}

		if ($plainTitle === '') {
			$plainTitle = $title;
		}

		$this->ensureBodyIsClosed();

		if ($this->isShareRecipientMail()) {
			$this->shareRecipientHeading = $this->toPlainText($title);

			if ($plainTitle !== false) {
				$this->plainBody .= $plainTitle . PHP_EOL . PHP_EOL;
			}

			return;
		}

		$l = $this->getL10n();

		switch ($this->emailId) {
			case 'settings.Welcome':
				$this->subject = $l->t('Welcome to the MagentaCLOUD');
				break;

			case 'defaultShareProvider.sendNote':
			case 'shareByMail.sendNote':
				// ShareByMailProvider already escapes its HTML heading.
				if ($this->emailId === 'shareByMail.sendNote') {
					$title = htmlspecialchars_decode($title, ENT_QUOTES);
				}

				$this->htmlBody .= vsprintf(
					$this->shareNoteHeading,
					[$this->escape($title)],
				);
				break;

			case 'settings.TestEmail':
				$this->htmlBody .= vsprintf(
					$this->heading,
					[$this->escape($title)],
				);
				break;

			case 'quote.notification':
				$this->subject = $l->t('Your MagentaCLOUD status mail');

				$this->htmlBody .= vsprintf(
					$this->heading,
					[$this->escape($title)],
				);
				break;

			case 'quota_warning.Notification':
				$percentage = $this->getQuotaPercentage();

				$this->subject = $percentage >= 100
					? $l->t('Your storage quota is full')
					: $l->t('Nearing your storage quota');
				break;

			case 'activity.Notification':
				$this->subject = isset($this->data['dailyActivity'])
					? $l->t('Daily activity summary for MagentaCLOUD')
					: $l->t('Activity notification for MagentaCLOUD');

				$this->appendTemplateOnce(
					'activity-intro',
					'activity_notification_intro.php',
					[
						'hello' => $this->escape($l->t('Hello')),
						'displayName' => $this->escape(
							(string)($this->data['displayname'] ?? ''),
						),
						'activityText' => $this->escape(
							$l->t('There were the following activities in your'),
						),
					],
				);
				break;

			case 'core.EmailVerification':
				$this->subject = $l->t('MagentaCLOUD email verification');
				break;

			default:
				parent::addHeading($title, $plainTitle);
				return;
		}

		if ($plainTitle !== false) {
			$this->plainBody .= $plainTitle . PHP_EOL . PHP_EOL;
		}
	}

	#[\Override]
	protected function ensureBodyIsOpened(): void {
		if ($this->bodyOpened || $this->footerAdded) {
			return;
		}

		$this->htmlBody .= match (true) {
			$this->isShareNoteMail() => $this->shareNoteBodyBegin,
			$this->emailId === 'settings.TestEmail' => '<div style="box-sizing:border-box;display:block;margin:0 auto;max-width:600px;padding:0 24px 24px;">',
			default => $this->bodyBegin,
		};

		$this->bodyOpened = true;
	}

	/**
	 * @param string|bool $plainText
	 */
	private function addPasswordMailBodyText(
		string $text,
		$plainText = '',
	): void {
		$originalBodyText = $this->bodyText;
		$isPassword = $text === ($this->data['password'] ?? null);

		if ($isPassword) {
			$this->bodyText = <<<EOF
<div style="margin:0 24px 24px;padding:20px;background:#f1f1f1;border-radius:4px;text-align:center;font-family:sans-serif;font-size:20px;font-weight:bold;color:#191919;word-break:break-word;white-space:pre-wrap;">%s</div>
EOF;
		} else {
			$this->bodyText = <<<EOF
<div style="padding:0 24px 16px;font-family:sans-serif;font-size:14px;line-height:1.5;color:#191919;">%s</div>
EOF;
		}

		try {
			parent::addBodyText($text, $plainText);
		} finally {
			$this->bodyText = $originalBodyText;
		}
	}

	#[\Override]
	public function addBodyText(string $text, $plainText = ''): void {
		if ($this->footerAdded) {
			return;
		}

		if ($this->isShareRecipientMail()) {
			$plain = $plainText === ''
				? $this->toPlainText($text)
				: $plainText;

			$this->shareRecipientContent[] = [
				'type' => 'text',
				'text' => $plain === false
					? $this->toPlainText($text)
					: $this->toPlainText((string)$plain),
			];

			if ($plain !== false) {
				$this->plainBody .= $plain . PHP_EOL . PHP_EOL;
			}

			return;
		}

		$l = $this->getL10n();
		$plain = $plainText === '' ? $text : $plainText;

		switch ($this->emailId) {
			case 'sharebymail.RecipientPasswordNotification':
			case 'sharebymail.OwnerPasswordNotification':
				$this->addPasswordMailBodyText($text, $plainText);
				return;

			case 'settings.Welcome':
				$this->appendTemplateOnce(
					'welcome',
					'welcome_mail.php',
					[
						'hello' => $this->escape(
							$l->t('Hello'),
						),
						'displayName' => $this->escape(
							(string)($this->data['displayname']
								?? $this->data['displayName']
								?? ''),
						),
						'introduction' => $this->escape(
							$l->t("we have activated your MagentaCLOUD, Telekom's online storage. Just click the link, log in and you are ready to go."),
						),
						'description' => $this->escape(
							$l->t('With MagentaCLOUD, you can store your photos, videos, documents and much more securely online and access them from anywhere using your personal access data.'),
						),
						'openMagentaCloud' => $this->escape(
							$l->t('Open MagentaCLOUD'),
						),
						'softwareApps' => $this->escape(
							$l->t('Software & Apps'),
						),
						'onlineInformation' => $this->escape(
							$l->t('Online Information'),
						),
						'advantages' => $this->escape(
							$l->t('The advantages of the MagentaCLOUD at a glance'),
						),
						'keepMemoriesSafe' => $this->escape(
							$l->t('Keep memories safe'),
						),
						'shareMoments' => $this->escape(
							$l->t('Share special moments with family'),
						),
						'keepOverview' => $this->escape(
							$l->t('Keep all files in overview'),
						),
						'expandMemory' => $this->escape(
							$l->t('Expand device memory free of charge'),
						),
						'information' => $this->escape(
							$l->t('You can find more information as well as frequently asked questions and answers about MagentaCLOUD at'),
						),
						'yourTelekom' => $this->escape(
							$l->t('Your Telekom'),
						),
						'upgradeText' => $this->escape(
							$l->t('Upgrade now to MagentaCLOUD M for only 1.95 € per month and immediately have 100 GB of storage available.'),
						),
						'minimumContract' => $this->escape(
							$l->t('3 months minimum contract term'),
						),
						'only' => $this->escape(
							$l->t('only'),
						),
						'monthly' => $this->escape(
							$l->t('monthly'),
						),
						'orderNow' => $this->escape(
							$l->t('Order now'),
						),
						'bannerUrl' => $this->escape(
							$this->getImageUrl(
								self::APP_ID,
								'welcome-banner.png',
							),
						),
						'mobileImageUrl' => $this->escape(
							$this->getImageUrl(
								self::THEME_APP_ID,
								'email/mobile.png',
							),
						),
						'computerImageUrl' => $this->escape(
							$this->getImageUrl(
								self::THEME_APP_ID,
								'email/computer.png',
							),
						),
						'checkmarkUrl' => $this->escape(
							$this->getImageUrl(
								self::THEME_APP_ID,
								'email/checkmark.png',
							),
						),
					],
				);
				break;

			case 'quota_warning.Notification':
				$storage = $this->formatQuotaStorage(
					(int)($this->data['used'] ?? 0),
					(int)($this->data['quotaBytes'] ?? 0),
				);

				$usedSpace = $storage['used'];
				$quota = $storage['quota'];
				$percentage = $this->getQuotaPercentage();
				$isFull = $percentage >= 100;

				$quotaDescription = $isFull
					? $l->t('of your storage is occupied. You cannot upload any more files. Free up storage space by deleting files or emptying your recycle bin.')
					: $l->t('of your storage is currently occupied. Once your storage is full, you cannot upload any more files. You can free up space by removing files or emptying your recycle bin.');

				$statusText = $isFull
					? $l->t('Your MagentaCLOUD storage is full. You cannot upload any more files. Free up storage space or expand your storage to continue uploading files.')
					: $l->t('Your MagentaCLOUD storage is almost full. Free up storage space or expand your storage to continue uploading files.');

				$this->appendTemplateOnce(
					'quota-warning',
					'quota_warning.php',
					[
						'usedValue' => $this->escape(
							$this->formatQuotaValue($usedSpace[0]),
						),
						'usedUnit' => $this->escape(
							(string)$usedSpace[1],
						),
						'quotaValue' => $this->escape(
							$this->formatQuotaValue($quota[0]),
						),
						'quotaUnit' => $this->escape(
							(string)$quota[1],
						),
						'percentage' => $this->escape(
							(string)$percentage,
						),
						'displayName' => $this->escape(
							(string)($this->data['displayName'] ?? ''),
						),
						'quotaWarning' => $this->escape(
							$isFull
								? $l->t('Storage full')
								: $l->t('Quota warning'),
						),
						'quotaDescription' => $this->escape(
							$quotaDescription,
						),
						'orderNow' => $this->escape(
							$l->t('Expand storage'),
						),
						'openTrash' => $this->escape(
							$l->t('Empty recycle bin'),
						),
						'hello' => $this->escape(
							$l->t('Hello'),
						),
						'statusText' => $this->escape(
							$statusText,
						),
						'yourTelekom' => $this->escape(
							$l->t('Your Telekom'),
						),
						'openMagentaCloud' => $this->escape(
							$l->t('Open MagentaCLOUD'),
						),
						'orderUrl' => 'https://cloud.telekom-dienste.de/tarife',
						'trashUrl' => $this->escape(
							$this->getUrlPath()
								. 'index.php/apps/files/?dir=/&view=trashbin',
						),
						'homeUrl' => $this->escape(
							$this->getUrlPath(),
						),
					],
				);
				break;

			case 'core.EmailVerification':
				$this->appendTemplateOnce(
					'email-verification',
					'email_verification.php',
					[
						'title' => $this->escape(
							$l->t('Email verification'),
						),
						'description' => $this->escape(
							$l->t('You have entered a new alternative e-mail address. Click the following button to confirm.'),
						),
						'confirmEmail' => $this->escape(
							$l->t('Confirm your email'),
						),
						'link' => $this->escape(
							(string)($this->data['link'] ?? ''),
						),
					],
				);
				break;

			case 'activity.Notification':
				break;

			case 'defaultShareProvider.sendNote':
			case 'shareByMail.sendNote':
			case 'settings.TestEmail':
			case 'quote.notification':
			default:
				parent::addBodyText($text, $plainText);
				return;
		}

		if ($plain !== false) {
			$this->plainBody .= $plain . PHP_EOL . PHP_EOL;
		}
	}

	#[\Override]
	public function addBodyListItem(
		string $text,
		string $metaInfo = '',
		string $icon = '',
		$plainText = '',
		$plainMetaInfo = '',
		$plainIndent = 0,
	): void {
		if ($this->footerAdded) {
			return;
		}

		if (!$this->isShareRecipientMail()) {
			parent::addBodyListItem(
				$text,
				$metaInfo,
				$icon,
				$plainText,
				$plainMetaInfo,
				$plainIndent,
			);

			return;
		}

		$this->shareRecipientContent[] = [
			'type' => 'list',
			'text' => $this->toPlainText($text),
			'meta' => $this->toPlainText($metaInfo),
		];

		if ($plainText === '' || $plainText === true) {
			$plainText = $this->toPlainText($text);
		}

		if ($plainMetaInfo === '' || $plainMetaInfo === true) {
			$plainMetaInfo = $this->toPlainText($metaInfo);
		}

		if ($plainText === false) {
			return;
		}

		$plainIndent = max(0, (int)$plainIndent);

		if ($plainIndent === 0) {
			$this->plainBody .= ' * ' . $plainText;

			if ($plainMetaInfo !== false) {
				$this->plainBody .= ' (' . $plainMetaInfo . ')';
			}

			$this->plainBody .= PHP_EOL;

			return;
		}

		$label = $plainMetaInfo !== false
			? $plainMetaInfo
			: '';

		$this->plainBody .= sprintf(
			"%{$plainIndent}s %s\n",
			$label,
			str_replace(
				"\n",
				"\n" . str_repeat(' ', $plainIndent + 1),
				$plainText,
			),
		);
	}

	#[\Override]
	public function addBodyButtonGroup(
		string $textLeft,
		string $urlLeft,
		string $textRight,
		string $urlRight,
		string $plainTextLeft = '',
		string $plainTextRight = '',
	): void {
		if ($this->footerAdded) {
			return;
		}

		if (!$this->suppressCoreButtons()) {
			parent::addBodyButtonGroup(
				$textLeft,
				$urlLeft,
				$textRight,
				$urlRight,
				$plainTextLeft,
				$plainTextRight,
			);

			return;
		}

		if ($plainTextLeft === '') {
			$plainTextLeft = $textLeft;
		}

		if ($plainTextRight === '') {
			$plainTextRight = $textRight;
		}

		if ($this->emailId === 'settings.Welcome') {
			$this->plainBody .= $plainTextLeft
				. ': '
				. $urlLeft
				. PHP_EOL;

			return;
		}

		$this->plainBody .= PHP_EOL
			. $plainTextLeft
			. ': '
			. $urlLeft
			. PHP_EOL;

		$this->plainBody .= $plainTextRight
			. ': '
			. $urlRight
			. PHP_EOL
			. PHP_EOL;
	}

	#[\Override]
	public function addBodyButton(
		string $text,
		string $url,
		$plainText = '',
	): void {
		if ($this->footerAdded) {
			return;
		}

		if ($this->isShareRecipientMail()) {
			$this->shareRecipientButton = [
				'text' => $this->toPlainText($text),
				'url' => $url,
			];

			if ($plainText === '') {
				$plainText = $text;
			}

			if ($plainText !== false) {
				$this->plainBody .= $plainText . ': ';
			}

			$this->plainBody .= $url . PHP_EOL;

			return;
		}

		if ($this->isShareNoteMail()) {
			$this->ensureBodyListClosed();
			$this->ensureBodyIsOpened();

			$escapedUrl = $this->escape($url);
			$escapedText = $this->escape($text);

			$this->htmlBody .= <<<EOF
<p style="margin:24px 0 0;">
	<a href="{$escapedUrl}" target="_blank" rel="noopener noreferrer" style="display:inline-block;background:#e20074;color:#fff;text-decoration:none;border-radius:8px;padding:12px 24px;font-size:12px;font-weight:bold;">{$escapedText}</a>
</p>
EOF;
		} elseif (!$this->suppressCoreButtons()) {
			parent::addBodyButton($text, $url, $plainText);

			return;
		}

		if ($plainText === '') {
			$plainText = $text;
		}

		if ($plainText !== false) {
			$this->plainBody .= $plainText . ': ';
		}

		$this->plainBody .= $url . PHP_EOL;
	}

	/**
	 * Adds multiple buttons to the email body.
	 *
	 * This is a MagentaCLOUD-specific extension and is not part
	 * of the Nextcloud IEMailTemplate interface.
	 *
	 * @param array<array{text: string, url: string}> $buttons
	 */
	public function addBodyButtons(
		array $buttons,
		string $label = '',
	): void {
		if ($this->footerAdded) {
			return;
		}

		if ($this->suppressCoreButtons()) {
			if ($label !== '') {
				$this->plainBody .= $label . PHP_EOL;
			}

			foreach ($buttons as $button) {
				$this->plainBody .= $button['text']
					. ': '
					. $button['url']
					. PHP_EOL;
			}

			$this->plainBody .= PHP_EOL;

			return;
		}

		if ($label !== '') {
			$this->addBodyText($label);
		}

		foreach ($buttons as $button) {
			$this->addBodyButton(
				$button['text'],
				$button['url'],
			);
		}
	}

	#[\Override]
	public function addFooter(
		string $text = '',
		?string $lang = null,
	): void {
		if ($this->footerAdded) {
			return;
		}

		if ($lang !== null && $lang !== '') {
			$this->setLanguage($lang);
		}

		if ($this->isShareRecipientMail()) {
			$this->renderShareRecipientMail();
		}

		$l = $this->getL10n();

		$this->ensureBodyIsClosed();
		$this->footerAdded = true;

		$additionalText = '';

		if ($text !== '') {
			$additionalText = '<tr><td colspan="4" style="font-family:sans-serif;padding:16px 24px;font-size:12px;color:#191919;text-align:center;">'
				. $text
				. '</td></tr>';
		}

		$openSourceLicences = $this->escape(
			$l->t('Open Source licences'),
		);

		$impressum = $this->escape(
			$l->t('Impressum'),
		);

		$dataProtection = $this->escape(
			$l->t('Data Protection'),
		);

		$help = $this->escape(
			$l->t('Help & FAQ'),
		);

		$this->htmlBody .= <<<EOF
<div class="footer" style="clear:both;margin-top:10px;text-align:center;width:100%;border-top:1px solid #191919;">
	<table class="footer-section" role="presentation" border="0" cellpadding="0" cellspacing="0" style="border-collapse:separate;mso-table-lspace:0pt;mso-table-rspace:0pt;width:100%;">
		<tbody>
			{$additionalText}
			<tr>
				<td class="copy-right" colspan="4" style="font-family:sans-serif;vertical-align:top;padding:10px 24px;font-size:12px;color:#191919;text-align:left;">
					<span class="apple-link" style="color:#191919;font-size:12px;font-weight:bold;">© Telekom Deutschland GmbH</span>
				</td>
			</tr>
			<tr>
				<td class="footer-link" style="padding:0 12px 10px 24px;font-family:sans-serif;font-size:12px;text-align:left;">
					<a href="https://static.magentacloud.de/licences/webui.htm" style="color:#191919;text-decoration:none;">{$openSourceLicences}</a>
				</td>
				<td class="footer-link" style="padding:0 12px 10px;font-family:sans-serif;font-size:12px;text-align:left;">
					<a href="https://www.telekom.de/impressum" style="color:#191919;text-decoration:none;">{$impressum}</a>
				</td>
				<td class="footer-link" style="padding:0 12px 10px;font-family:sans-serif;font-size:12px;text-align:left;">
					<a href="https://static.magentacloud.de/privacy/datenschutzhinweise_web.htm" style="color:#191919;text-decoration:none;">{$dataProtection}</a>
				</td>
				<td class="footer-link" style="padding:0 24px 10px 12px;font-family:sans-serif;font-size:12px;text-align:right;">
					<a href="https://cloud.telekom-dienste.de/hilfe" style="color:#191919;text-decoration:none;">{$help}</a>
				</td>
			</tr>
		</tbody>
	</table>
</div>
EOF;

		$this->htmlBody .= $this->tail;
		$this->plainBody .= PHP_EOL . '-- ' . PHP_EOL;

		if ($text !== '') {
			$this->plainBody .= $this->toPlainText($text) . PHP_EOL;
		}

		$this->plainBody .= '© Telekom Deutschland GmbH' . PHP_EOL;

		$this->plainBody .= $l->t('Open Source licences')
			. ': https://static.magentacloud.de/licences/webui.htm'
			. PHP_EOL;

		$this->plainBody .= $l->t('Impressum')
			. ': https://www.telekom.de/impressum'
			. PHP_EOL;

		$this->plainBody .= $l->t('Data Protection')
			. ': https://static.magentacloud.de/privacy/datenschutzhinweise_web.htm'
			. PHP_EOL;

		$this->plainBody .= $l->t('Help & FAQ')
			. ': https://cloud.telekom-dienste.de/hilfe';
	}

	#[\Override]
	public function renderHtml(): string {
		if (!$this->footerAdded) {
			$this->addFooter();
		}

		return $this->applyDocumentLanguage(
			parent::renderHtml(),
		);
	}

	#[\Override]
	public function renderText(): string {
		if (!$this->footerAdded) {
			$this->addFooter();
		}

		return parent::renderText();
	}
}
