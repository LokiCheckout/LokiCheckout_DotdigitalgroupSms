# Changelog
All notable changes to this project will be documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.0.0/),
and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [Unreleased]

## [1.0.0] - 04 December 2026
### Added
- Checkout now shows the Dotdigital transactional SMS consent checkbox for addresses in countries that require consent, plus an SMS marketing sign-up with a validated mobile number

### Changed
- Now requires Dotdigital SMS (Dotdigitalgroup_Sms), Loki Core 2.8 and Loki field components 2.2.48

### Fixed
- Dotdigital admin dashboard crashed when this module was installed outside Composer (e.g. app/code)
- SMS consent is now bound to the quote and handed to Dotdigital only when the order is submitted, so it is never reused in another cart and is kept when a new address is saved
- SMS consent checkboxes are announced by their visible text to screen readers, and the expected mobile number format is explained before entry
- EvalError under the Loki checkout CSP caused by the Dotdigital international telephone input UI component

## [0.0.1] - 27 November 2026
### Added
- Initial release of the Loki Checkout compatibility module for Dotdigital (dotdigital/dotdigital-magento2-extension ^4.38)
- Register module with Loki Checkout and report it in the Dotdigital connector's active modules list

### Changed
- Supported PHP versions are now 8.2 to 8.5 (PHP 8.1 dropped)
