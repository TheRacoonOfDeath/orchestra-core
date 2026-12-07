<?php

declare(strict_types=1);

namespace Orchestra\Core\Tests\Ui;

use Orchestra\Core\Ui\Html;
use PHPUnit\Framework\TestCase;

final class HtmlTest extends TestCase
{
    public function testHintEscapesTheTextInTheTitleAndTheTooltip(): void
    {
        $html = Html::hint('Last project "Spring" <2025>', 'Why?');

        $this->assertStringContainsString('data-orchestra-hint', $html);
        $this->assertStringContainsString('aria-label="Why?"', $html);
        $this->assertStringContainsString('title="Last project &quot;Spring&quot; &lt;2025&gt;"', $html);
        $this->assertStringContainsString(
            '<span class="orchestra-hint__text" role="tooltip">Last project &quot;Spring&quot; &lt;2025&gt;</span>',
            $html
        );
        $this->assertStringNotContainsString('<2025>', $html);
    }

    public function testHintHasADefaultLabel(): void
    {
        $this->assertStringContainsString('aria-label="More information"', Html::hint('Text'));
    }
}
