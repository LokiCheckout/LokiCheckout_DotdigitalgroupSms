%title: Marketing SMS sign-up in the Loki Checkout
%status: complete
---

**As a** shopper,  
**I want to** sign up for SMS marketing with my mobile number while placing an order in the Loki Checkout,  
**So that** I receive marketing SMS messages from the shop without a separate sign-up.

## Acceptance Criteria

### when-marketing-consent-is-enabled

**Given** the Dotdigital API is enabled  
**And** SMS marketing consent at checkout is enabled  
**And** I am a guest, or a customer who enters a new address  
**When** I open the checkout  
**Then** I see an unchecked checkbox with the configured SMS sign-up text  
**And** the configured marketing consent text is shown with it.

### when-shopper-opts-in-for-marketing

**Given** the marketing consent checkbox is shown  
**When** I check the checkbox  
**Then** a required mobile number field appears  
**And** it is prefilled with my known mobile number, or else with the phone number of my address, as long as that number is valid.

### when-shopper-places-order-with-marketing-consent

**Given** I checked the marketing consent checkbox  
**And** I entered a valid mobile number  
**When** I place my order  
**Then** my Dotdigital contact is subscribed to SMS marketing with that mobile number  
**And** a consent record is stored.

### when-shopper-declines-marketing

**Given** the marketing consent checkbox is shown  
**When** I place my order without checking the checkbox  
**Then** my Dotdigital contact is not subscribed to SMS marketing.

### when-shopper-unchecks-marketing-consent

**Given** I checked the marketing consent checkbox and entered a mobile number  
**When** I uncheck the checkbox again and place my order  
**Then** the mobile number field disappears  
**And** my Dotdigital contact is not subscribed to SMS marketing.

### when-mobile-number-is-invalid

**Given** I checked the marketing consent checkbox  
**And** Dotdigital phone number validation is enabled  
**When** I enter a mobile number that is not in international format (like `0612345678`)  
**Then** I see an error asking for an international number (like `+31612345678`)  
**And** I cannot place my order until the number is fixed or the checkbox is unchecked.

### when-mobile-number-is-empty

**Given** I checked the marketing consent checkbox  
**When** I leave the mobile number empty and place my order  
**Then** the order is not placed  
**And** I see an error that the mobile number is required for SMS marketing.

### when-customer-uses-a-saved-address

**Given** I am logged in and use an address from my address book  
**When** I open the checkout  
**Then** no marketing consent checkbox is shown, like in the Dotdigital checkout integration for Luma and Hyvä.

### when-marketing-consent-is-disabled

**Given** SMS marketing consent at checkout or the Dotdigital API is disabled  
**When** I open the checkout  
**Then** no marketing consent checkbox is shown.

### when-consent-choices-are-independent

**Given** both the marketing and the transactional consent checkboxes are shown  
**When** I check only one of them and place my order  
**Then** only that choice is recorded as consent.

### when-shopper-places-a-second-order

**Given** I placed an order with SMS consent  
**When** I place another order in the same browser session without giving consent  
**Then** the earlier consent is not reused for the new order.
