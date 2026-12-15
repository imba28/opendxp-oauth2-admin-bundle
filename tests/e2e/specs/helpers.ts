import { expect, type Page } from '@playwright/test';
import mysql, { type RowDataPacket } from 'mysql2/promise';

export type Claims = Record<string, unknown>;

/** a unique name per test, the tests share one database */
export function unique(prefix: string): string {
    return `${prefix}-${Date.now().toString(36)}${Math.random().toString(36).slice(2, 6)}`;
}

/**
 * The username at the mock provider becomes the "sub" claim, the other claims are given as JSON.
 */
export async function loginWithProvider(page: Page, label: string, sub: string, claims: Claims): Promise<void> {
    await page.goto('/admin/login');
    await page.getByRole('button', { name: label }).click();

    await expect(page).toHaveURL(/^http:\/\/oidc:8080\//);
    await page.locator('input[name="username"]').fill(sub);
    await page.locator('textarea[name="claims"]').fill(JSON.stringify(claims));
    await page.getByRole('button', { name: 'Sign-in' }).click();
}

export type CurrentUser = { id: number; name: string; admin: boolean; roles: number[] };

export async function expectAdmin(page: Page): Promise<CurrentUser> {
    await expect(page).toHaveURL(/\/admin\/?(\?|$)/, { timeout: 30_000 });
    const handle = await page.waitForFunction(
        () => (window as any).opendxp?.currentuser,
        null,
        { timeout: 30_000 },
    );

    return (await handle.jsonValue()) as CurrentUser;
}

export async function expectLoginFailed(page: Page): Promise<void> {
    await expect(page).toHaveURL(/\/admin\/login\?auth_failed=true$/);
}

let connection: mysql.Connection | undefined;

async function db(): Promise<mysql.Connection> {
    connection ??= await mysql.createConnection(process.env.DATABASE_URL ?? 'mysql://opendxp:opendxp@db/opendxp');

    return connection;
}

export type UserRow = {
    id: number;
    parentId: number;
    name: string;
    email: string | null;
    firstname: string | null;
    lastname: string | null;
    admin: number;
    roles: string | null;
    provider: string | null;
};

export async function findUser(where: 'name' | 'provider', value: string): Promise<UserRow | undefined> {
    const [rows] = await (await db()).query<RowDataPacket[]>(
        `SELECT * FROM users WHERE type = 'user' AND ${where} = ?`,
        [value],
    );

    return rows[0] as UserRow | undefined;
}

export async function findId(type: 'role' | 'userfolder', name: string): Promise<number | undefined> {
    const [rows] = await (await db()).query<RowDataPacket[]>('SELECT id FROM users WHERE type = ? AND name = ?', [type, name]);

    return rows[0]?.id;
}

export async function createUser(name: string, admin = false, email: string | null = null): Promise<number> {
    const [result] = await (await db()).query<mysql.ResultSetHeader>(
        "INSERT INTO users (parentId, type, name, password, active, admin, email) VALUES (0, 'user', ?, ?, 1, ?, ?)",
        [name, 'not-a-valid-hash', admin ? 1 : 0, email],
    );

    return result.insertId;
}

export async function closeDb(): Promise<void> {
    await connection?.end();
    connection = undefined;
}

export async function requestPasswordReset(page: Page, username: string): Promise<void> {
    await page.goto('/admin/login/lostpassword');
    await page.locator('input[name="username"]').fill(username);
    await page.locator('button[type="submit"]').click();
    await expect(page.locator('.text.success')).toBeVisible();
}

export async function countMails(to: string): Promise<number> {
    const url = new URL('/api/v1/search', process.env.MAIL_URL ?? 'http://mail:8025');
    url.searchParams.set('query', `to:"${to}"`);
    const response = await fetch(url);
    expect(response.ok).toBe(true);

    return ((await response.json()) as { messages_count: number }).messages_count;
}
