import {PaymentMethod, PlaceOrderButton, ShippingMethod, SuccessPage} from '@loki-checkout/checkout-objects';
import {expect, test} from '@loki/test';
import config, {themes} from './config/config';
import {setupThemedCheckout} from './helpers/dotdigital-objects';

test.describe.configure({mode: 'serial', timeout: 120_000});

test.describe('LokiCheckout_DotdigitalgroupSms checkout', () => {
    for (const theme of themes) {
        test(`should render the Loki Checkout (${theme.name})`, async ({page, context}) => {
            const failedRequests: string[] = [];
            page.on('response', response => {
                if (response.status() >= 500) {
                    failedRequests.push(response.status() + ' ' + response.url());
                }
            });

            await setupThemedCheckout(page, context, config, theme);

            await expect(page.locator('#loki-checkout')).toHaveCount(1);
            expect(failedRequests, 'Server errors while loading the checkout').toEqual([]);
        });

        test(`should place an order (${theme.name})`, async ({page, context}) => {
            await setupThemedCheckout(page, context, config, theme);

            await new ShippingMethod(page as any, 'flatrate_flatrate').select();
            await new PaymentMethod(page as any, 'checkmo').select();
            await new PlaceOrderButton(page as any).click();
            await new SuccessPage(page as any).expectToBeLoaded();
        });
    }
});
