%title: Report the module in the Dotdigital dashboard
%status: complete
---

**As a** merchant,  
**I want to** see this Loki Checkout compatibility module and its version in the Dotdigital dashboard,  
**So that** Dotdigital support and I know which integration handles SMS consent in my checkout.

## Acceptance Criteria

### when-merchant-opens-the-dotdigital-dashboard

**Given** I am logged in to the Magento Admin Panel  
**When** I open the Dotdigital dashboard  
**Then** I see a row "Loki Checkout Compatibility module for Dotdigitalgroup_Sms" with the installed version.

### when-other-modules-are-reported

**Given** Dotdigital already reports other active modules  
**When** the list of active modules is built  
**Then** those modules are kept  
**And** this module is added exactly once.

### when-package-version-is-unknown

**Given** the Composer package of this module is not installed via Composer  
**When** the list of active modules is built  
**Then** this module is reported with the version `unknown`.
