import coreConfig from '@loki-checkout/config';
import merge from '@loki/util/merge';

export type Theme = {
    name: string;
    theme: string;
};

export const themes: Theme[] = [
    {name: 'Luma', theme: 'Magento/luma'},
    {name: 'Hyvä', theme: 'Hyva/default-csp'},
];

export const withTheme = (config: any, theme: Theme) => merge(config, {theme: theme.theme});

export const MODULE_DESCRIPTION = 'Loki Checkout Compatibility module for Dotdigitalgroup_Sms';

export default merge(coreConfig, {
    modules: [
        'LokiCheckout_DotdigitalgroupSms',
    ],
    config: {
        'checkout/options/guest_checkout': 1,
        'carriers/flatrate/active': 1,
        'payment/checkmo/active': 1,
        'admin/captcha/enable': 0,
        'admin/security/use_form_key': 0,
    }
});
