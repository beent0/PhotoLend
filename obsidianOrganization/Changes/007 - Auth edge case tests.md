---
commit: (not committed yet)
author: Yuri Moreira
date: 2026-12-07
branch: test/api-auth-edge-cases
tags: [changelog, tests, api]
---

# 007 - Auth edge case tests

Back to [[TODO]] · Previous: [[006 - CI with GitHub Actions]]

## Summary
Four tests in `tests/Feature/Api/AuthTest.php` for behaviour that existed but was not proven. No app code changed.

| Test | Proves | Fails if |
|---|---|---|
| `test_logout_only_revokes_the_token_used` | Logout on one device keeps the other device's token | logout deletes all tokens |
| `test_login_throttle_is_per_account_not_per_ip` | 5 failed logins block `ana` (also `Ana`), not `rui` on the same IP | limiter key is IP only, or not lowercased |
| `test_request_61_in_a_minute_is_rejected` | Request 61 in a minute gets 429 + `Retry-After` (RNF07) | the 60/min limit is changed or removed |
| `test_invalid_tokens_are_rejected` | Garbage token, wrong secret, unknown id: all 401 | a token is accepted without a matching hash |

Checked by breaking the code on purpose (logout deleting all tokens, IP-only key, no lowercase, 6000/min): each time the matching test failed.

Total: 27 tests, 137 assertions.
