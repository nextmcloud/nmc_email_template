<?php

declare(strict_types=1);

/**
 * SPDX-FileCopyrightText: 2018 Marius Blüm <marius@nextcloud.com>
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

namespace OCA\NmcEmailTemplate\Migration;

use OCA\NmcEmailTemplate\EMailTemplate;
use OCP\IConfig;
use OCP\Migration\IOutput;
use OCP\Migration\IRepairStep;

class SetEmailTemplate implements IRepairStep {
	public function __construct(
		private readonly IConfig $config,
	) {
	}

	#[\Override]
	public function getName(): string {
		return 'Set the custom email template';
	}

	#[\Override]
	public function run(IOutput $output): void {
		$this->config->setSystemValue(
			'mail_template_class',
			EMailTemplate::class,
		);
	}
}
