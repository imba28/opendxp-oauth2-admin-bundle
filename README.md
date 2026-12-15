# OpenDXP OAuth2 Admin Bundle

Log in to the [OpenDXP](https://www.opendxp.io) admin with an OpenID Connect provider like Authentik, Authelia,
Keycloak or Okta, configured in
[knpuniversity/oauth2-client-bundle](https://github.com/knpuniversity/oauth2-client-bundle).

- one login button per provider, next to the password login
- creates or links OpenDXP users on their first login
- sets the admin flag and roles from the groups of the provider

## Installation

```bash
composer require imba28/opendxp-oauth2-admin-bundle
```

Register the bundles in `config/bundles.php`:

```php
return [
    // ...
    KnpU\OAuth2ClientBundle\KnpUOAuth2ClientBundle::class => ['all' => true],
    Imba28\OpenDxpOAuth2AdminBundle\OpenDxpOAuth2AdminBundle::class => ['all' => true],
];
```

Import the routes in `config/routes.yaml`:

```yaml
opendxp_oauth2_admin:
    resource: "@OpenDxpOAuth2AdminBundle/config/routes.php"
```

Allow anonymous access to the login routes in `config/packages/security.yaml`, before the rule for `^/admin`:

```yaml
security:
    access_control:
        # ...
        - { path: ^/admin/login/oauth2/, roles: PUBLIC_ACCESS }
        - { path: ^/admin, roles: ROLE_OPENDXP_USER }
```

## Configuration

Configure a knpu client and register `https://<your-host>/admin/login/oauth2/<client>/check` as redirect URI at
the provider:

```yaml
# config/packages/knpu_oauth2_client.yaml
knpu_oauth2_client:
    clients:
        authentik:
            type: generic
            provider_class: League\OAuth2\Client\Provider\GenericProvider
            client_id: '%env(AUTHENTIK_CLIENT_ID)%'
            client_secret: '%env(AUTHENTIK_CLIENT_SECRET)%'
            redirect_route: opendxp_oauth2_admin_check
            redirect_params: { client: authentik }
            provider_options:
                urlAuthorize: '%env(AUTHENTIK_AUTHORIZE_URL)%'
                urlAccessToken: '%env(AUTHENTIK_TOKEN_URL)%'
                urlResourceOwnerDetails: '%env(AUTHENTIK_USERINFO_URL)%'
                scopeSeparator: ' '
                pkceMethod: S256 # PKCE, if unsupported remove it and "pkce" below
```

Then enable the client for the admin login:

```yaml
# config/packages/opendxp_oauth2_admin.yaml
opendxp_oauth2_admin:
    clients:
        authentik:                      # name of the knpu client
            label: Log in with Authentik
            scopes: [openid, profile, email]
            claims:                     # these are the defaults, nested keys with dots
                id: sub                 # must be unique and immutable
                username: preferred_username
                email: email
                firstname: given_name
                lastname: family_name
                groups: groups
            link_existing_users: none   # none (default), username or email
            pkce: true                  # reject logins without PKCE, default: false
            create_users: true          # false: only users who exist in OpenDXP may log in
            language: en                # admin language of created users
            folder: SSO                 # user folder of created users
            admin_groups: [cms-admins]
            roles:                      # OpenDXP role => groups
                Editor: [cms-editors]
```

### Users

Users are identified by their id at the provider (`sub`). On the first login:

- With `admin_groups` or `roles` unknown users are created, unless `create_users` is `false`. Without them
  users are never created, otherwise every user of the provider could log in.
- `link_existing_users` links an existing OpenDXP user with the same `username`, or also by `email`. With
  `none` the login is rejected if the username is already taken.

### Permissions

- With `admin_groups` or `roles` only members of these groups may log in. The admin flag and roles are
  overwritten on every login with the provider.
- Without them permissions are managed in OpenDXP. Create the users there and enable `link_existing_users`
  for their first login.

## Security notes

- **Linking:** anyone who can choose their username or email at the provider can take over the matching
  OpenDXP user. Only enable it while onboarding users, and `email` only with verified addresses.
- **Passwords:** linked users keep their OpenDXP password, which bypasses the group check. Reset it to a
  random value. They get no "lost password" mails, so keep an admin without a provider for emergencies.
- **Two-factor authentication:** the one of OpenDXP is skipped, enforce it at the provider.
- **Reverse proxy:** configure `framework.trusted_proxies`, otherwise the state cookie is not `Secure`.

## Development

```bash
composer install
vendor/bin/phpunit
vendor/bin/phpstan analyse
vendor/bin/rector
```

End-to-end tests (Docker):

```bash
docker compose -f tests/e2e/compose.yaml run --rm --build playwright
docker compose -f tests/e2e/compose.yaml down -v
```

Set `PHP_VERSION` (default `8.3`) and `OPENDXP_VERSION` (default `^1.5`) to test other versions, `E2E_UID` and
`E2E_GID` if your user id is not 1000.

## License

GPL-3.0-or-later, like OpenDXP.
