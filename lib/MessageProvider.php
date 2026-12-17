<?php

declare(strict_types=1);

namespace OCA\NmcEmailTemplate;

use OCA\MonthlyStatusEmail\Db\NotificationTracker;
use OCA\MonthlyStatusEmail\Service\MessageProvider as BaseMessageProvider;
use OCP\IAppConfig;
use OCP\IConfig;
use OCP\IL10N;
use OCP\IURLGenerator;
use OCP\IUser;
use OCP\L10N\IFactory as L10NFactory;
use OCP\Mail\IEMailTemplate;

class MessageProvider extends BaseMessageProvider {
	public const int DEFAULT_MESSAGE = -1;

	private const string APP_ID = 'nmc_email_template';
	private const string THEME_APP_ID = 'nmctheme';

	private const string STORAGE_FULL = 'full';
	private const string STORAGE_WARNING = 'warning';
	private const string STORAGE_NO_QUOTA = 'no_quota';
	private const string STORAGE_SPACE_LEFT = 'space_left';

	private const int MAX_STORAGE_QUOTA = 5 * 1024 ** 4;

	private const string URL_STORAGE_PLANS = 'https://cloud.telekom-dienste.de/tarife';
	private const string URL_HELP = 'https://cloud.telekom-dienste.de/hilfe';
	private const string URL_SOFTWARE = 'https://cloud.telekom-dienste.de/software-apps';

	private const string BUTTON_STYLE = 'display:inline-block;color:#191919;background-color:#f1f1f1;border:1px solid #191919;border-radius:8px;box-sizing:border-box;text-decoration:none;font-size:12px;font-weight:bold;padding:12px 24px;';

	private readonly string $entity;

	public function __construct(
		private readonly IURLGenerator $generator,
		private IL10N $l,
		private readonly L10NFactory $l10nFactory,
		IAppConfig $appConfig,
		IConfig $config,
	) {
		parent::__construct($config, $generator, $l10nFactory);

		$this->entity = strip_tags(
			$appConfig->getValueString(
				'theming',
				'name',
				'MagentaCLOUD',
			),
		);
	}

	#[\Override]
	public function setUser(IUser $user): void {
		parent::setUser($user);

		$this->setLanguageForUser($user);
	}

	private function setLanguageForUser(IUser $user): void {
		$this->l = $this->l10nFactory->get(
			self::APP_ID,
			$this->l10nFactory->getUserLanguage($user),
		);
	}

	private function escape(string|int|float $value): string {
		return htmlspecialchars(
			(string)$value,
			ENT_QUOTES | ENT_SUBSTITUTE,
			'UTF-8',
		);
	}

	private function getHomeUrl(): string {
		return rtrim($this->generator->getAbsoluteURL('/'), '/');
	}

	/**
	 * @return array{0: int|float|string, 1: string}
	 */
	#[\Override]
	protected function humanFileSize(int $bytes): array {
		if ($bytes < 0) {
			return ['?', ''];
		}

		if ($bytes < 1024) {
			return [$bytes, 'B'];
		}

		$units = ['B', 'KB', 'MB', 'GB', 'TB', 'PB'];
		$value = $bytes;
		$unitIndex = 0;
		$maxUnitIndex = count($units) - 1;

		while ($value >= 1024 && $unitIndex < $maxUnitIndex) {
			$value /= 1024;
			$unitIndex++;
		}

		$precision = $unitIndex === 1 ? 0 : 1;
		$value = round($value, $precision);

		if ($value >= 1024 && $unitIndex < $maxUnitIndex) {
			$value = round($value / 1024, 1);
			$unitIndex++;
		}

		return [$value, $units[$unitIndex]];
	}

	#[\Override]
	public function writeClosing(IEMailTemplate $emailTemplate): void {
		// The closing is rendered by writeGenericMessage().
	}

	#[\Override]
	public function writeOptOutMessage(
		IEMailTemplate $emailTemplate,
		NotificationTracker $trackedNotification,
	): void {
		// Intentionally omitted in the MagentaCLOUD email template.
	}

