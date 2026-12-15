import { expect, test } from '@playwright/test';
import {
    closeDb,
    countMails,
    createUser,
    expectAdmin,
    expectLoginFailed,
    findId,
    findUser,
    loginWithProvider,
    requestPasswordReset,
    unique,
} from './helpers';

test.afterAll(closeDb);

test('the login page has a button per client', async ({ page }) => {
    await page.goto('/admin/login');

    await expect(page.getByRole('button', { name: 'Log in with Mock' })).toBeVisible();
    await expect(page.getByRole('button', { name: 'Log in with Linking' })).toBeVisible();
    // the password login stays available
    await expect(page.locator('#form-element')).toBeVisible();
});

test.describe('client with groups (creates users, manages permissions)', () => {
    test('creates an admin on the first login', async ({ page }) => {
        const sub = unique('sub');
        const username = unique('admin');

        await loginWithProvider(page, 'Log in with Mock', sub, {
            preferred_username: username,
            email: `${username}@example.test`,
            given_name: 'Ada',
            family_name: 'Admin',
            groups: ['cms-admins'],
        });

        const current = await expectAdmin(page);
        expect(current.name).toBe(username);
        expect(current.admin).toBe(true);

        const user = await findUser('provider', `oauth2:mock:${sub}`);
        expect(user).toMatchObject({
            name: username,
            email: `${username}@example.test`,
            firstname: 'Ada',
            lastname: 'Admin',
            admin: 1,
            parentId: await findId('userfolder', 'SSO'),
        });
    });

    test('maps groups to roles', async ({ page }) => {
        const sub = unique('sub');
        const username = unique('editor');

        await loginWithProvider(page, 'Log in with Mock', sub, { preferred_username: username, groups: ['cms-editors'] });

        const current = await expectAdmin(page);
        expect(current.admin).toBe(false);

        const user = await findUser('provider', `oauth2:mock:${sub}`);
        expect(user?.admin).toBe(0);
        expect(user?.roles).toBe(String(await findId('role', 'Editor')));
    });

    test('rejects users in none of the groups and creates no user', async ({ page }) => {
        const sub = unique('sub');
        const username = unique('outsider');

        await loginWithProvider(page, 'Log in with Mock', sub, { preferred_username: username, groups: ['other'] });

        await expectLoginFailed(page);
        expect(await findUser('name', username)).toBeUndefined();
    });

    test('identifies users by sub and updates permissions on every login', async ({ browser }) => {
        const sub = unique('sub');
        const username = unique('user');

        const first = await browser.newPage();
        await loginWithProvider(first, 'Log in with Mock', sub, { preferred_username: username, groups: ['cms-admins'] });
        const created = await expectAdmin(first);
        await first.close();

        const second = await browser.newPage();
        await loginWithProvider(second, 'Log in with Mock', sub, { preferred_username: unique('renamed'), groups: ['cms-editors'] });
        const current = await expectAdmin(second);
        expect(current.id).toBe(created.id);
        expect(current.name).toBe(username);
        expect(current.admin).toBe(false);
        await second.close();

        const third = await browser.newPage();
        await loginWithProvider(third, 'Log in with Mock', sub, { preferred_username: username, groups: [] });
        await expectLoginFailed(third);
        await third.close();
    });

    test('does not log in as an existing user with the same name', async ({ page }) => {
        const username = unique('existing');
        await createUser(username, true);

        await loginWithProvider(page, 'Log in with Mock', unique('sub'), { preferred_username: username, groups: ['cms-admins'] });

        await expectLoginFailed(page);
        expect((await findUser('name', username))?.provider).toBeNull();
    });
});

test.describe('client linking existing users by username', () => {
    test('links an existing user on the first login', async ({ page }) => {
        const sub = unique('sub');
        const username = unique('linked');
        const id = await createUser(username);

        await loginWithProvider(page, 'Log in with Linking', sub, { preferred_username: username });

        const current = await expectAdmin(page);
        expect(current.id).toBe(id);
        expect((await findUser('name', username))?.provider).toBe(`oauth2:linking:${sub}`);
    });

    test('does not link a user that is linked to another provider account', async ({ browser }) => {
        const username = unique('taken');
        await createUser(username);

        const first = await browser.newPage();
        await loginWithProvider(first, 'Log in with Linking', unique('sub'), { preferred_username: username });
        await expectAdmin(first);
        await first.close();

        const second = await browser.newPage();
        await loginWithProvider(second, 'Log in with Linking', unique('sub'), { preferred_username: username });
        await expectLoginFailed(second);
        await second.close();
    });

    test('does not create unknown users', async ({ page }) => {
        const username = unique('unknown');

        await loginWithProvider(page, 'Log in with Linking', unique('sub'), { preferred_username: username });

        await expectLoginFailed(page);
        expect(await findUser('name', username)).toBeUndefined();
    });
});

test('only users without a provider can reset their password', async ({ browser, page }) => {
    const created = unique('created');
    const linked = unique('linked');
    const local = unique('local');
    await createUser(linked, false, `${linked}@example.test`);
    await createUser(local, false, `${local}@example.test`);

    for (const [label, username, groups] of [
        ['Log in with Mock', created, ['cms-editors']],
        ['Log in with Linking', linked, []],
    ] as const) {
        const login = await browser.newPage();
        await loginWithProvider(login, label, unique('sub'), {
            preferred_username: username,
            email: `${username}@example.test`,
            groups,
        });
        await expectAdmin(login);
        await login.close();
    }

    await requestPasswordReset(page, created);
    await requestPasswordReset(page, linked);
    await requestPasswordReset(page, local);

    await expect.poll(() => countMails(`${local}@example.test`)).toBe(1);
    expect(await countMails(`${created}@example.test`)).toBe(0);
    expect(await countMails(`${linked}@example.test`)).toBe(0);
});

test.describe('state and PKCE', () => {
    test('rejects a callback without the state cookie', async ({ page }) => {
        await page.goto('/admin/login/oauth2/mock/check?code=abc&state=forged');

        await expectLoginFailed(page);
    });

    test('rejects a callback with another state', async ({ page }) => {
        await page.goto('/admin/login');
        await page.getByRole('button', { name: 'Log in with Mock' }).click();
        await expect(page).toHaveURL(/^http:\/\/oidc:8080\//);

        await page.goto('/admin/login/oauth2/mock/check?code=abc&state=forged');

        await expectLoginFailed(page);
    });

    test('sends a PKCE challenge to the provider', async ({ page }) => {
        await page.goto('/admin/login');
        await page.getByRole('button', { name: 'Log in with Mock' }).click();

        const url = new URL(page.url());
        expect(url.searchParams.get('code_challenge_method')).toBe('S256');
        expect(url.searchParams.get('code_challenge')).toMatch(/^[\w-]{43}$/);
        expect(url.searchParams.get('state')).toMatch(/^[0-9a-f]{64}$/);
    });

    test('sends no PKCE challenge if it is not enabled', async ({ page }) => {
        await page.goto('/admin/login');
        await page.getByRole('button', { name: 'Log in with Linking' }).click();

        await expect(page).toHaveURL(/^http:\/\/oidc:8080\//);
        const url = new URL(page.url());
        expect(url.searchParams.has('code_challenge')).toBe(false);
        expect(url.searchParams.get('state')).toMatch(/^[0-9a-f]{64}$/);
    });

    test('returns 404 for unknown clients', async ({ page }) => {
        const response = await page.goto('/admin/login/oauth2/unknown');

        expect(response?.status()).toBe(404);
    });
});
