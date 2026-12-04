%title: Transactional SMS consent in the Loki Checkout
%status: complete
---

**As a** shopper in a country where SMS order updates require consent,  
**I want to** choose in the Loki Checkout whether I receive transactional SMS messages about my order,  
**So that** I only receive order SMS messages that I agreed to.

## Acceptance Criteria

### when-transactional-consent-is-enabled-and-country-requires-consent

**Given** Dotdigital transactional SMS consent is enabled  
**And** the shipping address (or the billing address for a virtual cart) is in a country that requires SMS consent (like the US)  
**When** I open the checkout  
**Then** I see a checkbox with the configured transactional consent text  
**And** the checkbox is not checked by default.

### when-shopper-gives-transactional-consent

**Given** the transactional consent checkbox is shown  
**When** I check the checkbox and place my order  
**Then** the Dotdigital order record states that consent was required and that I opted in.

### when-shopper-leaves-transactional-consent-unchecked

**Given** the transactional consent checkbox is shown  
**When** I place my order without checking the checkbox  
**Then** the Dotdigital order record states that consent was required and that I did not opt in.

### when-country-does-not-require-transactional-consent

**Given** Dotdigital transactional SMS consent is enabled  
**And** the address is in a country that does not require SMS consent  
**When** I open the checkout  
**Then** no transactional consent checkbox is shown  
**And** placing my order does not record a transactional consent choice.

### when-shopper-changes-country

**Given** the transactional consent checkbox is not shown for my current country  
**When** I change the country of my address to a country that requires SMS consent  
**Then** the transactional consent checkbox appears without reloading the page.

### when-transactional-consent-is-disabled

**Given** Dotdigital transactional SMS consent is disabled  
**When** I open the checkout  
**Then** no transactional consent checkbox is shown.

### when-dotdigital-sms-module-is-disabled

**Given** the module Dotdigitalgroup_Sms is disabled  
**When** I open the checkout and place my order  
**Then** no SMS consent fields are shown  
**And** the order is placed as usual.