	/**
	 * @param array<string, mixed> $storageInfo
	 */
	private function renderStorageSection(
		IEMailTemplate $emailTemplate,
		array $storageInfo,
		string $type,
	): void {
		$quotaBytes = (int)$storageInfo['quota'];
		$usedBytes = (int)$storageInfo['used'];

		$quota = $this->humanFileSize($quotaBytes);
		$usedSpace = $this->humanFileSize($usedBytes);

		$percentage = (int)max(
			0,
			min(100, round((float)($storageInfo['relative'] ?? 0))),
		);

		$storage = $this->l->t('Storage');

		$content = match ($type) {
			self::STORAGE_FULL => $this->l->t(
				'Your storage is almost full.',
			),
			self::STORAGE_WARNING => $this->l->t(
				'Your storage usage is high.',
			),
			self::STORAGE_NO_QUOTA => $this->l->t(
				'Your storage has no quota limit.',
			),
			self::STORAGE_SPACE_LEFT => $this->l->t(
				'of your storage space is still available.',
			),
			default => throw new \InvalidArgumentException(
				'Unknown storage section type: ' . $type,
			),
		};

		if ($type === self::STORAGE_NO_QUOTA) {
			$quota = [$this->l->t('Unlimited'), ''];
			$percentage = null;
		} elseif ($type === self::STORAGE_SPACE_LEFT) {
			$percentage = 100 - $percentage;
		}

		$expandable = '';

		if (
			$type !== self::STORAGE_NO_QUOTA
			&& $quotaBytes >= 0
			&& $quotaBytes < self::MAX_STORAGE_QUOTA
		) {
			$expandable = $this->buildButton(
				self::URL_STORAGE_PLANS,
				$this->l->t('Expand storage'),
			);
		}

		$plainText = [
			$this->l->t(
				'Storage space: %s %s used.',
				[$usedSpace[0], $usedSpace[1]],
			),
			$percentage !== null
				? $percentage . ' % ' . $content
				: $content,
		];

		if ($expandable !== '') {
			$plainText[] = $this->l->t('Expand storage')
				. ': ' . self::URL_STORAGE_PLANS;
		}

		$emailTemplate->addBodyText(
			$this->buildStorageHtml(
				$storage,
				$usedSpace,
				$quota,
				$percentage,
				$content,
				$expandable,
			),
			implode("\n", $plainText),
		);
	}

	private function buildButton(string $url, string $label): string {
		return sprintf(
			'<a href="%s" target="_blank" rel="noopener noreferrer" style="%s">%s</a>',
			$this->escape($url),
			self::BUTTON_STYLE,
			$this->escape($label),
		);
	}

	/**
	 * @param array{0: int|float|string, 1: string} $usedSpace
	 * @param array{0: int|float|string, 1: string} $quota
	 */
	private function buildStorageHtml(
		string $storage,
		array $usedSpace,
		array $quota,
		?int $percentage,
		string $content,
		string $expandable,
	): string {
		$storage = $this->escape($storage);
		$usedValue = $this->escape($usedSpace[0]);
		$usedUnit = $this->escape($usedSpace[1]);
		$quotaValue = $this->escape($quota[0]);
		$quotaUnit = $this->escape($quota[1]);
		$content = $this->escape($content);

		$percentageHtml = $percentage !== null
			? sprintf('<strong>%d %%</strong> ', $percentage)
			: '';

		return <<<HTML
<div class="content" style="max-width:600px;margin:0 auto;">
	<table class="monthly-details" role="presentation" border="0" cellpadding="0" cellspacing="0" style="width:100%;border-collapse:separate;">
		<tr>
			<td class="monthly-storage" style="width:50%;vertical-align:top;padding:32px 12px 24px 24px;font-family:sans-serif;font-size:14px;">
				<div style="height:290px;box-sizing:border-box;text-align:center;background:#f1f1f1;padding:48px 24px 24px;">
					<span style="font-size:32px;color:#e20074;">{$usedValue}</span>
					<span style="font-size:16px;">{$usedUnit}</span>
					<div style="margin:16px 0;border-top:1px solid #191919;padding-top:6px;">
						<span style="font-size:32px;">{$quotaValue}</span>
						<span style="font-size:16px;">{$quotaUnit}</span>
					</div>
					<span style="font-weight:bold;">{$storage}</span>
					<p style="font-size:12px;margin:8px 0 16px;">
						{$percentageHtml}{$content}
					</p>
					{$expandable}
				</div>
HTML;
	}

	#[\Override]
	public function writeStorageFull(
		IEMailTemplate $emailTemplate,
		array $storageInfo,
	): void {
		$this->renderStorageSection(
			$emailTemplate,
			$storageInfo,
			self::STORAGE_FULL,
		);
	}

	#[\Override]
	public function writeStorageWarning(
		IEMailTemplate $emailTemplate,
		array $storageInfo,
	): void {
		$this->renderStorageSection(
			$emailTemplate,
			$storageInfo,
			self::STORAGE_WARNING,
		);
	}

	#[\Override]
	public function writeStorageNoQuota(
		IEMailTemplate $emailTemplate,
		array $storageInfo,
	): void {
		$this->renderStorageSection(
			$emailTemplate,
			$storageInfo,
			self::STORAGE_NO_QUOTA,
		);
	}

