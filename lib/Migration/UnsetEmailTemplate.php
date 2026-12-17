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

class UnsetEmailTemplate implements IRepairStep {
	public function __construct(
		private readonly IConfig $config,
	) {
	}

	#[\Override]
	public function getName(): string {
		return 'Reset the email template to default';
	}

	#[\Override]
	public function run(IOutput $output): void {
		if (
			$this->config->getSystemValue('mail_template_class')
			=== EMailTemplate::class
		) {
			$this->config->deleteSystemValue('mail_template_class');
		}
	}
}
