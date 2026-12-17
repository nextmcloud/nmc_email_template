<?php

declare(strict_types=1);

/**
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

namespace OCA\NmcEmailTemplate\Tests;

use OCA\NmcEmailTemplate\EMailTemplate;
use OCA\NmcEmailTemplate\Migration\SetEmailTemplate;
use OCA\NmcEmailTemplate\Migration\UnsetEmailTemplate;
use OCP\IConfig;
use OCP\Migration\IOutput;
use OCP\Migration\IRepairStep;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;

class MigrationTest extends TestCase {
	private const CONFIG_KEY = 'mail_template_class';

	private IConfig&MockObject $config;
	private IOutput&MockObject $output;

	protected function setUp(): void {
		parent::setUp();

		$this->config = $this->createMock(IConfig::class);
		$this->output = $this->createMock(IOutput::class);
	}

	public function testSetMigrationImplementsRepairStep(): void {
		$migration = new SetEmailTemplate($this->config);

		self::assertInstanceOf(IRepairStep::class, $migration);
	}

	public function testUnsetMigrationImplementsRepairStep(): void {
		$migration = new UnsetEmailTemplate($this->config);

		self::assertInstanceOf(IRepairStep::class, $migration);
	}

	public function testSetMigrationName(): void {
		$migration = new SetEmailTemplate($this->config);

		self::assertSame(
			'Set the custom email template',
			$migration->getName(),
		);
	}

	public function testUnsetMigrationName(): void {
		$migration = new UnsetEmailTemplate($this->config);

		self::assertSame(
			'Reset the email template to default',
			$migration->getName(),
		);
	}

	public function testSetCustomEmailTemplate(): void {
		$this->config
			->expects(self::once())
			->method('setSystemValue')
			->with(self::CONFIG_KEY, EMailTemplate::class);

		$this->config
			->expects(self::never())
			->method('deleteSystemValue');

		$migration = new SetEmailTemplate($this->config);
		$migration->run($this->output);
	}

	public function testUnsetCustomEmailTemplate(): void {
		$this->config
			->expects(self::once())
			->method('getSystemValue')
			->with(self::CONFIG_KEY)
			->willReturn(EMailTemplate::class);

		$this->config
			->expects(self::once())
			->method('deleteSystemValue')
			->with(self::CONFIG_KEY);

		$this->config
			->expects(self::never())
			->method('setSystemValue');

		$migration = new UnsetEmailTemplate($this->config);
		$migration->run($this->output);
	}

	/**
	 * @dataProvider unrelatedTemplateProvider
	 */
	public function testUnsetPreservesUnrelatedTemplate(
		mixed $configuredTemplate,
	): void {
		$this->config
			->expects(self::once())
			->method('getSystemValue')
			->with(self::CONFIG_KEY)
			->willReturn($configuredTemplate);

		$this->config
			->expects(self::never())
			->method('deleteSystemValue');

		$this->config
			->expects(self::never())
			->method('setSystemValue');

		$migration = new UnsetEmailTemplate($this->config);
		$migration->run($this->output);
	}

	public static function unrelatedTemplateProvider(): array {
		return [
			'default template' => [
				\OC\Mail\EMailTemplate::class,
			],
			'third-party template' => [
				'OCA\\OtherApp\\EMailTemplate',
			],
			'empty configuration' => [''],
			'null configuration' => [null],
			'disabled configuration' => [false],
		];
	}
}
