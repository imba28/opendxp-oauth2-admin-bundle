<?php

declare(strict_types=1);

namespace Imba28\OpenDxpOAuth2AdminBundle\Security;

use Imba28\OpenDxpOAuth2AdminBundle\DependencyInjection\Configuration;
use Imba28\OpenDxpOAuth2AdminBundle\User\UserSynchronizer;
use KnpU\OAuth2ClientBundle\Client\ClientRegistry;
use OpenDxp\Bundle\AdminBundle\Security\Authenticator\AdminAbstractAuthenticator;
use OpenDxp\Security\User\User;
use Symfony\Component\EventDispatcher\EventDispatcherInterface;
use Symfony\Component\HttpFoundation\Cookie;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\RouterInterface;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Exception\AuthenticationException;
use Symfony\Component\Security\Http\Authenticator\Passport\Badge\UserBadge;
use Symfony\Component\Security\Http\Authenticator\Passport\Passport;
use Symfony\Component\Security\Http\Authenticator\Passport\SelfValidatingPassport;
use Symfony\Contracts\Translation\TranslatorInterface;

/**
 * Extends the authenticator base class of the OpenDXP admin, so the login behaves like the password login
 * (user language, failure redirect to the login page).
 *
 * @phpstan-import-type ClientConfig from Configuration
 */
final class OAuth2AdminAuthenticator extends AdminAbstractAuthenticator
{
    public const string CHECK_ROUTE = 'opendxp_oauth2_admin_check';

    /**
     * @param array<string, ClientConfig> $clients
     */
    public function __construct(
        EventDispatcherInterface $dispatcher,
        RouterInterface $router,
        TranslatorInterface $translator,
        private readonly ClientRegistry $clientRegistry,
        private readonly UserSynchronizer $userSynchronizer,
        private readonly array $clients,
    ) {
        parent::__construct($dispatcher, $router, $translator);
    }

    public function supports(Request $request): bool
    {
        return self::CHECK_ROUTE === $request->attributes->get('_route')
            && isset($this->clients[$request->attributes->get('client')]);
    }

    public function authenticate(Request $request): Passport
    {
        $clientName = $request->attributes->get('client');

        $codeVerifier = StateCookie::verify($request, $clientName);
        if (null === $codeVerifier) {
            throw new AuthenticationException(\sprintf('Login with "%s" failed: invalid state', $clientName));
        }
        if ($this->clients[$clientName]['pkce'] && '' === $codeVerifier) {
            throw new AuthenticationException(\sprintf('Login with "%s" failed: PKCE code verifier is missing', $clientName));
        }

        try {
            $client = $this->clientRegistry->getClient($clientName);
            $client->setAsStateless();
            if ('' !== $codeVerifier) {
                $client->getOAuth2Provider()->setPkceCode($codeVerifier);
            }
            $data = $client->fetchUserFromToken($client->getAccessToken())->toArray();
        } catch (\Throwable $e) {
            throw new AuthenticationException(\sprintf('Login with "%s" failed: %s', $clientName, $e->getMessage()), 0, $e);
        }

        $user = $this->userSynchronizer->synchronize($clientName, $data);

        return new SelfValidatingPassport(new UserBadge((string) $user->getName(), static fn (): User => new User($user)));
    }

    public function createToken(Passport $passport, string $firewallName): TokenInterface
    {
        return new OAuth2AdminToken($passport->getUser(), $firewallName, $passport->getUser()->getRoles());
    }

    /**
     * Answers with a page that continues to the admin instead of a redirect: the request comes from the
     * provider, so a redirect would still count as cross-site and the browser would not send the
     * SameSite=Strict session cookie of OpenDXP.
     */
    public function onAuthenticationSuccess(Request $request, TokenInterface $token, string $firewallName): Response
    {
        parent::onAuthenticationSuccess($request, $token, $firewallName);

        $url = htmlspecialchars($this->router->generate('opendxp_admin_index', ['_dc' => time()]), \ENT_QUOTES);
        $response = new Response(
            '<!DOCTYPE html><html><head><meta charset="utf-8"><meta http-equiv="refresh" content="0;url='.$url.'"></head>'
            .'<body><a href="'.$url.'">Continue</a></body></html>'
        );
        $response->headers->set('Cache-Control', 'no-store');
        $response->headers->setCookie(new Cookie('opendxp_admin_sid', 'true'));
        $response->headers->setCookie(StateCookie::clear($request));

        return $response;
    }

    public function onAuthenticationFailure(Request $request, AuthenticationException $exception): ?Response
    {
        $this->logger?->warning($exception->getMessage(), ['exception' => $exception->getPrevious() ?? $exception]);

        $response = parent::onAuthenticationFailure($request, $exception);
        $response?->headers->setCookie(StateCookie::clear($request));

        return $response;
    }
}
