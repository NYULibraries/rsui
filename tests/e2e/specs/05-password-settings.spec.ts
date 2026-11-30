import { expect, test } from '@playwright/test';
import { login, mockRequests, resetMock } from '../support/helpers';

/**
 * Journey 5: changing the password.
 *
 * RSBE rejects new passwords shorter than AUTHN_PASSWORD_MIN_LENGTH with a 400, which the
 * UI previously reported as a wrong current password. The form must explain the length
 * requirement up front and refuse to submit a password that does not meet it.
 */
test.describe('password settings', () => {
    const MIN_LENGTH = 15;
    const VALID_PASSWORD = 'a long enough new password';

    test.beforeEach(async ({ page }) => {
        await login(page);
        await resetMock(page);
        await page.goto('/settings/password');
    });

    test('the minimum length is shown and Save stays disabled for a short password', async ({ page }) => {
        const save = page.getByRole('button', { name: 'Save' });
        const hint = page.locator('#password_hint');

        await expect(hint).toHaveText(`Must be at least ${MIN_LENGTH} characters (0/${MIN_LENGTH}).`);
        await expect(save).toBeDisabled();

        await page.locator('#current_password').fill('e2e-password');
        await page.locator('#password').fill('short');
        await page.locator('#password_confirmation').fill('short');

        await expect(hint).toHaveText(`Must be at least ${MIN_LENGTH} characters (5/${MIN_LENGTH}).`);
        await expect(page.getByText(`The password must be at least ${MIN_LENGTH} characters.`)).toBeVisible();
        await expect(save).toBeDisabled();

        const patches = (await mockRequests(page)).filter((r) => r.method === 'PATCH');
        expect(patches).toHaveLength(0);
    });

    test('a password that meets the requirement can be submitted', async ({ page }) => {
        await page.locator('#current_password').fill('e2e-password');
        await page.locator('#password').fill(VALID_PASSWORD);
        await page.locator('#password_confirmation').fill(VALID_PASSWORD);

        const save = page.getByRole('button', { name: 'Save' });
        await expect(save).toBeEnabled();
        await save.click();

        await expect(page.getByText('Password updated successfully.')).toBeVisible();

        const patches = (await mockRequests(page)).filter((r) => r.method === 'PATCH' && r.path === 'users');
        expect(patches).toHaveLength(1);
        expect(JSON.parse(patches[0].body)).toMatchObject({ password: VALID_PASSWORD, password_confirmation: VALID_PASSWORD });
    });
});
