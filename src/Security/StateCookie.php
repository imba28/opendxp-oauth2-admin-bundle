<?php

declare(strict_types=1);

namespace Imba28\OpenDxpOAuth2AdminBundle\Security;

use Symfony\Component\HttpFoundation\Cookie;
use Symfony\Component\HttpFoundation\Request;

/**
 * Keeps the OAuth2 state and the PKCE code verifier in an own cookie instead of the session.
 *
 * OpenDXP sends the session cookie with SameSite=Strict, so the browser does not send it with the
 * redirect back from the provider and values stored in the session would be lost. This cookie is
 * SameSite=Lax, HttpOnly, short-lived and only sent to the login routes.
 */
final class StateCookie
{
    public const string NAME = 'opendxp_oauth2_admin_state';

    private const string PATH = '/admin/login/oauth2/';

    private const int LIFETIME = 600;

    public static function generateState(): string
    {
        return bin2hex(random_bytes(32));
    }

    public static function create(string $client, string $state, ?string $codeVerifier, Request $request): Cookie
    {
        return Cookie::create(self::NAME, implode(':', [$client, $state, $codeVerifier ?? '']))
            ->withExpires(time() + self::LIFETIME)
            ->withPath(self::PATH)
            ->withSecure($request->isSecure())
            ->withHttpOnly(true)
            ->withSameSite(Cookie::SAMESITE_LAX);
    }

    public static function clear(Request $request): Cookie
    {
        return self::create('', '', null, $request)->withExpires(1);
    }

    /**
     * @return string|null the PKCE code verifier ('' without PKCE), null if the state does not match
     */
    public static function verify(Request $request, string $client): ?string
    {
        $state = (string) $request->query->get('state', '');
        $parts = explode(':', (string) $request->cookies->get(self::NAME, ''));

        if ('' === $state || 3 !== \count($parts) || !hash_equals($client.':'.$state, $parts[0].':'.$parts[1])) {
            return null;
        }

        return $parts[2];
    }
}
