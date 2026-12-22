<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Transparently strips legacy CI3 /index.php/<path> prefixes so old bookmarks
 * and scripts resolve identically to canonical Laravel routes.
 */
class StripIndexPhpPrefix
{
    /**
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $uri = (string) $request->server->get('REQUEST_URI', '');

        if (preg_match('~^((?:/[^/?#]+)*)/index\.php(/.*|\?.*|$)~', $uri, $matches) === 1) {
            $prefix = $matches[1];
            $tail = $matches[2];
            $stripped = $prefix.($tail !== '' ? $tail : '/');
            if (str_starts_with($stripped, '?')) {
                $stripped = '/'.$stripped;
            } elseif ($prefix !== '' && str_starts_with($tail, '?')) {
                $stripped = $prefix.'/'.$tail;
            }

            $server = $request->server->all();
            $server['REQUEST_URI'] = $stripped;
            unset($server['PATH_INFO'], $server['ORIG_PATH_INFO']);

            $rewritten = $request->duplicate(null, null, null, null, null, $server);
            if ($request->hasSession()) {
                $rewritten->setLaravelSession($request->session());
            }

            return $next($rewritten);
        }

        return $next($request);
    }
}
