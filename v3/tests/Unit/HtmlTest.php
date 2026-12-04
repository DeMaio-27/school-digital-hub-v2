<?php

declare(strict_types=1);

use App\Support\Html;
use PHPUnit\Framework\TestCase;

final class HtmlTest extends TestCase
{
    public function testEscapesHtmlSpecialCharacters(): void
    {
        self::assertSame(
            '&lt;script&gt;alert(&quot;x&quot;)&lt;/script&gt;',
            Html::escape('<script>alert("x")</script>')
        );
    }

    public function testHandlesNullValues(): void
    {
        self::assertSame('', Html::escape(null));
    }
}
