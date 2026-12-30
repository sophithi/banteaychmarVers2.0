<?php

namespace Tests\Unit;

use App\Models\SiteSetting;
use PHPUnit\Framework\TestCase;

class VideoEmbedTest extends TestCase
{
    public function test_supported_video_links_are_converted_to_embeds(): void
    {
        $this->assertSame('https://player.vimeo.com/video/123456', SiteSetting::embed('https://vimeo.com/123456'));
        $this->assertSame('https://www.youtube-nocookie.com/embed/abcdefghijk', SiteSetting::embed('https://youtu.be/abcdefghijk'));
        $this->assertNull(SiteSetting::embed('https://vimeo.com.example.org/123456'));
    }
}
