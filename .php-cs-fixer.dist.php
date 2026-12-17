<?php

declare(strict_types=1);

use Nextcloud\CodingStandard\Config;

require_once __DIR__ . '/vendor/autoload.php';

$config = new Config();

$config
	->getFinder()
	->notPath('node_modules')
	->notPath('l10n')
	->notPath('src')
	->notPath('vendor')
	->notPath('vendor-bin')
	->in(__DIR__);

return $config;
