<?php

declare(strict_types=1);

namespace Imba28\OpenDxpOAuth2AdminBundle\Controller;

use Imba28\OpenDxpOAuth2AdminBundle\DependencyInjection\Configuration;
use Imba28\OpenDxpOAuth2AdminBundle\Security\OAuth2AdminAuthenticator;
use Imba28\OpenDxpOAuth2AdminBundle\Security\StateCookie;
use KnpU\OAuth2ClientBundle\Client\ClientRegistry;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\Routing\Attribute\Route;

/**
 * @phpstan-import-type ClientConfig from Configuration
 */
final readonly class OAuth2Controller
{
    /**
     * @param array<string, ClientConfig> $clients
     */
    public function __construct(
        private ClientRegistry $clientRegistry,
        private array $clients,
    ) {
    }

    #[Route('/admin/login/oauth2/{client}', name: 'opendxp_oauth2_admin_connect', methods: ['GET'])]
    public function connect(Request $request, string $client): RedirectResponse
    {
        if (!isset($this->clients[$client])) {
            throw new NotFoundHttpException();
        }

        $state = StateCookie::generateState();
        $oauth2Client = $this->clientRegistry->getClient($client);
        $oauth2Client->setAsStateless();

        $response = $oauth2Client->redirect($this->clients[$client]['scopes'], ['state' => $state]);

        $codeVerifier = $oauth2Client->getOAuth2Provider()->getPkceCode();
        if ($this->clients[$client]['pkce'] && empty($codeVerifier)) {
            throw new \LogicException(\sprintf('PKCE is required for the client "%s", set provider_options.pkceMethod: S256 in its knpu_oauth2_client config or disable "pkce" for it in opendxp_oauth2_admin.', $client));
        }

        $response->headers->setCookie(StateCookie::create($client, $state, $codeVerifier ?: null, $request));

        return $response;
    }

    #[Route('/admin/login/oauth2/{client}/check', name: OAuth2AdminAuthenticator::CHECK_ROUTE, methods: ['GET'])]
    public function check(): never
    {
        // only reached for unknown clients, the authenticator handles the others
        throw new NotFoundHttpException();
    }
}