	#[\Override]
	public function writeStorageSpaceLeft(
		IEMailTemplate $emailTemplate,
		array $storageInfo,
	): void {
		$this->renderStorageSection(
			$emailTemplate,
			$storageInfo,
			self::STORAGE_SPACE_LEFT,
		);
	}

	#[\Override]
	public function writeWelcomeMail(
		IEMailTemplate $emailTemplate,
		string $name,
	): void {
		$emailTemplate->addHeading(
			$this->l->t('Welcome %s!', [$name]),
		);

		$intro = $this->l->t(
			'With the status mail for %s, we inform you once a month about your used storage space and your granted shares.',
			[$this->entity],
		);

		$emailTemplate->addBodyText(
			$this->escape($intro),
			$intro,
		);

		$emailTemplate->addBodyText(
			$this->l->t(
				'We also give you tips and tricks for using your %s every day. You can find out how to upload, move, share files and more here: <a href="%s">Help</a>',
				[
					$this->escape($this->entity),
					$this->escape(self::URL_HELP),
				],
			),
			$this->l->t(
				'We also give you tips and tricks for using your %s every day. You can find out how to upload, move, share files and more here: Help',
				[$this->entity],
			) . ': ' . self::URL_HELP,
		);
	}

	#[\Override]
	public function writeShareMessage(
		IEMailTemplate $emailTemplate,
		int $shareCount,
	): void {
		$shareCount = max(0, $shareCount);

		$shareUrl = $this->generator->linkToRouteAbsolute(
			'files.view.indexView',
			['view' => 'sharingout'],
		);

		$imageUrl = $this->escape(
			$this->generator->getAbsoluteURL(
				$this->generator->imagePath(
					self::THEME_APP_ID,
					'email/shared.png',
				),
			),
		);

		$share = $this->l->t('Shares');
		$content1 = $this->l->t('You have shared');
		$content2 = $this->l->t(
			'items. You can manage your shares with one click.',
		);
		$myShare = $this->l->t('My share');

		$plainText = sprintf(
			"%s\n%s %d %s\n%s: %s",
			$share,
			$content1,
			$shareCount,
			$content2,
			$myShare,
			$shareUrl,
		);

		$share = $this->escape($share);
		$content1 = $this->escape($content1);
		$content2 = $this->escape($content2);

		$shareButton = $this->buildButton(
			$shareUrl,
			$myShare,
		);

		$emailTemplate->addBodyText(
			<<<HTML
			</td>
			<td class="monthly-storage" style="width:50%;vertical-align:top;padding:32px 24px 24px 12px;text-align:center;font-family:sans-serif;font-size:14px;">
				<div style="height:290px;box-sizing:border-box;text-align:center;background:#f1f1f1;padding:48px 24px 24px;">
					<img src="{$imageUrl}" alt="" style="display:block;width:48px;height:48px;margin:0 auto;">
					<div style="margin:8px 0;">
						<span style="font-size:24px;color:#e20074;">{$shareCount}</span>
					</div>
					<span style="font-weight:bold;">{$share}</span>
					<p style="font-size:12px;margin:8px 0 16px;">{$content1} {$shareCount} {$content2}</p>
					{$shareButton}
				</div>
			</td>
		</tr>
	</table>
</div>
HTML,
			$plainText,
		);
	}

	/**
	 * @return array{
	 *     paragraph1: string,
	 *     paragraph2: string,
	 *     paragraph3: string,
	 *     link: string,
	 *     linkText: string
	 * }
	 */
	private function getContent(int $type): array {
		return match ($type) {
			self::NO_FILE_UPLOAD,
			self::TIP_FILE_RECOVERY => [
				'paragraph1' => $this->l->t('This is how easy it is to upload files to MagentaCLOUD: Log in, click on \'Upload\' and select a file (e.g. your best vacation photo). As soon as the file is uploaded, you can access it anywhere - for example, comfortably at home on your PC, on the road in the bus, or at a friend\'s house on your tablet.'),
				'paragraph2' => '',
				'paragraph3' => '',
				'link' => '',
				'linkText' => '',
			],
			self::NO_SHARE_AVAILABLE => [
				'paragraph1' => $this->l->t('You have not shared any files or folders yet.'),
				'paragraph2' => $this->l->t('Weddings, family celebrations, vacations spent together - easily share your most beautiful moments with your loved ones. This works without the hassle of sharing media. Even files that are too large for an e-mail attachment can be conveniently made available to others via a link with your MagentaCLOUD.'),
				'paragraph3' => '',
				'link' => '',
				'linkText' => '',
			],
			self::NO_CLIENT_CONNECTION,
			self::NO_MOBILE_CLIENT_CONNECTION => [
				'paragraph1' => $this->l->t('Do you already know the free MagentaCLOUD app?'),
				'paragraph2' => $this->l->t('Take a look at your most beautiful moments wherever you are - for example, on the bus on your mobile device or at a friend\'s house on your tablet. Thanks to your MagentaCLOUD, your pictures are always where you are.'),
				'paragraph3' => $this->l->t('Practical: With the app, you can automatically synchronize up your photos and videos to your MagentaCLOUD if you wish.'),
				'link' => '',
				'linkText' => '',
			],
			self::NO_DESKTOP_CLIENT_CONNECTION => [
				'paragraph1' => $this->l->t('Do you already know the free MagentaCLOUD synchronization software?'),
				'paragraph2' => $this->l->t('After downloading the free software, your MagentaCLOUD is created as a folder on your Windows PC or Mac. All files that you move to this folder are automatically synchronized with your cloud - so everything stays up to date. Open the files from your MagentaCLOUD with your usual applications (e.g. Office) and make quickly changes available on all devices.'),
				'paragraph3' => '',
				'link' => self::URL_SOFTWARE,
				'linkText' => $this->l->t('Here you can find our software for download.'),
			],
			default => [
				'paragraph1' => $this->l->t('With the MagentaCLOUD status e-mail, we will inform you once a month about the storage space you have used and the permissions you have been granted.'),
				'paragraph2' => $this->l->t('We also give you tips and tricks on how to use your MagentaCLOUD on a daily basis.'),
				'paragraph3' => $this->l->t('You can find out how to upload, move, share, etc. files here:'),
				'link' => self::URL_HELP,
				'linkText' => $this->l->t('First steps'),
			],
		};
	}

