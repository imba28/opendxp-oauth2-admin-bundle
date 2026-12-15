<?php

declare(strict_types=1);

namespace Imba28\OpenDxpOAuth2AdminBundle\DependencyInjection;

use Symfony\Component\Config\Definition\Builder\TreeBuilder;
use Symfony\Component\Config\Definition\ConfigurationInterface;

/**
 * @phpstan-type ClientConfig array{
 *     label: string,
 *     scopes: string[],
 *     claims: array{id: string, username: string, email: ?string, firstname: ?string, lastname: ?string, groups: ?string},
 *     link_existing_users: 'none'|'username'|'email',
 *     pkce: bool,
 *     create_users: bool,
 *     language: string,
 *     folder: ?string,
 *     admin_groups: string[],
 *     roles: array<string, string[]>,
 * }
 */
final class Configuration implements ConfigurationInterface
{
    public function getConfigTreeBuilder(): TreeBuilder
    {
        $treeBuilder = new TreeBuilder('opendxp_oauth2_admin');

        $treeBuilder->getRootNode()
            ->children()
                ->arrayNode('clients')
                    ->info('Keyed by the name of the client in knpu_oauth2_client.clients')
                    ->useAttributeAsKey('name')
                    ->arrayPrototype()
                        ->validate()
                            ->ifTrue(static fn (array $client): bool => $client['create_users'] && [] === $client['admin_groups'] && [] === $client['roles'])
                            ->thenInvalid('"create_users" requires "admin_groups" or "roles", otherwise every user of the provider could log in.')
                        ->end()
                        ->validate()
                            ->always(static function (array $client): array {
                                $client['create_users'] ??= [] !== $client['admin_groups'] || [] !== $client['roles'];

                                return $client;
                            })
                        ->end()
                        ->children()
                            ->scalarNode('label')
                                ->info('Text of the button on the login page')
                                ->isRequired()
                                ->cannotBeEmpty()
                            ->end()
                            ->arrayNode('scopes')
                                ->scalarPrototype()->end()
                                ->defaultValue([])
                            ->end()
                            ->arrayNode('claims')
                                ->info('Keys of the resource owner data, nested values with dots (e.g. "user.email")')
                                ->addDefaultsIfNotSet()
                                ->children()
                                    ->scalarNode('id')
                                        ->info('Unique and immutable id of the user at the provider, the OpenDXP user is linked to it')
                                        ->defaultValue('sub')
                                        ->cannotBeEmpty()
                                    ->end()
                                    ->scalarNode('username')->defaultValue('preferred_username')->cannotBeEmpty()->end()
                                    ->scalarNode('email')->defaultValue('email')->end()
                                    ->scalarNode('firstname')->defaultValue('given_name')->end()
                                    ->scalarNode('lastname')->defaultValue('family_name')->end()
                                    ->scalarNode('groups')->defaultValue('groups')->end()
                                ->end()
                            ->end()
                            ->enumNode('link_existing_users')
                                ->info('Link existing OpenDXP users which are not linked to a provider yet on their first login: "username" or "email" (only if the provider verifies the addresses and users can\'t change them)')
                                ->values(['none', 'username', 'email'])
                                ->defaultValue('none')
                            ->end()
                            ->booleanNode('pkce')
                                ->info('Require PKCE, enable it in the knpu client with provider_options.pkceMethod: S256')
                                ->defaultFalse()
                            ->end()
                            ->booleanNode('create_users')
                                ->info('Create unknown users on their first login, enabled by default with "admin_groups" or "roles"')
                                ->defaultNull()
                            ->end()
                            ->scalarNode('language')
                                ->info('Admin language of created users')
                                ->defaultValue('en')
                            ->end()
                            ->scalarNode('folder')
                                ->info('Name of the user folder for created users, created if missing. Users are created at the top level without it.')
                                ->defaultNull()
                            ->end()
                            ->arrayNode('admin_groups')
                                ->info('Members of these groups are admins')
                                ->scalarPrototype()->end()
                                ->defaultValue([])
                            ->end()
                            ->arrayNode('roles')
                                ->info('OpenDXP role name => groups whose members get the role')
                                ->useAttributeAsKey('role')
                                ->arrayPrototype()
                                    ->scalarPrototype()->end()
                                ->end()
                                ->defaultValue([])
                            ->end()
                        ->end()
                    ->end()
                ->end()
            ->end();

        return $treeBuilder;
    }
}
