# Validate SMS numbers in the quote store

- Date: 2026-12-13
- Status: Accepted

## Context
The current store can have a different international number requirement from the store on the quote.

## Decision
`MobileNumberValidator::validate()` reads the quote store through `SmsConsentContext`, matching `SmsConsentTask::beforePlaceOrder()`.

## Consequences
Checkout validation uses the same store as order placement. Calls without an SMS component context retain the current store fallback. No constructor changes are required.
