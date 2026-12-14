<?php

declare(strict_types=1);

namespace Orchestra\Core\Tests;

use Orchestra\Core\Plugin;
use PHPUnit\Framework\TestCase;

final class PluginVersionTest extends TestCase
{
    public function testVersionMatchesThePluginHeader(): void
    {
        $header = (string) \file_get_contents(__DIR__ . '/../orchestra-core.php');
        $this->assertSame(1, \preg_match('/^ \* Version:\s+(\S+)$/m', $header, $match));
        $this->assertSame($match[1], Plugin::VERSION, 'bump Plugin::VERSION together with the header');
    }
}
