<?php

namespace App\Support;

/**
 * Turns a YouTube or Vimeo page/share URL into a safe embed. Only those two
 * providers are accepted: the URL is parsed, its host must be on the
 * allow-list exactly, and the video id must match the provider's format.
 * The iframe src is then built here from the id. Nothing the merchant typed
 * is ever used as the src, so pasted <iframe> markup, other hosts and
 * look-alike hosts (youtube.com.evil.example, evil.example/?youtube.com) are
 * all rejected.
 */
class VideoEmbed
{
    private const YOUTUBE_HOSTS = ['youtube.com', 'www.youtube.com', 'm.youtube.com', 'music.youtube.com', 'youtube-nocookie.com', 'www.youtube-nocookie.com'];
    private const YOUTU_BE = 'youtu.be';
    private const VIMEO_HOSTS = ['vimeo.com', 'www.vimeo.com', 'player.vimeo.com'];

    private const YOUTUBE_ID = '/^[A-Za-z0-9_-]{11}$/';
    private const VIMEO_ID = '/^[0-9]{1,12}$/';
    private const VIMEO_HASH = '/^[0-9a-f]{6,20}$/';

    /**
     * @return array{provider: 'youtube'|'vimeo', id: string, hash: ?string}|null
     */
    public static function parse(?string $url): ?array
    {
        $url = trim((string) $url);
        if ($url === '' || strlen($url) > 500 || preg_match('/[\s<>"\'`\\\\]/', $url)) {
            return null;
        }

        $parts = parse_url($url);
        if (! $parts || ! in_array(strtolower($parts['scheme'] ?? ''), ['http', 'https'], true)
            || isset($parts['user']) || isset($parts['pass']) || isset($parts['port'])) {
            return null;
        }

        $host = strtolower($parts['host'] ?? '');
        $segments = array_values(array_filter(explode('/', $parts['path'] ?? ''), fn ($s) => $s !== ''));
        parse_str($parts['query'] ?? '', $query);

        if ($host === self::YOUTU_BE) {
            return self::youtube($segments[0] ?? null);
        }

        if (in_array($host, self::YOUTUBE_HOSTS, true)) {
            if (($segments[0] ?? null) === 'watch' && count($segments) === 1) {
                return self::youtube(is_string($query['v'] ?? null) ? $query['v'] : null);
            }
            if (in_array($segments[0] ?? null, ['embed', 'shorts', 'live', 'v'], true) && count($segments) === 2) {
                return self::youtube($segments[1]);
            }

            return null;
        }

        if (in_array($host, self::VIMEO_HOSTS, true)) {
            // player.vimeo.com/video/{id}?h={hash}  or  vimeo.com/{id}[/{hash}]
            if ($host === 'player.vimeo.com') {
                if (($segments[0] ?? null) !== 'video' || count($segments) !== 2) {
                    return null;
                }
                $id = $segments[1];
                $hash = is_string($query['h'] ?? null) ? $query['h'] : null;
            } else {
                if (count($segments) < 1 || count($segments) > 2) {
                    return null;
                }
                $id = $segments[0];
                $hash = $segments[1] ?? null;
            }

            if (! preg_match(self::VIMEO_ID, $id) || ($hash !== null && ! preg_match(self::VIMEO_HASH, $hash))) {
                return null;
            }

            return ['provider' => 'vimeo', 'id' => $id, 'hash' => $hash];
        }

        return null;
    }

    /** The iframe src for a parsed video, built only from the validated id. */
    public static function embedUrl(array $video): ?string
    {
        return match ($video['provider'] ?? null) {
            'youtube' => preg_match(self::YOUTUBE_ID, $video['id'] ?? '')
                ? 'https://www.youtube-nocookie.com/embed/' . $video['id']
                : null,
            'vimeo' => preg_match(self::VIMEO_ID, $video['id'] ?? '')
                ? 'https://player.vimeo.com/video/' . $video['id']
                    . (! empty($video['hash']) && preg_match(self::VIMEO_HASH, $video['hash']) ? '?h=' . $video['hash'] : '')
                : null,
            default => null,
        };
    }

    private static function youtube(?string $id): ?array
    {
        return $id !== null && preg_match(self::YOUTUBE_ID, $id)
            ? ['provider' => 'youtube', 'id' => $id, 'hash' => null]
            : null;
    }
}