	private function buildParagraph(string $content): string {
		if ($content === '') {
			return '';
		}

		return sprintf(
			'<p style="margin:0 0 16px;">%s</p>',
			$this->escape($content),
		);
	}

	#[\Override]
	public function writeGenericMessage(
		IEMailTemplate $emailTemplate,
		IUser $user,
		int $messageId,
	): void {
		$this->setUser($user);

		$content = $this->getContent($messageId);

		$emailTemplate->setSubject(
			$this->l->t('Your MagentaCLOUD status mail'),
		);

		$username = $user->getDisplayName();
		$home = $this->getHomeUrl();

		$hello = $this->l->t('Hello');
		$yourTelekom = $this->l->t('Your Telekom');
		$openMagentaCLOUD = $this->l->t('Open MagentaCLOUD');

		$plainText = [
			$hello . ' ' . $username . ',',
			$content['paragraph1'],
			$content['paragraph2'],
			$content['paragraph3'],
		];

		$linkHtml = '';

		if ($content['link'] !== '' && $content['linkText'] !== '') {
			$linkHtml = sprintf(
				'<p style="margin:0 0 16px;"><a href="%s" style="color:#e20074;text-decoration:none;">%s</a></p>',
				$this->escape($content['link']),
				$this->escape($content['linkText']),
			);

			$plainText[] = $content['linkText']
				. ': ' . $content['link'];
		}

		$plainText[] = $yourTelekom;
		$plainText[] = $openMagentaCLOUD . ': ' . $home;

		$plainText = implode(
			"\n\n",
			array_filter(
				$plainText,
				static fn (string $paragraph): bool => $paragraph !== '',
			),
		);

		$username = $this->escape($username);
		$home = $this->escape($home);
		$hello = $this->escape($hello);
		$yourTelekom = $this->escape($yourTelekom);
		$openMagentaCLOUD = $this->escape($openMagentaCLOUD);

		$paragraph1 = $this->buildParagraph($content['paragraph1']);
		$paragraph2 = $this->buildParagraph($content['paragraph2']);
		$paragraph3 = $this->buildParagraph($content['paragraph3']);

		$emailTemplate->addBodyText(
			<<<HTML
<table role="presentation" border="0" cellpadding="0" cellspacing="0" style="border-collapse:separate;width:100%;">
	<tr>
		<td style="font-family:sans-serif;font-size:14px;vertical-align:top;">
			<p style="font-weight:bold;margin:32px 0 16px;">{$hello} {$username},</p>
			{$paragraph1}
			{$paragraph2}
			{$paragraph3}
			{$linkHtml}
			<p style="margin:16px 0 32px;">{$yourTelekom}</p>
			<table role="presentation" border="0" cellpadding="0" cellspacing="0" style="width:100%;">
				<tr>
					<td align="left" style="padding-bottom:32px;">
						<a href="{$home}" target="_blank" rel="noopener noreferrer" style="display:inline-block;background:#e20074;color:#fff;text-decoration:none;border-radius:8px;padding:12px 24px;font-size:12px;font-weight:bold;">{$openMagentaCLOUD}</a>
					</td>
				</tr>
			</table>
		</td>
	</tr>
</table>
HTML,
			$plainText,
		);
	}
}
