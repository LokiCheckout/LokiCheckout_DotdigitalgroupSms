# LokiCheckout_DotdigitalgroupSms

<!-- badges.specs.start -->
<div class="github-specs-badges">

![Magento version](https://img.shields.io/badge/Magento-2.4.6%20%7C%202.4.9-orange)
![PHP version](https://img.shields.io/badge/PHP-8.2%E2%80%938.5-777BB4)
![License](https://img.shields.io/badge/License-OSL--3.0-blue)
![Latest Version](https://img.shields.io/packagist/v/loki-checkout/magento2-dotdigitalgroup-sms)

</div>
<!-- badges.specs.end -->


**This Magento 2 module is an add-on package to the LokiCheckout.**

It adds the SMS consent of [Dotdigital SMS](https://github.com/dotmailer/dotmailer-magento2-extension-sms) (`Dotdigitalgroup_Sms`) to the Loki Checkout, in Luma and Hyvä.

## Features
- **Transactional SMS consent**: When transactional SMS consent is enabled in Dotdigital (**Transactional SMS Consent (for sending to US numbers) > Enabled**, `transactional_sms/consent/enabled`) and the shipping address (or the billing address of a virtual cart) is in a country that requires consent (currently the US), the checkout shows an unchecked checkbox with the configured consent text. The checkbox appears or disappears when the country changes. The choice is stored on the order, so that Dotdigital only sends order SMS messages when the shopper opted in.
- **SMS marketing sign-up**: When the Dotdigital API (`connector_api_credentials/api/enabled`) and SMS marketing consent **During Checkout** (`connector_consent/sms/checkout_enabled`) are enabled, guests and customers who enter a new address see a checkbox with the configured sign-up and consent texts. When it is checked, a required mobile number field appears, prefilled with the known mobile number or the phone number of the address (when that number is valid). When the order is placed, Dotdigital subscribes the contact for SMS marketing and stores a consent record.
- **Mobile number validation**: When **Enable phone number validation** (`transactional_sms/sms_settings/phone_number_validation`) is enabled, the mobile number must be in international format (like `+31612345678`; spaces, dashes and a `00` prefix are accepted), which is explained below the field. Otherwise any number with 7 to 15 digits is accepted. An invalid or missing number stops the order with an error.
- **No reused consent**: The choices of the shopper belong to the current cart, and are handed over to Dotdigital only while that cart is turned into an order. When the order cannot be placed, they are taken back. After the order is placed, all SMS consent is removed from the session. When a consent checkbox is shown but left unchecked, this is stored as an explicit "no".
- **Dotdigital dashboard**: The module is listed with its version in the Dotdigital dashboard in the Magento Admin Panel.

The checkboxes are shown in the "other" box of the checkout sidebar, below the newsletter checkbox.

## Limitations
- SMS consent on the customer account and registration pages is handled by Dotdigital itself, not by this module.
- Like the Dotdigital checkout integrations for Luma and Hyvä, the SMS marketing checkbox is not shown to logged-in customers who use an address from their address book.
- Whether transactional consent is needed is based on the country of the address, not on the country code of the phone number.
- When the Dotdigital SMS module is disabled, no SMS consent is shown and orders are placed as usual.
- Dotdigital itself links the SMS marketing sign-up to the email address of the order. Like in its own checkout integrations, a guest order with the email address of an existing contact updates the mobile number and SMS subscription of that contact.

## Requirements
- Loki Checkout (`loki-checkout/magento2-core`) 2.8 or higher
- Dotdigital SMS (`dotdigital/dotdigital-magento2-extension-sms`) 3.2 or higher

## Installation
Install this package via composer:
```bash
composer require loki-checkout/magento2-dotdigitalgroup-sms
```

Next, enable this module:
```bash
bin/magento module:enable LokiCheckout_DotdigitalgroupSms
```


## Current status

<!-- badges.test.start -->
<div class="github-pipeline-badges">

![Static Tests](https://img.shields.io/github/actions/workflow/status/LokiCheckout/LokiCheckout_DotdigitalgroupSms/static-tests.yml?label=static-tests)
![Unit Tests](https://img.shields.io/github/actions/workflow/status/LokiCheckout/LokiCheckout_DotdigitalgroupSms/unit-tests.yml?label=unit-tests)
![Integration Tests](https://img.shields.io/github/actions/workflow/status/LokiCheckout/LokiCheckout_DotdigitalgroupSms/integration-tests.yml?label=integration-tests)
![Playwright](https://img.shields.io/github/actions/workflow/status/LokiCheckout/LokiCheckout_DotdigitalgroupSms/playwright.yml?label=playwright)
![DI Compilation](https://img.shields.io/github/actions/workflow/status/LokiCheckout/LokiCheckout_DotdigitalgroupSms/compile.yml?label=compile)

</div>
<!-- badges.test.end -->
