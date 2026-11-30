import {setupCheckout} from '@loki/setup-checkout';
import {expect, test} from '@loki/test';
import config, {MODULE_DESCRIPTION} from './config/config';
import {adminLogin, DotdigitalDashboard} from './helpers/dotdigital-objects';

test.describe('LokiCheckout_DotdigitalgroupSms admin dashboard', () => {
    test('should list the module with its version in the Dotdigital dashboard', async ({page, context}) => {
        await setupCheckout(page as any, context, config);
        await adminLogin(page);

        const dashboard = new DotdigitalDashboard(page);
        await dashboard.open();

        const row = dashboard.getModuleRow();
        await expect(row).toHaveCount(1);
        await expect(row.locator('th')).toContainText(MODULE_DESCRIPTION);
        await expect(row.locator('td')).toHaveText(/^\s*v\. \S+\s*$/);
    });
});
