<?php

namespace Tests\Unit;

use App\Support\HtmlSanitizer;
use PHPUnit\Framework\TestCase;

class HtmlSanitizerTest extends TestCase
{
    public function test_keeps_the_markup_the_editor_produces(): void
    {
        $html = '<p>Corra <strong>5 km</strong> e <em>respire</em></p><ul><li>um</li><li>dois</li></ul>';

        $this->assertSame($html, HtmlSanitizer::clean($html));
    }

    public function test_removes_scripts_and_event_handlers(): void
    {
        $clean = HtmlSanitizer::clean('<p onclick="alert(1)" style="x">oi</p><script>alert(1)</script><img src=x onerror=alert(1)><iframe src="//evil"></iframe>');

        $this->assertSame('<p>oi</p>', $clean);
    }

    public function test_drops_unsafe_link_schemes_and_hardens_safe_links(): void
    {
        $this->assertSame('<a>x</a>', HtmlSanitizer::clean('<a href="javascript:alert(1)">x</a>'));
        $this->assertSame('<a>x</a>', HtmlSanitizer::clean("<a href=\"java\nscript:alert(1)\">x</a>"));
        $this->assertSame('<a>x</a>', HtmlSanitizer::clean('<a href="data:text/html;base64,AAAA">x</a>'));
        $this->assertSame(
            '<a href="https://ora.run" target="_blank" rel="noopener noreferrer">x</a>',
            HtmlSanitizer::clean('<a href="https://ora.run" onmouseover="x()">x</a>')
        );
    }

    public function test_unknown_tags_keep_only_their_text(): void
    {
        $this->assertSame('<p>texto</p>', HtmlSanitizer::clean('<custom-tag><p>texto</p></custom-tag>'));
    }

    public function test_empty_and_null_return_an_empty_string(): void
    {
        $this->assertSame('', HtmlSanitizer::clean(null));
        $this->assertSame('', HtmlSanitizer::clean('  '));
    }
}
