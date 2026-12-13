# Normalize the marketing telephone before saving

- Date: 2026-12-13
- Status: Accepted

## Context
The checkout validated a normalized number but kept the formatted input in the consent draft.

## Decision
`MarketingTelephoneRepository::saveValue()` uses `MobileNumber::normalize()` before writing to the session. The final order check still validates the number independently.

## Consequences
Reloaded drafts show the normalized number. Separator-only input becomes empty, and an international `00` prefix becomes `+`.
