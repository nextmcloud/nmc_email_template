<?php

declare(strict_types=1);

/**
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

$appRoot = dirname(__DIR__);
$serverRoot = getenv('NEXTCLOUD_SERVER_ROOT') ?: dirname($appRoot, 2);

require_once $appRoot . '/vendor/autoload.php';

if (!is_file($serverRoot . '/lib/private/Mail/EMailTemplate.php')) {
	throw new RuntimeException(
		'Nextcloud server installation not found at: ' . $serverRoot,
	);
}

$monthlyStatusEmailRoot = null;

$monthlyStatusEmailCandidates = [
	getenv('MONTHLY_STATUS_EMAIL_ROOT') ?: null,
	dirname($appRoot) . '/monthly_status_email',
	$serverRoot . '/customapps/monthly_status_email',
	$serverRoot . '/apps/monthly_status_email',
];

foreach ($monthlyStatusEmailCandidates as $candidate) {
	if (
		$candidate !== null
		&& is_file($candidate . '/lib/Service/MessageProvider.php')
	) {
		$monthlyStatusEmailRoot = $candidate;
		break;
	}
}

if ($monthlyStatusEmailRoot === null) {
	throw new RuntimeException(
		'Monthly Status Email app not found. '
		. 'Set MONTHLY_STATUS_EMAIL_ROOT to the app directory.',
	);
}

spl_autoload_register(
	static function (string $class) use (
		$appRoot,
		$serverRoot,
		$monthlyStatusEmailRoot,
	): void {
		$prefixes = [
			'OCA\\NmcEmailTemplate\\' => $appRoot . '/lib/',
			'OCA\\MonthlyStatusEmail\\' => $monthlyStatusEmailRoot . '/lib/',
			'OCP\\' => $serverRoot . '/lib/public/',
			'OC\\' => $serverRoot . '/lib/private/',
		];

		foreach ($prefixes as $prefix => $directory) {
			if (!str_starts_with($class, $prefix)) {
				continue;
			}

			$relativeClass = substr($class, strlen($prefix));
			$file = $directory
				. str_replace('\\', '/', $relativeClass)
				. '.php';

			if (is_file($file)) {
				require_once $file;
			}

			return;
		}
	},
);
