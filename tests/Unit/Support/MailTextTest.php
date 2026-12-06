<?php

namespace Tests\Unit\Support;

use App\Support\MailText;
use PHPUnit\Framework\TestCase;

class MailTextTest extends TestCase
{
    public function test_link_and_image_syntax_is_escaped(): void
    {
        $this->assertSame('\[Pay here\](https://x.test)', MailText::plain('[Pay here](https://x.test)'));
        $this->assertSame('!\[\](https://x.test/p.png)', MailText::plain('![](https://x.test/p.png)'));
        $this->assertSame('\<https://x.test\>', MailText::plain('<https://x.test>'));
    }

    public function test_backslash_is_escaped_first(): void
    {
        $this->assertSame('a\\\\\[b', MailText::plain('a\\[b'));
    }

    public function test_ordinary_text_is_unchanged(): void
    {
        $this->assertSame("Mary-Jane's dog, 2 meals a day!", MailText::plain("Mary-Jane's dog, 2 meals a day!"));
    }
}
