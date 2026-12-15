<?php

declare(strict_types=1);

namespace Imba28\OpenDxpOAuth2AdminBundle\Security;

use Symfony\Component\Security\Http\Authenticator\Token\PostAuthenticationToken;

/**
 * Own token class, so the two-factor authentication of OpenDXP (scheb/2fa, configured by token class)
 * is skipped. The provider is responsible for multi-factor authentication.
 */
final class OAuth2AdminToken extends PostAuthenticationToken
{
}
