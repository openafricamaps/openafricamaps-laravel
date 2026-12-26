<?php

declare(strict_types=1);

namespace OpenAfricaMaps\Laravel\View;

use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Serves the script of `<x-oam-map>` from the package, so that nothing has to be
 * published nor loaded from another site.
 */
final class MapScript
{
    public const PATH = __DIR__.'/../../resources/dist/oam-map.js';

    /** Changes with the file: browsers keep each version for good. */
    public static function version(): string
    {
        static $version = null;

        return is_string($version) ? $version : $version = substr((string) hash_file('xxh128', self::PATH), 0, 12);
    }

    public function __invoke(Request $request, string $version): Response
    {
        $script = (string) file_get_contents(self::PATH);
        $response = new Response($script, headers: [
            // No `.js` in the address: some web servers look for such files on
            // the disk, and never ask Laravel.
            'Content-Type' => 'text/javascript; charset=utf-8',
            'Cache-Control' => $version === self::version() ? 'public, max-age=31536000, immutable' : 'no-cache',
            'Vary' => 'Accept-Encoding',
            'X-Content-Type-Options' => 'nosniff',
        ]);
        // Four times smaller. Not every web server compresses what PHP sends.
        if (function_exists('gzencode') && ! ini_get('zlib.output_compression') && in_array('gzip', $request->getEncodings(), true)) {
            $response->setContent((string) gzencode($script, 6));
            $response->headers->set('Content-Encoding', 'gzip');
        }

        return $response;
    }
}
