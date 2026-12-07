# Registration protection

New password registrations use a session-bound cache challenge (10 minutes, five incorrect attempts, one use). The database user is inserted only after correct code. Pending data contains a password hash, not a raw password. Existing accounts are unaffected.

Production requires existing Turnstile keys and allowed hostname, with signup action. Set SIGNUP_REQUIRE_TURNSTILE=true and verify both TURNSTILE keys and SMTP before deployment. The local disposable domain list can be extended via SIGNUP_BLOCKED_EMAIL_DOMAINS (comma-separated); it is not exhaustive. Requests: 8/hour/IP, codes: 3/hour/address and 60s cooldown. Creation slots: 5/hour/IP and 15/day/IP, shared with new OAuth accounts. Failed creation attempts may consume a slot. Use a shared atomic cache and correctly configured trusted proxies so IP limits represent the actual client. Avoid blindly trusting forwarded headers. Existing OAuth identity validation remains in place; these changes do not add OTP or Turnstile to OAuth. Rejected protection checks log reason codes only.

No migration. Run registration feature tests and verify browser signup, code delivery, failed code, and OAuth in staging before release. Existing unverified users are not deleted. No automatic risk scoring/admin controls or new-account activity restrictions in this change.

Manual signup no longer requests a username. A random unique public username is assigned after email confirmation; users may change it in profile settings. Pending challenges from before this change remain compatible.
