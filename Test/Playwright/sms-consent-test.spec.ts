import {Field, PaymentMethod, PlaceOrderButton, ShippingMethod, SuccessPage} from '@loki-checkout/checkout-objects';
import {expect, test} from '@loki/test';
import merge from '@loki/util/merge';
import config, {themes} from './config/config';
import {setupThemedCheckout, SmsConsent} from './helpers/dotdigital-objects';

const TRANSACTIONAL_CONSENT_TEXT = 'Send me SMS updates about this order (Playwright)';
const MARKETING_SIGNUP_TEXT = 'Send me SMS offers (Playwright)';
const MARKETING_CONSENT_TEXT = 'You can unsubscribe at any time (Playwright)';

const smsConfig = (overrides: Record<string, string | number>, profile: string = 'netherlands') => merge(config, {
    profile,
    config: {
        'transactional_sms/consent/enabled': 0,
        'transactional_sms/consent/text': TRANSACTIONAL_CONSENT_TEXT,
        'connector_api_credentials/api/enabled': 0,
        'connector_consent/sms/checkout_enabled': 0,
        'connector_consent/sms/signup_text': MARKETING_SIGNUP_TEXT,
        'connector_consent/sms/marketing_consent_text': MARKETING_CONSENT_TEXT,
        'transactional_sms/sms_settings/phone_number_validation': 1,
        ...overrides,
    }
});

const transactionalConfig = (profile: string) => smsConfig({'transactional_sms/consent/enabled': 1}, profile);
const marketingConfig = (phoneNumberValidation: number = 1) => smsConfig({
    'connector_api_credentials/api/enabled': 1,
    'connector_consent/sms/checkout_enabled': 1,
    'transactional_sms/sms_settings/phone_number_validation': phoneNumberValidation,
});

async function placeOrder(page) {
    await new ShippingMethod(page as any, 'flatrate_flatrate').select();
    await new PaymentMethod(page as any, 'checkmo').select();
    await new PlaceOrderButton(page as any).click();
}

test.describe.configure({mode: 'serial', timeout: 120_000});

test.describe('LokiCheckout_DotdigitalgroupSms SMS consent', () => {
    for (const theme of themes) {
        test(`should hide all SMS consent when disabled (${theme.name})`, async ({page, context}) => {
            await setupThemedCheckout(page, context, smsConfig({}, 'usa-austin'), theme);

            const smsConsent = new SmsConsent(page);
            await expect(smsConsent.getTransactionalConsent()).toHaveCount(0);
            await expect(smsConsent.getMarketingConsent()).toHaveCount(0);
            await expect(smsConsent.getMarketingTelephone()).toHaveCount(0);
        });

        test(`should ask transactional consent for US addresses (${theme.name})`, async ({page, context}) => {
            await setupThemedCheckout(page, context, transactionalConfig('usa-austin'), theme);

            const smsConsent = new SmsConsent(page);
            const checkbox = smsConsent.getTransactionalConsent();
            await expect(checkbox).toBeVisible();
            await expect(checkbox).not.toBeChecked();
            await expect(smsConsent.getLabel(checkbox)).toContainText(TRANSACTIONAL_CONSENT_TEXT);
            await expect(checkbox).toHaveAccessibleName(TRANSACTIONAL_CONSENT_TEXT);

            await new Field(page as any, SmsConsent.TRANSACTIONAL_CONSENT).fill(true);
            await expect(checkbox).toBeChecked();

            await placeOrder(page);
            await new SuccessPage(page as any).expectToBeLoaded();
        });

        test(`should not ask transactional consent for other countries (${theme.name})`, async ({page, context}) => {
            await setupThemedCheckout(page, context, transactionalConfig('netherlands'), theme);

            const smsConsent = new SmsConsent(page);
            await expect(smsConsent.getTransactionalConsent()).toHaveCount(0);

            await new Field(page as any, 'shipping.country_id').fill('US');
            await expect(smsConsent.getTransactionalConsent()).toBeVisible();
        });

        test(`should offer SMS marketing with a mobile number (${theme.name})`, async ({page, context}) => {
            await setupThemedCheckout(page, context, marketingConfig(), theme);

            const smsConsent = new SmsConsent(page);
            const checkbox = smsConsent.getMarketingConsent();
            await expect(checkbox).toBeVisible();
            await expect(checkbox).not.toBeChecked();
            await expect(smsConsent.getLabel(checkbox)).toContainText(MARKETING_SIGNUP_TEXT);
            await expect(checkbox).toHaveAccessibleName(MARKETING_SIGNUP_TEXT);
            await expect(smsConsent.getComponent(SmsConsent.MARKETING_CONSENT)).toContainText(MARKETING_CONSENT_TEXT);
            await expect(smsConsent.getMarketingTelephone()).toHaveCount(0);

            await new Field(page as any, SmsConsent.MARKETING_CONSENT).fill(true);
            const telephone = smsConsent.getMarketingTelephone();
            await expect(telephone).toBeVisible();
            await expect(telephone).toHaveValue('');
            await expect(telephone).toHaveAttribute('required', '');
            await expect(telephone).toHaveAccessibleName('Mobile number for SMS marketing');
            await expect(smsConsent.getComponent(SmsConsent.MARKETING_TELEPHONE)).toContainText('Include the country code');

            await new Field(page as any, SmsConsent.MARKETING_TELEPHONE).fill('0612345678');
            await expect(smsConsent.getComponent(SmsConsent.MARKETING_TELEPHONE)).toContainText('international format');

            await new Field(page as any, SmsConsent.MARKETING_TELEPHONE).fill('+31 6 12345678');
            await expect(smsConsent.getComponent(SmsConsent.MARKETING_TELEPHONE)).not.toContainText('international format');

            await placeOrder(page);
            await new SuccessPage(page as any).expectToBeLoaded();
        });

        test(`should not place an order with an invalid mobile number (${theme.name})`, async ({page, context}) => {
            await setupThemedCheckout(page, context, marketingConfig(), theme);

            await new Field(page as any, SmsConsent.MARKETING_CONSENT).fill(true);
            await new Field(page as any, SmsConsent.MARKETING_TELEPHONE).fill('0612345678');

            await new ShippingMethod(page as any, 'flatrate_flatrate').select();
            await new PaymentMethod(page as any, 'checkmo').select();
            await new PlaceOrderButton(page as any).clickAndFail();

            await expect(new SmsConsent(page).getComponent(SmsConsent.MARKETING_TELEPHONE))
                .toContainText('international format');
        });

        test(`should hide the mobile number when SMS marketing is unchecked (${theme.name})`, async ({page, context}) => {
            await setupThemedCheckout(page, context, marketingConfig(0), theme);

            const smsConsent = new SmsConsent(page);
            await new Field(page as any, SmsConsent.MARKETING_CONSENT).fill(true);
            await expect(smsConsent.getMarketingTelephone()).toBeVisible();
            await expect(smsConsent.getMarketingTelephone()).toHaveValue('0352343918');

            await new Field(page as any, SmsConsent.MARKETING_CONSENT).fill(false);
            await expect(smsConsent.getMarketingTelephone()).toHaveCount(0);

            await placeOrder(page);
            await new SuccessPage(page as any).expectToBeLoaded();
        });
    }
});
