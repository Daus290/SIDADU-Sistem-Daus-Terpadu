<?php

namespace App\Filters;

use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\IncomingRequest;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;

/**
 * Semua halaman SIDadu bersifat pribadi: jangan disimpan cache browser bersama, proxy,
 * atau LiteSpeed Cache di hosting, dan jangan diindeks.
 */
class PrivatFilter implements FilterInterface
{
    public function before(RequestInterface $request, $arguments = null)
    {
        return null;
    }

    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null)
    {
        $response->setHeader('Cache-Control', 'no-store, no-cache, max-age=0, private');
        $response->setHeader('Pragma', 'no-cache');
        $response->setHeader('X-LiteSpeed-Cache-Control', 'no-cache');
        $response->setHeader('X-Robots-Tag', 'noindex, nofollow');
        $response->setHeader('Referrer-Policy', 'same-origin');
        $response->setHeader('X-Content-Type-Options', 'nosniff');
        $response->setHeader('X-Frame-Options', 'DENY');

        // HSTS dari aplikasi: di hosting, header .htaccess (env=HTTPS) tidak ikut pada respons PHP.
        if ($request instanceof IncomingRequest && $request->isSecure()) {
            $response->setHeader('Strict-Transport-Security', 'max-age=31536000');
        }

        return $response;
    }
}
