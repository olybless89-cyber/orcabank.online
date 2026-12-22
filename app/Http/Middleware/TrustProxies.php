<?php

namespace App\Http\Middleware;

use Closure;
use Fideloper\Proxy\TrustProxies as Middleware;
use Illuminate\Http\Request;

class TrustProxies extends Middleware
{
    /**
     * The trusted proxies for this application.
     *
     * @var array|string|null
     */
    protected $proxies = '*';

    /**
     * The headers that should be used to detect proxies.
     *
     * @var int
     */
    protected $headers = Request::HEADER_X_FORWARDED_FOR | Request::HEADER_X_FORWARDED_HOST | Request::HEADER_X_FORWARDED_PORT | Request::HEADER_X_FORWARDED_PROTO | Request::HEADER_X_FORWARDED_AWS_ELB;

    /**
     * The proxy terminates TLS, so Apache only ever sees its own port (the
     * container's $PORT). Redirects built from the request then leak
     * "http://host:10000/...", which is unreachable. Mirror the forwarded
     * scheme onto the server vars the URL builder reads.
     */
    public function handle(Request $request, Closure $next)
    {
        $proto = $request->header('X-Forwarded-Proto');

        if ($proto === 'https' || $proto === 'http') {
            $request->server->set('HTTPS', $proto === 'https' ? 'on' : 'off');
            $request->server->set('SERVER_PORT', $proto === 'https' ? 443 : 80);
        }

        return parent::handle($request, $next);
    }
}
