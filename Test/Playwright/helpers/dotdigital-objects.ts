import {setupCheckout} from '@loki/setup-checkout';
import {expect, test} from '@loki/test';
import type {BrowserContext, Locator, Page} from '@playwright/test';
import {MODULE_DESCRIPTION, Theme, withTheme} from '../config/config';

const env = (names: string[], fallback: string): string => {
    for (const name of names) {
        const value = process.env[name]?.trim();
        if (value) {
            return value;
        }
    }

    return fallback;
};

export const adminPath = env(['MAGENTO_BACKEND_FRONTNAME', 'ADMIN_PATH'], 'admin').replace(/^\/+|\/+$/g, '');
const adminUser = env(['MAGENTO_ADMIN_USER', 'ADMIN_USER', 'ADMIN_USERNAME'], 'admin@loki-checkout.com');
const adminPassword = env(['MAGENTO_ADMIN_PASSWORD', 'ADMIN_PASSWORD'], 'P@ssw0rd1234');

const themeErrors: Record<string, string[]> = {};

async function getThemeErrors(page: Page, config: any, theme: Theme): Promise<string[]> {
    if (themeErrors[theme.theme] !== undefined) {
        return themeErrors[theme.theme];
    }

    const token = encodeURIComponent(process.env.TEST_TOKEN ?? '');
    const response = await page.request.post('/loki_functional_tests/index/configure?token=' + token, {
        form: {config: JSON.stringify(withTheme(config, theme))},
    });

    const data = await response.json();
    themeErrors[theme.theme] = data.result?.theme?.errors ?? [];

    return themeErrors[theme.theme];
}

export async function setupThemedCheckout(page: Page, context: BrowserContext, config: any, theme: Theme) {
    const errors = await getThemeErrors(page, config, theme);
    test.skip(errors.includes(`Theme "${theme.theme}" not found`), `Theme "${theme.theme}" is not installed`);
    expect(errors, `Errors while switching to theme "${theme.theme}"`).toEqual([]);

    await setupCheckout(page as any, context, withTheme(config, theme));

    const isHyva = await page.evaluate(() => typeof (window as any).hyva !== 'undefined');
    expect(isHyva, `Theme "${theme.theme}" should be active`).toBe(theme.theme.startsWith('Hyva/'));
}

export async function adminLogin(page: Page) {
    await page.goto('/' + adminPath);
    await page.locator('#username').fill(adminUser);
    await page.locator('#login').fill(adminPassword);
    await page.locator('.action-login').click();
    await expect(page.locator('.page-header .admin-user')).toBeVisible();
    await dismissAdminPopups(page);
}

async function dismissAdminPopups(page: Page) {
    await expect(page.locator('.page-wrapper [data-role="spinner"]:visible')).toHaveCount(0, {timeout: 15000});

    for (let attempt = 0; attempt < 5; attempt++) {
        const popup = page.locator('.modal-popup._show');
        if (await popup.count() === 0) {
            return;
        }

        const lastPopup = popup.last();
        const declineButton = lastPopup.locator('.action-secondary', {hasText: /Don't Allow/i});
        if (await declineButton.count() > 0) {
            await declineButton.first().click();
        } else {
            await lastPopup.locator('.action-close').first().click();
        }

        await expect(lastPopup).toBeHidden();
    }
}

export class SmsConsent {
    static readonly TRANSACTIONAL_CONSENT = 'loki-checkout-dotdigital-sms-transactional-consent-field';
    static readonly MARKETING_CONSENT = 'loki-checkout-dotdigital-sms-marketing-consent-field';
    static readonly MARKETING_TELEPHONE = 'loki-checkout-dotdigital-sms-marketing-telephone-field';

    constructor(private readonly page: Page) {
    }

    getTransactionalConsent(): Locator {
        return this.page.locator('#' + SmsConsent.TRANSACTIONAL_CONSENT);
    }

    getMarketingConsent(): Locator {
        return this.page.locator('#' + SmsConsent.MARKETING_CONSENT);
    }

    getMarketingTelephone(): Locator {
        return this.page.locator('#' + SmsConsent.MARKETING_TELEPHONE);
    }

    getLabel(field: Locator): Locator {
        return this.page.locator('label', {has: field});
    }

    getComponent(fieldId: string): Locator {
        return this.page.locator('#' + fieldId.replace(/-field$/, ''));
    }
}

export class DotdigitalDashboard {
    constructor(private readonly page: Page) {
    }

    async open() {
        await this.page.goto('/' + adminPath + '/dotdigitalgroup_email/dashboard/');
        await dismissAdminPopups(this.page);
    }

    getModuleRow(name: string = MODULE_DESCRIPTION): Locator {
        return this.page.locator('tr:not(:has(tr))', {has: this.page.locator('th', {hasText: name})});
    }
}
