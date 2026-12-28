<?php

namespace Tests\Feature\Regression;

use App\Support\VideoEmbed;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class VideoTest extends TestCase
{
    public static function urls(): array
    {
        return [
            ['https://www.youtube.com/watch?v=dQw4w9WgXcQ&t=3', 'https://www.youtube-nocookie.com/embed/dQw4w9WgXcQ'],
            ['https://youtu.be/dQw4w9WgXcQ', 'https://www.youtube-nocookie.com/embed/dQw4w9WgXcQ'],
            ['https://www.youtube.com/shorts/dQw4w9WgXcQ', 'https://www.youtube-nocookie.com/embed/dQw4w9WgXcQ'],
            ['https://vimeo.com/123456', 'https://player.vimeo.com/video/123456'],
            ['https://player.vimeo.com/video/123456?h=abcdef12', 'https://player.vimeo.com/video/123456?h=abcdef12'],
            ['https://youtube.com.evil.test/watch?v=dQw4w9WgXcQ', null],
            ['https://evil.test/?youtube.com', null],
            ['<iframe src="https://youtu.be/dQw4w9WgXcQ">', null],
            ['javascript:alert(1)', null],
        ];
    }

    #[DataProvider('urls')]
    public function test_embed(string $url, ?string $src): void
    {
        $this->assertSame($src, VideoEmbed::embedUrl(VideoEmbed::parse($url) ?? []));
    }
}
