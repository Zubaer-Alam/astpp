# Inextrix 6.2 merge review and resolution checklist

Reviewed: 2026-11-06. Implemented locally: 2026-11-07 on `merge/inextrix-6.2`. All 13 textual conflicts are resolved. Isolated checks pass; deployment acceptance remains separate.

The user authorized the complete integration after agreeing the resolutions below. The local merge uses our `f5a7cdd58a2f3e7d0a8fef8166282a93bba4ed41` and refreshed upstream `f87d4692b549143966f3da0d91668aeb2a61fada`. No push, deployment, database migration or production-key changes are included. See the execution record at the end for exact checks and limitations.

## Production context confirmed by the user

- This repository represents the production application code. Production uses a changed, private `PRIVATE_KEY`; the user already migrated encrypted password fields to that key.
- Production still uses the public example `ENCRYPTION_KEY`. Rotating it and requiring fresh ASTPP logins is acceptable.
- The ASTPP GUI is admin-only; the customer portal is not enabled and the API addon is not used.
- Customers use a separate Next.js portal that reads data directly from the database. Preserve its database compatibility; its code is outside this review.
- **Final password-policy decision:** no strength enforcement on supplied account or SIP-device passwords, including creation, replacement and CSV migration. Customers from the previous platform must retain their passwords without having to be informed of a forced change. This supersedes earlier instructions to enforce upstream's password policy. Keep nonempty creation requirements and basic input/storage safety checks; these must not impose minimum strength or silently change supplied credentials.
- The user subsequently confirmed that **all ASTPP PayPal flows are unused**, including the previously functional/tested custom postpaid callback. Admins use manual REFILL instead. Keep that financial workflow intact; disable unused legacy/custom callbacks and preserve the complete tested implementation as a Git reference. This document concerns the ASTPP merge, not implementation of payments in another application.

## Compared revisions

| Revision | Commit |
| --- | --- |
| Our `V6.0` at the original review/simulation | `fb1bd50222533322c49ce0d54ad422b879453967` |
| `inextrix/main` | `f87d4692b549143966f3da0d91668aeb2a61fada` |
| `inextrix/release-6.2` | Same commit as `inextrix/main` |
| Old `inextrix/V6.0` | `2ae5ed17cf47b719034bf6d2dd6296336cfa77b3` |

The remote's configured fetch refspec fetched only `V6.0`. The initial documentation-only, zero-conflict assessment applied to that branch, **not** to the security/stability release on `main` and `release-6.2`. The broader branches were subsequently fetched explicitly. The configured refspec was not changed.

An all-branches fetch reported a Windows case-insensitive reference-name collision. The target `main` and `release-6.2` references were nevertheless fetched and verified at the commits above; no repository reference-format migration was performed.

`git merge-tree --write-tree --name-only HEAD inextrix/main` found **13 conflicting files**. This simulation wrote Git objects only; it did not change the branch, index, or working files. Simulated tree: `17e7be2008fcd08970d4dd4dab31af73f9a82421`. Recheck the comparison if either branch moves.

At the later validation/login discussion, local HEAD was `f5a7cdd58a2f3e7d0a8fef8166282a93bba4ed41`. The comparison above remains a historical baseline, not a refreshed simulation of this newer revision. Refresh the merge assessment before implementation and preserve the then-current working tree.

Historical worktree snapshot at the original review: staged and unstaged edits to `web_interface/astpp/application/modules/invoices/views/view_invoice_template.php`, plus untracked `.agents/`, `.gitignore`, and `tests/`. At this documentation audit, HEAD remains `f5a7cdd58a2f3e7d0a8fef8166282a93bba4ed41`; the invoice-template edit is unstaged, and `.agents/`, `.gitignore`, this review document and `tests/` are untracked. These are not upstream merge conflicts. Refresh status and both comparison revisions immediately before implementation and preserve all then-current local work; do not treat either snapshot as a current staging instruction.

## Incoming changes

Dates below describe commits, not GitHub push times.

| Date | Commit | Change |
| --- | --- | --- |
| Oct 23 | `1f263b4d` | Broad security and functional fixes across authorization, CSRF, passwords, payments, invoices, sessions, FreeSWITCH, and Lua. |
| Oct 23 | `85e1260b` | Fix voicemail feature codes such as `*98` failing with `NO_ROUTE_DESTINATION`. |
| Oct 27 | `ad9dc431` | Move database changes to `astpp-6.2.sql`; set version 6.2. |
| Oct 28 | `dbc40711` | Handle missing SIP To-URI port in SIP routing. |
| Nov 2 | `7a1fb04a` | Add vulnerability-reporting documentation. |
| Nov 3 | `e9314184` | Harden internal endpoints, hide SQL in database errors, remove unused files, and self-host fonts/assets; authored Nov 2. |
| Nov 3 | `2383b992` | Add CLI migration from encrypted portal passwords to `password_hash()`. |
| Nov 4 | `eca63947`, `989d3f6e` | Handle missing SIP To-URI ports in additional bridge strings, ring groups, and SIP-device routing. |
| Nov 6 | `f87d4692` | Merge the hardening follow-up into `main`. |

The incoming release adds central role/record ownership checks and CSRF protection; verified PayPal notifications with expected amount/currency/receiver checks and duplicate protection; hashed portal passwords and revised resets; stronger session handling; server-side invoice validation; SQL/XML/header escaping; and call/package-routing fixes. Package changes pool matching package minutes, align CDR allocation, apply localization before package/prefix matching, and reject inactive/expired accounts before package evaluation.

The earlier telemetry/feedback removal is already present locally as `f34bc0c1`. No official CVE or critical severity rating was verified. The ratings below describe **integration risk if resolved incorrectly**, not vulnerability severity.

## Conflict checklist

Paths in this table are relative to `web_interface/astpp/application/` unless otherwise stated. Line numbers refer to our reviewed revision and will shift during implementation. Checked rows mean locally resolved with source review and applicable isolated checks. They do not mean production or full staging acceptance; those gates remain below.

| Done | File / location | Risk | Conflict and required outcome |
| --- | --- | --- | --- |
| [x] | `config/config.php`, near 240 | Low difficulty; medium operational risk | **Resolved locally.** Accept upstream helper-key configuration and matching fallback removal; preserve production `PRIVATE_KEY` and rotate production `ENCRYPTION_KEY`. See detailed instructions below. |
| [x] | `controllers/ProcessInvoice.php`, constructor near 35 | Low difficulty; cron access check required | **Resolved locally.** Keep our invoice-generation logic and add upstream's internal-request guard. Direct external browser invocation must stop; server cron/CLI remains allowed. See detailed instructions below. |
| [x] | `libraries/astpp/common.php`, password helpers near 35–96 | High | **Password resolution implemented locally.** Adopt account hashing and secure random generation without enforcing strength on supplied passwords. Preserve blank-to-keep account editing and record-aware SIP edit compatibility. See resolutions 3 and 6. |
| [x] | `models/auth_model.php`, `verify_login()` near 27 | High | **Resolved locally.** Adopt upstream hash/legacy verification and matched-account-ID return; retain active/nondeleted admin/sub-admin filtering (`-1,2`). Update the login caller in the same integration. See resolution 4. |
| [x] | `modules/accounts/controllers/accounts.php`, near 280, 1705, 1864 | High | **Resolved locally.** Use upstream `password_from_form()` in the three conflicting save paths and retain its protected-field filtering, preserving our ordinary account and financial workflows. See resolution 5. |
| [x] | `modules/accounts/libraries/accounts_form.php`, edit fields near 298, 1700, 2364 and create fields | Medium | **Resolved locally.** Require a nonempty password on creation; blank on edit keeps the stored value. Do not enforce strength on supplied account passwords. See resolution 6. |
| [x] | `system/libraries/Form_validation.php` relative to `web_interface/astpp/`, near 1557 | Medium | **Resolved locally.** Keep hash-compatible current-password verification tied to the logged-in account; no strength enforcement on supplied account/SIP passwords. See resolutions 6 and 7. |
| [x] | `modules/login/controllers/login.php`, `index()` near 64, callback near 374, `_relogin()` near 653 | High | **Resolved locally.** Keep hash/account-ID login, sanitized sessions and admin-only access. Disable unused old/custom PayPal callbacks while preserving the complete tested flow as a Git reference. Manual REFILL and shared accounting stay intact. See resolution 8. |
| [x] | `modules/pages/controllers/pages.php`, `oerder_request_form()` near 337, `paypal_response()` near 454 | High | **Resolved locally.** Retain upstream improvements, but return 404 from unused PayPal preparation and notification methods before writes or redirects. Preserve manual admin REFILL, shared accounting, account-balance purchases and coupon fixes. See resolution 9. |
| [x] | `views/paypal_redirect.php`, near 17 | Medium–High | **Resolved locally.** Accept upstream's escaped server-data form and session-ID removal. Block unused PayPal initiation callers as well as callbacks; preserve manual REFILL and non-PayPal accounting. See resolution 10. |
| [x] | `modules/invoices/controllers/invoices.php`, download near 378, manual edit near 1104, automatic edit near 1235, legacy PayPal callback near 1498 | High | **Resolved locally.** Preserve confirmed generation and cumulative accounting; retain upstream edit-save guards, protect confirmed invoices in both deletion handlers, keep shell escaping and disable the old PayPal callback. See resolution 11. |
| [x] | `freeswitch/scripts/astpp/lib/astpp.functions.lua` from repo root, `package_calculation()` near 482 | High | **Resolved locally.** Pool package minutes with matching CDR allocation, preserve our zero customer charge, actual vendor costs and grace-time handling, and use ordered package iteration. Isolated candidate: 18 Lua and 10 PHP checks passed. See resolution 12. |
| [x] | `freeswitch/scripts/astpp/scripts/astpp.dialplan.lua` from repo root, near 190–205 | High | **Resolved locally.** Reject inactive/expired/blocked accounts before package processing; calculate packages once, immediately apply the returned account/duration, then check insufficient funds. Preserve active zero-balance package calls. See resolution 13. |

## Agreed resolution 1: configuration keys

**Decision: agreed. Implemented in the local integration; see execution record.**

### Merge instructions

1. In `web_interface/astpp/application/config/config.php`, accept the upstream block immediately after `$config['encryption_key']`. For each helper setting, use a nonempty, non-placeholder explicit value from the runtime `astpp-config.conf` when present; otherwise use upstream's `hash_hmac('sha256', setting_name, base_key)` derivation:

   | Helper setting | Base key |
   | --- | --- |
   | `token_key` | `PRIVATE_KEY` |
   | `iv_key` | `ENCRYPTION_KEY` |
   | `api_decipher_auth_token` | `PRIVATE_KEY` |

2. Retain the corresponding upstream change in `libraries/astpp/common.php`'s AES `encrypt()` helper: read `api_decipher_auth_token` and `iv_key` from configuration and remove the hardcoded fallback secrets. This is a dependency of the configuration decision; password-helper decisions are recorded in resolution 3.
3. Preserve the production `PRIVATE_KEY` exactly. Do not repeat the earlier password re-encryption, restore the repository's example private key, or rotate the private key as part of this item. The upstream password-hashing integration is covered separately in resolution 3.
4. As a deployment step, generate a fresh cryptographically random `ENCRYPTION_KEY` (32 random bytes encoded as 64 hexadecimal characters) and set it in `/var/lib/astpp/astpp-config.conf`. Keep the actual value outside version control and logs. Use the same value on all application instances that share ASTPP sessions. Do not write a production secret into the repository's example configuration.
5. Require fresh ASTPP logins after rotation; the user accepts invalidating old sessions and tokens. Do not retain the public key as a legacy-decryption fallback. Outstanding upstream password-reset codes would also be invalidated, if any exist when rotating after that flow is deployed.

### Evidence and acceptance checks

- Current configuration enables encrypted session cookies and database-backed sessions. `system/libraries/Session.php` uses the framework Encrypt library for cookie encode/decode; that library reads `encryption_key`.
- Account password encode/decode in `libraries/astpp/common.php` uses `private_key`, not `encryption_key`. No persistent application database-field encryption using `ENCRYPTION_KEY` was found beyond session handling in the searched code. TCPDF's similarly named internal key is unrelated.
- Upstream additionally uses `ENCRYPTION_KEY` for helper-IV derivation and HMAC protection of password-reset codes. API-addon consumers exist but are unused in this deployment.
- Verify configured helper overrides take precedence and missing/placeholder values produce stable, distinct derivations from the expected base keys. Do not print actual secrets during verification.
- Verify an old ASTPP session is rejected after rotation, a fresh admin login/relogin works, and account passwords and database records are unchanged by this key rotation. Verify non-admin GUI login remains denied after the authentication group is integrated.
- The separate Next.js portal should not be affected by ASTPP cookie rotation because it reads the database directly; confirm it does not depend on ASTPP cookies/tokens when checking that integration.

The helper-key configuration is integrated and source-reviewed. Production ENCRYPTION_KEY rotation and runtime session verification remain deployment steps. Recording-path and CSRF runtime behavior still requires staging validation.

## Agreed resolution 2: invoice-generation gate

**Decision: agreed. Implemented in the local integration; see execution record.**

The user confirmed that requesting `/ProcessInvoice/GenerateInvoice` from a browser currently generates invoices. Upstream adds an internal-request gate to prevent external requests from starting this controller. This changes invocation access, not invoice calculations or billing behavior. The user asked to exclude the previously discussed reverse-proxy caveat from this decision's scope.

### Merge instructions

1. Preserve our `web_interface/astpp/application/controllers/ProcessInvoice.php` implementation, including our billing-period, balance, partial-payment, and invoice-generation changes. Do not replace the file with the upstream version.
2. In its constructor, immediately after `parent::__construct()` and before model/library loading, retain upstream's guard:

   ```php
   if (! astpp_internal_request()) {
       astpp_not_found();
   }
   ```

3. Retain upstream's supporting `astpp_internal_request()` and `astpp_not_found()` functions in `web_interface/astpp/index.php`. The former allows CLI/CRON requests, loopback requests, and requests whose source address equals the server address; the latter returns HTTP 404 and exits.
4. Preserve the current scheduling mechanism. Repository configuration maps `GenerateInvoice` to `ProcessInvoice/GenerateInvoice`; database-configured jobs can invoke controllers through `wget {BASE_URL}...`. No billing algorithm, schedule, or database migration change is required for this conflict.

### Acceptance checks

- Verify an external browser request is rejected with HTTP 404 before invoice processing, including when the browser has an admin session. Admin login does not bypass this gate.
- Verify the actual server cron/CLI or self-HTTP invocation passes the gate. Perform invoice-generation checks only in a controlled staging environment to avoid generating production invoices during testing.
- Confirm the resolved file differs from our version only by the constructor gate and any necessary formatting; retain our custom financial behavior.

The constructor guard is integrated and source-reviewed. Expected impact is blocking direct external invocation; actual server cron/HTTP validation remains a deployment check.

## Agreed resolution 3: account password hashing and SIP edit compatibility

**Decision: agreed. Implemented in the local integration; see execution record.**

The user accepts losing the ability to view existing account login passwords. Admins must still be able to set a replacement password through the existing account details form. The form is not being redesigned: the password field starts empty, displays upstream's `unchanged` placeholder, and uses `autocomplete="new-password"`. Empty means keep the stored password; a supplied replacement is hashed without strength enforcement. The later migration clarification in resolution 6 supersedes the original strength-policy recommendation.

### Merge instructions

1. Adopt upstream's account-password helpers in `libraries/astpp/common.php`: hash new account passwords with `password_hash()` (Argon2id when available, otherwise PHP's default), verify hashes with `password_verify()`, retain legacy encrypted-password verification with our current private key, and upgrade legacy/outdated values after successful login. Existing passwords remain usable without a forced reset. Retain upstream's timing-equalization helper and password-free session handling.
2. Retain secure random password generation (upstream's at-least-16-character generation, capped at 64, is acceptable). Generator quality does not authorize strength enforcement on supplied passwords. No minimum length, composition, dictionary, sequence/repetition or personal-information strength rules apply to supplied account or SIP passwords.
3. Replace account callers of our decrypt-and-compare `account_password_for_save()` / `edit_password_rules('accounts', ...)` approach with upstream's `password_from_form()` and relaxed form validation. On account edits, absent/empty passwords must not overwrite the stored value; a nonempty replacement is hashed without strength checks. Creation requires a nonempty password. Account edit forms must not decode or prefill the old password; retain upstream's removal of the old show-password endpoint. Do not change a hashed account password merely because another account field is saved.
4. Integrate the auth model and login controller together. `verify_login()` returns the matched account ID, not a boolean flag; callers must fetch that exact account. Preserve our account-type restriction to `-1` and `2` (administrator/sub-administrator), active/nondeleted checks, and admin-only relogin restrictions. Customers, resellers and providers must remain blocked from the ASTPP GUI. The separate Next.js portal is not replaced or enabled inside ASTPP.
5. **Preserve our SIP edit compatibility.** `stored_edit_password()` and `edit_password_rules()` are still called by FreeSWITCH device forms with `sip_devices`, the exact edited record ID and field `fs_password`. Keep record-ID/table validation and unchanged-password preservation. Neither unchanged nor replacement SIP passwords may trigger strength checks. Do not delete these helpers with the obsolete account-edit implementation or leave callers pointing to missing helpers.
6. Keep SIP credentials readable for FreeSWITCH; do not hash `sip_devices.dir_params.password` or rewrite existing SIP credentials. Existing SIP devices must continue to authenticate with their current passwords.
7. Preserve our CSV auto-mapping/error handling, opening balances and transaction creation while integrating account hash storage. Accept supplied legacy account and SIP passwords without strength checks; do not reject rows or substitute new credentials merely because passwords are weak. Keep unrelated row validation and avoid partially creating invalid accounts or their financial records.
8. The user confirmed that production migrations take SIP passwords directly from the mapped CSV `sip_password` column, not from the `Same as Password` option. That supplied CSV value takes precedence and must remain unchanged, without strength checks or random substitution. Distinguish an absent/empty-string value from a present value using strict checks; PHP `empty()` must not classify the literal password `"0"` as missing. For other creation options, retain the previously agreed upstream separation: remove `Same as Password`, treat legacy option value `password` as independent random generation only when no explicit CSV SIP credential is supplied, and use the secure generator for random passwords. Do not retroactively change existing devices or credentials.
9. Preserve upstream's additional IP/CIDR and recording-access helpers in the shared-library conflict block; they must not be discarded when combining password code. Retain the AES fallback removal already agreed in resolution 1. The login-controller PayPal decision is recorded in resolution 8.

### Migration and acceptance checks

- Apply the release migration that widens account password columns before storing hashes; preserve the production private key so unmigrated encrypted values remain verifiable. Use automatic upgrade on successful login as the default; a bulk CLI conversion is not required by this decision.
- Verify legacy and hashed admin/sub-admin login, wrong-password rejection, disabled/deleted accounts, duplicate-email account matching and continued denial of non-admin login/relogin. Confirm password values are not copied into sessions.
- Verify editing only contact details leaves the exact stored password unchanged; blank/absent input preserves it and short/simple replacements create usable hashes without strength errors. The old account password must not be exposed by the form or show-password endpoint.
- Verify unchanged older SIP passwords do not block caller-ID or other device edits, short/simple replacement SIP passwords are accepted, and record-aware unchanged-password handling reads only the edited device. Confirm existing SIP authentication still works.
- Verify CSV imports accept supplied short/simple account and SIP passwords unchanged in meaning, hash account passwords, and retain readable explicit SIP credentials. Generate separate SIP credentials only for the previously agreed random/removed same-as-password option behavior, not as a replacement for explicit imported SIP passwords. Check that mapping and opening balances/transactions are neither lost nor duplicated.
- Billing calculations and payment behavior must not change as a consequence of this password work. Next.js direct database reads must tolerate the password-column format change; its code is outside this review.

The shared-library password decision and related authentication/account-form behaviors are integrated together, with source review and isolated checks recorded below. Unrelated changes require separate review; resolution 8 covers the login-controller PayPal conflict.

## Agreed resolution 4: login checker and exact account matching

**Decision: agreed. Implemented in the local integration; see execution record.**

Adopt upstream's login-checking implementation while retaining our admin-only GUI access. This confirms and specifies the authentication portion of resolution 3. Existing administrator/sub-administrator passwords, account-number login and email login should continue working. No intentional access expansion or email-uniqueness policy change is authorized.

### Merge instructions

1. In `models/auth_model.php`, adopt upstream `verify_login()` hash/legacy verification, dummy password check, and conditional upgrade of legacy/outdated stored passwords after successful login. Preserve the compare-against-current-stored-value condition so a concurrent password change is not overwritten.
2. Keep our account filter: `type IN (-1,2) AND deleted = 0 AND status = 0`. Do not adopt upstream's broader list of customer/reseller/provider account types. Apply this filter before matching passwords or upgrading values.
3. Preserve upstream's return contract: matched account ID on success, `0` on failure. Update `modules/login/controllers/login.php` in the same integration: pass the password as typed, test success with `> 0`, and fetch the account by that returned ID. Do not keep the old `== 1` check or look up the authenticated account again by email/number plus encrypted password. Preserve our admin-only relogin restrictions.
4. Keep existing email-uniqueness validation in account forms and CSV imports. The repository's database schema has no unique email constraint, although application validation rejects emails already used by nondeleted accounts. Exact-account matching is defensive handling of possible legacy/direct-write duplicates; it does not permit creating duplicate emails or require a new database constraint.
5. Keep password values out of session account data as required by resolution 3. No changes to billing, SIP credentials or the separate Next.js portal are intended by this item. Resolution 8 specifies the remaining login-controller PayPal decision.

### Acceptance checks

- Verify account-number and email login for both admin and sub-admin accounts, including successful accounts whose ID is not `1`.
- Verify wrong passwords, unknown accounts, inactive/deleted accounts and customer/reseller/provider accounts are rejected; a rejected role must not have its password upgraded by the login attempt.
- Verify legacy encrypted passwords work with our production private key, upgrade to a hash on successful login, and work on subsequent login. Already hashed passwords must also work; failed login must not alter stored credentials.
- In an isolated fixture with shared emails, verify the session uses the exact eligible account whose password matched, rather than another row found by a second username lookup. This fixture does not change the application's uniqueness rules.
- Verify account forms/imports still reject duplicate emails as before, and session data contains no account password. Retest admin-only relogin alongside the login controller integration.

Expected functionality remains intact when the model and caller are integrated together. The account-ID versus boolean return mismatch is the main implementation trap and can break valid logins if only one side is changed. The integrated model passes exact-account-ID and legacy-upgrade checks; full HTTP/session verification remains a staging check.

## Agreed resolution 5: account saves and protected fields

**Decision: agreed after source-path recheck. Implemented in the local integration; see execution record.**

The three textual conflicts are in customer/provider, reseller, and admin account saves. Keep upstream's hash-aware password saving and protected-field filtering alongside our custom account behavior. The filtering is compatible with the ordinary profile fields and separate financial paths inspected in the production codebase.

### Merge instructions

1. Resolve the three password-save conflicts by calling upstream `password_from_form($add_array)` instead of our `account_password_for_save()`, consistently with resolutions 3 and 4. Also retain upstream's hash-aware account creation paths. Blank/absent passwords preserve the stored value on edit; replacements are hashed without strength enforcement, as clarified in resolution 6.
2. Retain upstream's filtering on customer/provider profile edits for `type`, `reseller_id`, `deleted`, `creation`, `is_distributor`, `permission_id`, `last_bill_date`, and `inuse`, as well as the existing exclusions for balance and other noneditable fields. Preserve normal customer/provider fields, tax handling, credit-limit conversion and our custom financial behavior.
3. On reseller profile edits, retain existing exclusions and upstream's additional removal of `type`, `reseller_id`, `deleted`, `creation`, `balance`, `last_bill_date`, and `inuse`. A modified profile request must not change these protected values. Do not apply this edit-only filtering indiscriminately to account creation, payment processing, or batch updates.
4. Preserve normal editable fields such as contact details, credit limit, rate group, billing interval and invoice notes. In particular, `credit_limit` is not `balance` and must not be removed by the new filter; keep its existing conversion and prepaid/postpaid handling.
5. Preserve the separate manual refill/postcharge path and customer/reseller batch balance updates. Upstream's comment describing balances as changed through payments only is incomplete for our deployment: batch balance updates also exist and remain supported.

### Source verification and acceptance checks

- Rechecked the reseller form: owner selection is already disabled on edit; account type is a hidden field; balance and the other newly excluded internal fields are not ordinary editable profile inputs. The server-side filter prevents bypassing those form restrictions.
- Traced manual refill/postcharge through `customer_payment_save()` to `Accounts_model::account_process_payment()` and the shared payment transaction helper. These do not rely on `reseller_save()` persisting a posted balance.
- Traced customer/reseller batch controllers to their separate model methods. Upstream's new batch-field allowlists explicitly retain `balance` and `credit_limit`; profile-save exclusions do not remove that feature.
- During integration, verify contact/profile, tax, credit-limit, rate-group and billing-setting edits retain their existing behavior. Verify unchanged/changed password cases using the checks in resolution 3.
- Verify protected values remain unchanged when added to an edit request, while legitimate manual refill/postcharge and batch balance adjustments still run through their existing paths and retain their transaction behavior. Perform financial execution checks in staging.

The verdict is unchanged after rechecking: retain upstream filtering and password-save helpers, combined with our custom account implementation. Source paths have been reviewed and the integrated hashing/import helpers have isolated execution coverage. Full account-form and financial validation remains a staging check. This decision does not settle unrelated automatically merged changes elsewhere in the account subsystem.

## Agreed resolution 6: relaxed account and SIP password entry

**Decision: agreed; supersedes earlier strength-enforcement instructions. Implemented in the local integration; see execution record.**

Previous-platform customers must keep their known passwords. The user explicitly extended the no-strength policy to SIP devices. Hashing is retained for account storage; it is independent of password strength.

### Merge instructions

- Resolve all six account-form conflict blocks using `required` on creation and optional password entry on edit, rather than adopting `required|portal_password` or `portal_password` strength rules. Keep upstream's empty/unchanged placeholder and blank-to-keep storage behavior. Remove password-equals-account-number restrictions as well; they are not part of the agreed no-strength policy.
- Audit all account and SIP password setters, including forms, CSV imports, shared helpers and any retained change/reset handlers. Do not enforce upstream length/complexity/dictionary/personal-value rules through direct policy calls, validation callbacks, JavaScript or submit-time processing. Keep nonempty creation checks, record ownership, correct value types and storage/protocol safety. Do not trim, sanitize into a different password or replace a supplied credential to make it pass; unsupported input must produce a clear error rather than silently changing it.
- Keep the secure generator for explicitly requested random passwords or the existing missing-password generation flow. Do not regenerate an explicit imported password merely because it is short or simple. Preserve the separate-SIP-generation decision for the removed `Same as Password` option; explicit imported SIP credentials take precedence and remain untouched.
- Confirmed migration input is the mapped CSV `sip_password` column. Keep its exact supplied value, and the supplied account password, through parsing and saving. Use presence/type and strict empty-string checks rather than PHP `empty()` when deciding whether a password was supplied: `"0"` is a supplied password. Do not alter the agreed fallback behavior for genuinely absent/empty inputs. Check downstream trimming/filtering too; source selection alone does not guarantee credential preservation.
- Keep account hash verification/storage and legacy compatibility; keep SIP credentials readable. Preserve login/relogin restrictions and the protected account-field filtering from earlier resolutions. Do not introduce a blocking weak-password warning or require a reset when logging in with an accepted legacy password.

### Acceptance checks

- Exercise creation, replacement, unchanged editing and CSV import with short, digits-only, letters-only and account-number-matching passwords for both account and SIP paths. These must not be rejected for strength, while blank creation remains rejected or uses the existing documented generation path.
- Confirm blank account edits preserve the stored value; legacy and new hashed values authenticate as intended; explicit SIP credentials still register with FreeSWITCH. Test representative legacy special characters to detect silent transformation.
- Include an explicitly mapped CSV SIP password of `"0"` and an account password of `"0"`; neither may be replaced by a generated password or rejected as missing. Verify supplied CSV SIP credentials override random/same-as-account fallback options.
- Confirm unrelated profile edits, financial records, import mapping and opening balances retain their behavior. Password hashing, relaxed entry and admin-only access must be integrated together.

These decisions are now implemented together; see the execution record for the final-source checks and remaining staging validation.

## Agreed resolution 7: password verification callbacks

**Decision: agreed. Implemented in the local integration; see execution record.**

In `web_interface/astpp/system/libraries/Form_validation.php`, retain upstream's `password_account_value()`, `password_check()` and `password_check_old()` changes. Verify old/new account-password comparisons with `common::password_matches()` rather than decrypting a hash. Select the account using the authenticated session, not an account ID supplied in POST data. Retain the existing check that a replacement in the own-password change flow differs from the current password; this is separate from strength enforcement.

Do not reintroduce account/SIP strength requirements through `portal_password`, `chk_password_expression`, policy calls or their consumers. Apply resolution 6 to all entry paths while preserving required input and basic safety. This file must be integrated with the new common password helpers, not deployed independently.

Verify that a correct old password is accepted for both legacy encrypted and hashed values, an incorrect old password fails, a forged POST account ID cannot select another account for verification, and short/simple replacements are not rejected for strength. Existing own-password change behavior is otherwise preserved. Implementation and runtime checks remain pending.

## Agreed resolution 8: login controller and unused PayPal callbacks

**Decision: agreed following deeper source review. Implemented in the local integration; see execution record.**

### Login merge instructions

- Apply resolutions 3, 4 and 6: pass the typed password to the model, consume its matched account ID, retain active/nondeleted admin/sub-admin-only login and relogin, and keep password material out of sessions. Do not require a password-strength change.
- Preserve token generation with the configuration from resolution 1. Remove obsolete decrypt-for-warning/session-password handling where upstream does so; do not weaken the admin-only restrictions while adopting upstream's relogin changes.

### PayPal merge instructions

- Retain upstream's disabling of the obsolete `login/paypal_response` handler. Also disable our unused `login/postpaid_settle_paypal_ipn` route and its legacy `user/user_postpaid_settle_paypal_ipn` alias. These routes must return 404 without calling the booking library or modifying financial records; disable the custom alias's session-bypass exception when it is no longer needed.
- Do not add a CSRF exemption to reactivate the unused custom callback. Upstream currently exempts `login/paypal_response` and `pages/paypal_response`, not our custom route; merely preserving that route would not preserve a functioning callback after the merge.
- Keep `libraries/astpp/postpaid_paypal_ipn.php` as reference code with no active callback caller. Preserve the original preparation, return, form, currency conversion and accounting code in Git at the revision below; do not duplicate the entire old controller into executable reference files. Record any changed/removed entrypoints in this document during implementation.
- Preserve admin manual REFILL/postcharge and the shared payment/invoice helpers, including FIFO allocation, split-payment records, partial-payment status and balance updates. Do not remove or disable those helpers when disabling PayPal routes. No live PayPal transactions or unrelated payment-app implementation are part of this decision.
- This settles the login/custom callback conflict. Resolutions 9–11 cover `pages.php`, the PayPal form/callers and invoice controller. Do not discard entire controllers or disable non-PayPal actions.

### Complete tested-flow reference

Reference revision: `f5a7cdd58a2f3e7d0a8fef8166282a93bba4ed41` (available locally before integration). Read any file without restoring it using `git show <revision>:<repository-relative-path>`.

| Stage | Repository-relative reference |
| --- | --- |
| Prepare payment, pending row, requested currency/amount, return and legacy alias | `web_interface/astpp/application/modules/user/controllers/user.php`: `user_postpaid_settle_paypal_prepare()`, `user_postpaid_settle_paypal_return()`, `user_postpaid_settle_paypal_ipn()`, `_postpaid_base_to_paypal_amount()` |
| Public custom callback | `web_interface/astpp/application/modules/login/controllers/login.php`: `postpaid_settle_paypal_ipn()` |
| Verification, pending-row match, currency conversion, credit booking and logging | `web_interface/astpp/application/libraries/astpp/postpaid_paypal_ipn.php` |
| PayPal redirect fields and callback URLs | `web_interface/astpp/application/views/paypal_redirect.php` |
| Shared credit booking | `web_interface/astpp/application/libraries/astpp/payment.php`: `add_payments_transcation()` |
| FIFO invoice-credit allocation and related accounting | `web_interface/astpp/application/libraries/astpp/invoice.php`: `allocate_credit_to_invoices()` and its callers |

The custom flow prepares a placeholder in `payment_transaction`, receives a verified PayPal notification, associates it with the account, converts the paid amount, then calls shared credit booking and FIFO allocation before removing the placeholder. Retaining only the callback library would not preserve this complete reference.

### Findings and acceptance checks

- Our custom callback verifies with PayPal but accepts `Pending`, does not compare against a persisted expected payment amount, permits unknown-currency fallback to the received numeric amount, and checks duplicates before booking without an atomic claim. Preserve it as a tested functional reference, not a claim of complete payment-security validation.
- Upstream checks expected amount/currency/receiver, requires `Completed`, and atomically claims its pending payment. Source review also found that it marks that row booked before accounting, without an encompassing transaction in the inspected flow. Resolution 9 leaves this unused processing disabled rather than repairing it as part of this merge; the finding must be revisited before any reactivation.
- Verify all three disabled callback URLs return 404 with no payment, balance, invoice-detail or invoice-status writes. Check the custom callback has no remaining active caller/alias and the reference library is not routable by itself.
- Verify admin manual REFILL/postcharge and FIFO/split allocation still function through their existing non-PayPal paths. Verify the login scenarios from resolution 4 and password-free session handling. Run financial checks only against controlled test data.
- Confirm the pinned complete-flow references remain retrievable from Git and that preserved reference code is not accidentally reactivated.

The PayPal method guards are now implemented and pass isolated no-side-effects checks. Constructors or access/CSRF hooks may reject an HTTP request before method entry; the method bodies themselves return 404 immediately.

## Agreed resolution 9: pages checkout and PayPal notification

**Decision: agreed after deeper source review. Implemented in the local integration; see execution record.**

All ASTPP PayPal flows are unused. Resolve this file's two conflicts using upstream's checkout/verification structure while disabling the unused PayPal entrypoints. Do not disable the whole Pages controller: it also handles non-PayPal product purchases and refill coupons.

### Merge instructions

1. Retain upstream's implementation of `modules/pages/controllers/pages.php` in the conflicting PayPal sections, preserving its server-side expected-payment/token structure and private booking method as inactive implementation/reference code. Preserve our pre-merge version through the complete Git reference in resolution 8; do not leave the old unverified `paypal_response()` active.
2. Make `oerder_request_form()` immediately call `astpp_not_found()` before account lookup, pending-payment creation, form rendering or any PayPal redirect. This blocks this controller's unused PayPal initiation path, so it cannot send someone to pay while the notification endpoint is disabled. Preserve its remaining implementation for reference without executing it.
3. Make `pages/paypal_response` immediately call `astpp_not_found()` before verification, claiming a payment or calling `book_paypal()`. The private booking method must remain unreachable from this callback and must not become a public URL-callable method.
4. Preserve `proceed_payment()`'s non-PayPal account-balance purchase branch and other non-PayPal methods. Its PayPal branch may reach the disabled preparation method and terminate with 404; do not block account-balance purchases by disabling `proceed_payment()` wholesale. Keep upstream quantity validation and unrelated security improvements.
5. Retain upstream refill-coupon ownership/status/single-use improvements and the shared `payment::redeem_coupon()` dependency. Keep admin manual REFILL/postcharge, shared payment/invoice helpers, FIFO allocations, split-payment records, partial-payment status and balance behavior intact.
6. No redesign or repair of unused PayPal processing is required for this merge. The upstream claim-before-accounting failure/retry concern stays documented and must be addressed before enabling that processing. Resolution 10 covers the PayPal view and remaining initiation callers. Invoice-controller conflicts still require separate review.

### Source verification and acceptance checks

- Traced manual REFILL/postcharge from `accounts/customer_payment_save()` through `Accounts_model::account_process_payment()` to the shared payment helper. It does not depend on this controller's PayPal preparation or callback.
- Traced `proceed_payment()` to separate account-balance and PayPal branches. The preparation method is the PayPal-specific boundary; blocking the whole controller would unnecessarily affect other features.
- Confirm both disabled methods return an explicit 404 and perform no pending-payment, balance, invoice, transaction or order writes inside those methods. A blocked PayPal preparation must not emit a payment form or redirect to PayPal. Inspect upstream callers for prior pending-order creation; this decision does not promise that earlier caller work is rolled back.
- Confirm `book_paypal()` remains private and has no active booking caller after the callback is disabled. Verify the browser return handler never books payments.
- Verify manual REFILL/postcharge and existing FIFO/split/partial-payment behavior using controlled test data. Check non-PayPal account-balance purchases remain available where previously supported; coupons retain ownership and single-use checks.
- Keep the reference revision and flow map from resolution 8 retrievable. No live PayPal payment is needed to validate disabled endpoints.

The two conflicting sections are decided, but remain unimplemented and untested. Preserve existing local work when applying this together with the other resolutions.

## Agreed resolution 10: PayPal redirect form and initiation callers

**Decision: agreed after checking the form and all direct render callers. Implemented in the local integration; see execution record.**

Accept upstream's `web_interface/astpp/application/views/paypal_redirect.php`: HTML-escape all dynamic attributes, remove the outgoing `PHPSESSID`, and use explicit server-prepared amount, currency, receiver, payment token and notify/return URLs. Keep the original form available through the pinned Git reference in resolution 8; do not restore its legacy session/database lookups merely to support a disabled custom caller.

Block the following unused PayPal-only initiation methods with an immediate `astpp_not_found()` before writes, form rendering or redirecting to PayPal:

| Controller | Method | Reason |
| --- | --- | --- |
| Pages | `oerder_request_form()` | Product PayPal preparation; already covered by resolution 9. |
| User | `user_postpaid_settle_paypal_prepare()` | Our custom postpaid preparation still supplies the legacy form contract; its callback will be disabled. |
| User | `user_invoice_unpaid_pay()` | Invoice PayPal preparation. Upstream supplies the new contract, but its callback will be disabled. |
| User/Topup | `checkout()` | Upstream customer top-up preparation also renders this form and must not start a payment whose callback is disabled. |

Upstream's Pages, Topup and invoice callers supply the new fields through `paypal::form_data()`. Our custom postpaid caller does not, including the new `currency_code` field; disabling it avoids retaining a broken live contract. Other routes may call or forward to these methods, so verify aliases cannot bypass their guards.

### Shared invoice-view detail

The invoice-payment view includes a form and an `admin_form` JavaScript target pointing at `user/user_invoice_unpaid_pay/`. Therefore, PayPal initiation is not assumed absent from every admin-visible page. Retain the server-side guard and disable/hide only the associated PayPal submit controls where necessary so the interface does not invite payments that cannot be credited. Do not remove invoice viewing, downloads, manual financial actions or the whole shared invoice view.

### Acceptance checks

- Verify every listed method returns 404 without creating a pending-payment row, rendering an auto-submitting PayPal form or redirecting to PayPal. Keep callback guards from resolutions 8 and 9.
- Verify the merged form contains no outgoing PHP session ID and escapes every dynamic attribute. It may remain as inactive implementation/reference code.
- Check upstream's new Topup class/controller wiring is retained rather than restoring the old controller/library class-name collision. Guard the PayPal checkout method, not the shared accounting library.
- Confirm admin manual REFILL/postcharge, invoice display/download and non-PayPal account-balance purchases still use their existing paths. Inspect remaining PayPal-specific invoice controls during the next invoice-controller review.
- Keep the complete original flow retrievable at the revision documented in resolution 8. No live PayPal payment is needed for these disabled-path checks.

No application changes or runtime tests have been performed. This decision completes the redirect-form conflict; resolution 11 covers the invoice-controller financial edits.

## Agreed resolution 11: confirmed invoices and cumulative accounting

**Decision: agreed after tracing confirmation and mutation paths. Implemented in the local integration; see execution record.**

The user's invoices form a continuous running balance. Their existing UI has no invoice edit/delete buttons. This is explained by confirmation, not missing backend code: `common::automatic_invoice()` maps setting `0` to Confirmed and `1` to Draft; `ProcessInvoice::create_invoice()` converts the setting to `invoices.confirm` (`0` setting produces `confirm = 1`). The repository database seed defaults `automatic_invoice` to `0`. List rendering shows edit/delete controls only for unconfirmed invoices, additionally subject to permissions. Do not confuse the setting's numeric value with the invoice row's flag.

### Merge instructions

1. Preserve our invoice controller and financial changes rather than replacing the whole file with upstream. Retain cumulative previous/outstanding balances, billing periods, partial-payment status, FIFO/split allocations and download behavior. Preserve Confirmed generation mode; do not introduce an editing workflow, new edit/delete controls, or change existing confirmation flags.
2. Retain upstream's `editable_invoice()` guard in both manual and automatic edit-save methods, before any deletion/update/insert. Confirmed or deleted invoices must be rejected even when a caller bypasses the UI. Derive account/reseller values from the selected invoice, constrain detail updates to that invoice, validate amounts before writes, and compute totals on the server. Integrate these checks with our tax/balance handling; do not revert our running-balance calculations.
3. The retained draft-only code may use upstream's nonnegative amount rules and 100-line/20-tax limits. These do not add an editing feature to confirmed invoices. Review the final resolved financial methods to ensure the upstream draft code does not replace our confirmed invoice calculations. Keep edit-screen confirmation/deletion checks consistent with the save guards.
4. Add the missing confirmed-invoice check to both existing backend deletion methods: `invoice_delete()` (hard delete of posted `selected_ids`) and `invoice_delete_statically($inv_id)` (sets `is_deleted = 1`). Neither method may modify confirmed invoices. For bulk deletion, validate the ID list and inspect all requested rows before writes; reject the entire request if any requested invoice is confirmed, missing or already deleted. Do not partially delete a mixed selection. For the single method, reject confirmed, missing or already deleted targets before writes. Return HTTP 403 on these rejections; preserve any existing valid draft behavior without adding UI actions.
5. Retain upstream's `escapeshellarg()` quoting of source/destination logo paths in invoice download. Preserve our template, dates, summary and PDF behavior; leave the user's existing invoice-template edits untouched.
6. Disable the obsolete `invoice_list_responce()` PayPal handler with `astpp_not_found()` before any processing. Preserve admin manual financial actions and invoice summary/display/download. Keep PayPal initiation guards and associated PayPal-only control handling from resolution 10.

### Acceptance checks

- Verify Confirmed mode still produces `confirm = 1` and no edit/delete controls in the existing lists; do not force existing invoice rows or settings to new values as part of the merge.
- Submit direct manual/automatic edit-save requests for confirmed/deleted invoices and verify rejection before any financial write. Exercise edit-screen guards too. Test valid and malformed inputs in retained draft handlers against controlled fixtures.
- Exercise both deletion methods with confirmed targets and a mixed confirmed/draft bulk selection; verify HTTP 403 and no invoice or accounting changes. Verify malformed ID lists cannot alter the SQL scope.
- Verify automatic generation, cumulative invoice balances, FIFO allocation, partial-payment status, manual REFILL/postcharge and downloads retain our behavior. Confirm shell quoting works for logo paths with spaces.
- Verify the old PayPal handler returns 404 without booking anything. Invoice company/profile configuration and logo management are separate features and must not be confused with editing issued invoices.

This resolution supersedes the earlier suggestion to disable every invoice edit/delete method wholesale. Preserve the existing confirmed workflow and enforce its restrictions at the backend. Integrated protected-invoice edit/save/delete guards pass isolated execution checks. Full browser and database validation remains pending.

## Agreed resolution 12: pooled package minutes and preserved costs

**Decision: agreed after source review and isolated execution tests. Implemented in the local integration; see execution record.**

### Merge instructions

- Adopt upstream's `package_calculation()` behavior in `freeswitch/scripts/astpp/lib/astpp.functions.lua`: sum remaining minutes across distinct matching packages, respect call direction, ignore exhausted packages, handle a missing balance without crashing, and retain inactive/expired/blocked errors. Keep useful custom diagnostics without restoring the first-package `break`.
- Change that function's traversal of the dense `package_info_arr` from `pairs()` to `ipairs()`. This preserves the SQL ordering by pattern length, package ID and pattern ID and aligns first-package selection with PHP CDR allocation. The total must not depend on an unspecified table traversal order.
- Retain upstream's corresponding PHP package-counter changes in `freeswitch/fs/lib/astpp.cdr.php`: count a package once, allocate the remaining duration across matching packages, retain existing minute rounding and identify the first package used. Authorization duration and recorded consumption must use the same pool; do not merge the Lua behavior alone.
- Preserve our customer/vendor distinction in PHP `calc_cost()`: its default `$apply_free_zero = true` returns zero customer debit for `FREE` package calls; the provider calculation passes `false` and uses termination rates, connection charges, included seconds and billing increments. This was introduced by `e8a855e421eb9892c8075755adf01b7518208846` on March 16, 2026. The old simulated merge retains it automatically, but accepting the upstream CDR file wholesale would lose our zero-customer-charge behavior.
- Preserve our `get_call_maxlength()` grace-time changes: allow configured included seconds despite low balance and include that duration in the calculated call limit. Upstream alone lacks this custom behavior from our earlier Freecalls work (`94c3f0a6`). Do not replace the whole Lua file with upstream's version.
- Retain upstream's SQL-value escaping helpers and their dependencies. Integrate the separate dialplan conflict afterward so it rejects inactive/expired/blocked accounts before package evaluation while still permitting active low-balance accounts with minutes.

### Executed tests and their limits

Temporary artifacts live under `.cache/merge-lua-runtime/`; none are application changes. Native LuaBinaries download endpoints returned HTML, so the test used Fengari 0.1.5 (Lua 5.3.4 semantics through Node), plus the existing `.cache/key-rotation-php/php.exe` PHP 8.4.27 runtime. No system installation was performed.

`build-checks.cjs` extracts actual repository/upstream functions. The Lua candidate is upstream's functions with our unchanged grace-time function and the ordered package iteration adjustment. The PHP candidate comes from the previous simulated merge's CDR file, retaining our cost fix alongside upstream counter changes. Neither is the completed final merge. The builder reconstructs these candidates even when run after integration; rerunning it unchanged is not a regression check of the merged application.

| Suite | Candidate result | Coverage |
| --- | --- | --- |
| `check.lua candidate` | **18 passed, 0 failed** | One/multiple packages, prior usage, duplicate matches, direction, exhaustion, zero balance, inactive/expired/blocked errors, missing balance, empty results, ordered traversal, paid/grace duration and insufficient funds. |
| `check.php candidate` | **10 passed, 0 failed** | Zero package customer debit, real carrier cost, ordinary calls, connection fee/increments, carrier included seconds, zero duration, CDR spillover, duplicate matches, stopping at accounted duration and minute rounding. |

Baseline runs showed meaningful differences: before the extra traversal test, current Lua failed 7 of 17 checks and upstream Lua failed 2 of 17 (our grace behavior). Current PHP failed 2 of 10 (cross-package allocation); upstream PHP failed 1 of 10 (our zero customer debit rule). These failures represent missing intended behaviors in the comparison versions, not test failures of the combined candidate.

Reproduce the isolated candidate comparison from the repository root (not final merged-source validation):

```powershell
node .cache/merge-lua-runtime/build-checks.cjs
& .cache/merge-lua-runtime/node_modules/.bin/fengari.cmd .cache/merge-lua-runtime/check.lua candidate
& .cache/key-rotation-php/php.exe -n .cache/merge-lua-runtime/check.php candidate
```

The tests execute extracted functions with mocked database responses. They do not verify SQL execution against MariaDB, concurrent call reservations/counter updates, native FreeSWITCH Lua compatibility, the complete dialplan, or actual call/CDR delivery. During implementation, adapt the harness to load the actual resolved working-tree `astpp.functions.lua` and `astpp.db.lua`, and extract `calc_cost()` / `package_calculation()` from the actual resolved working-tree `astpp.cdr.php`. Do not reconstruct those validation inputs from `inextrix/main`, the old simulated tree or a replacement grace-time function. Record the source revision/worktree used and actual results. Retain final syntax and integration verification, including representative calls before deployment; use the execution record below for the actual integrated results. No claim is made that an unperformed live-call test passed.

## Agreed resolution 13: dialplan authorization before package allowance

**Decision: agreed. Implemented in the local integration; see execution record.**

Package minutes can overcome insufficient funds for an otherwise permitted call. They must not reactivate a disabled/expired account or bypass a blocked destination. Preserve this distinction when resolving the final dialplan conflict alongside resolution 12.

### Merge instructions

1. Retain upstream's early rejection of unknown/deleted accounts and its existing unallocated-DID and blocked-destination checks. In the conflicting authorization section, reject `ACCOUNT_EXPIRE` and `ACCOUNT_INACTIVE_DELETED` before calling `package_calculation()`, using the existing announcement/error and return behavior. Retain upstream's safe account-ID handling for error responses.
2. For an account that passes those checks, call `package_calculation(destination_number, userinfo, call_direction)` exactly once in this section. Immediately assign `userinfo = package_array[1]` and `package_maxlength = package_array[2] or ""`, preserving our explicit package-result application.
3. Only after applying that result, reject a remaining `NO_SUFFICIENT_FUND` error. An active zero-balance account with applicable package minutes must be able to proceed; an active account with no available package and insufficient funds must still be rejected.
4. Consolidate the duplicate downstream package-result assignment and insufficient-funds check in upstream's section so there is one ordered sequence: eligibility checks, package calculation, result assignment, funds check. Do not add a second package calculation or restore our old expiry/inactive checks after package processing.
5. Keep the pooled-minute helper, ordered iteration, CDR counter behavior, customer/vendor cost distinction and grace-time behavior from resolution 12. Preserve upstream localization-before-package/blocked-prefix handling and reseller restrictions elsewhere in the dialplan rather than replacing the entire file with our old version.

### Acceptance checks

- Review the resolved control flow to confirm disabled, expired or blocked accounts with available package minutes are rejected before package lookup. A separate mocked call-counter/ordering test is not required for this decision.
- An active zero-balance account with matching available minutes proceeds and receives the pooled package duration. No package or exhausted minutes with insufficient funds still produces the existing rejection.
- Verify account/duration results are applied before the funds check and package evaluation occurs once. Confirm ordinary funded calls, applicable call directions and grace-time behavior retain their intended outcomes.
- Re-run resolution 12's 18 Lua and 10 PHP function checks against the actual final resolved sources using the harness correction above. Those previous passes cover helper/cost/counter behavior, not this complete dialplan ordering. Source review establishes the ordering decision; do not add a mandatory extra mocked ordering test. Retain final syntax and integration verification and representative FreeSWITCH call/CDR validation before deployment.

This dialplan combination is now integrated. Source review confirms eligibility checks precede a single package lookup, result assignment precedes the funds check, and no duplicate package calculation remains in this section. All changed Lua files parse, and the final production helpers pass the package/grace checks. Live FreeSWITCH call/CDR validation remains pending.

## Resolution order and acceptance checks

Discuss and record one checklist item at a time. Once the decisions are ready, perform one complete merge and resolve its conflicts in the order below, reviewing callers as each change is applied. Related items may remain incomplete until their shared contract is integrated. Never accept an entire side merely to clear a conflict.

1. **Configuration and invoice cron constructor:** resolve the two smaller conflicts first. Check token/key consumers and confirm local cron/CLI requests work while external invoice-generation requests are denied.
2. **Password and authentication group:** common helpers, validation, account forms/saves, auth model, then login. Verify existing encrypted and newly hashed admin passwords, migration on login, invalid/disabled accounts, duplicate-email account matching, unchanged-password edits, no strength enforcement on supplied account/SIP passwords (resolution 6), reset flow, SIP authentication, and continued rejection of non-admin GUI login/relogin.
3. **Payments and invoices group:** apply resolutions 8–11 using the confirmed unused-PayPal and confirmed-invoice context. Disable unused PayPal callbacks and initiation methods, preserve the complete Git reference, and protect confirmed invoices from edit/delete requests. Keep non-PayPal account-balance purchases and coupon fixes. Verify manual admin refill/postcharge, cumulative balances, FIFO/split allocations, partial-payment status, invoice ownership and server-side totals. The upstream claim-before-accounting concern is deferred while that processing is disabled, not considered fixed.
4. **Lua group:** package function followed by dialplan. Verify `*98`, SIP URIs with/without ports, ring groups, IP authentication, localized destinations, blocked prefixes, zero-balance calls with package minutes, multiple matching packages, exhausted packages, inactive/expired accounts, and agreement between call duration and CDR minute allocation. Preserve our vendor-cost behavior for package/FREE calls.
5. **Cross-cutting verification:** inspect automatically merged changes too, especially account imports/opening balances, cumulative invoice balances, FIFO payment allocation, access-control hooks, CSRF forms/AJAX, and internal endpoint restrictions. A clean textual merge is not proof of compatible behavior.

## Migration and completion gates

- [x] Preserve existing staged/unstaged/untracked work and record the pre-merge revision before starting integration. The invoice-template SHA256 still matches its pre-merge copy.
- [x] Review and include the release's `database/astpp-6.2.sql` migration alongside the code (not applied). It adds `paypal_payments` and `password_resets`, widens password columns, locks legacy temporary password values, disables unchanged demo credentials, fixes Estonia, and updates the version. Do not blindly re-import base database dumps.
- [ ] Back up affected data before applying migrations. Verify existing accounts, invoices, and payment records remain usable in a staging environment.
- [ ] Inspect PHP/runtime compatibility, including password algorithms, `random_int()`, `random_bytes()`, multibyte functions, and the legacy cipher support needed for encrypted-password migration.
- [ ] Review `misc/UpdatePasswordsToHash.php`: dry run by default, `--apply` writes hashes. Run any needed conversion before changing the old `PRIVATE_KEY`; key rotation is a separate reviewed operation.
- [ ] All 13 files resolved, syntax checked, and the relevant behavioral checks above completed. Record actual results and any remaining limitations here.
- [x] Confirm existing invoice-template work is preserved and excluded. Regression tests remain local and untracked; the review document is included in the merge commit.
- [x] Review the local integration diff against the pre-merge revision before recording the local merge. Push/deployment remain outside this operation.

All 13 original merge conflicts are resolved locally. Full application/FreeSWITCH runtime tests, staging validation, migrations, production deployment, and a full security audit have **not** been performed.


## Execution record: 2026-11-07

- Integration branch: `merge/inextrix-6.2`. Upstream main/release-6.2 were fetched again and remain at `f87d4692b549143966f3da0d91668aeb2a61fada`. Merging into `f5a7cdd58a2f3e7d0a8fef8166282a93bba4ed41` produced the same 13 conflicts; there were no new conflicting files.
- Implemented all recorded combinations, including admin-only login/relogin, account hashing plus successful-login legacy upgrades, blank-to-keep edits, relaxed supplied account/SIP credentials, inert unused PayPal routes, confirmed-invoice mutation guards, pooled package/CDR behavior, vendor costs, grace time and dialplan ordering.
- CSV integration checks confirm explicit supplied account/SIP passwords take precedence, including `"0"`, simple passwords, surrounding spaces and punctuation. Account passwords are hashed; explicit SIP credentials remain readable and exact.
- Credential form fields bypass destructive global XSS rewriting while rejecting NUL/invalid UTF-8; ordinary fields remain cleaned. Required-on-create rules remain. Both nested fields and the actual top-level POST sanitizer are exercised.
- Found and fixed a merge regression: upstream's float conversion in balance-update SQL lost precision for large imported decimal amounts. Exact numeric strings now retain precision, with numeric validation preserved in both update helpers. Opening-account/payment/details rollback and single-application checks pass.
- PHP syntax checking also found a pre-existing `$balance= =` typo in the touched SMS library. Corrected that one-line parse error.
- The tested custom postpaid PayPal implementation remains in Git history and its reference library; its controller entry points are inert. No payment flow in the Next.js application was changed.
- Existing unstaged `view_invoice_template.php` work is preserved byte-for-byte and excluded from the merge commit. Existing unrelated untracked files remain untouched. Temporary runtimes and backups stay under ignored `.cache/`.

### Checks against the actual resolved sources

| Check | Result |
| --- | --- |
| PHP integration tests: hashes, actual Blowfish legacy verification, matched account ID/upgrades, disabled PayPal routes, protected invoice edits/deletes, input preservation | 85 assertions passed |
| Account import/opening balance/payment/rollback plus explicit CSV account/SIP credentials | 363 assertions passed |
| Invoice display: payable balances, currency conversion, call periods and localized timestamps | Passed with both the preserved local template and the staged template |
| PHP CDR: customer zero charge, vendor costs, package spillover/deduplication/rounding | 10 checks passed |
| Lua package pooling, ordering, directions, error retention and grace-time behavior | 18 checks passed using Fengari Lua 5.3 semantics |
| Changed Lua sources, including SIP-routing/ring-group addons | All 8 parsed |
| Changed production PHP sources using temporary PHP 8.4 CLI | 107 passed; one pre-existing TCPDF incompatibility described below |
| Dialplan single lookup and eligibility/result/funds order | Source-reviewed |
| Existing invoice-template preservation | SHA256 matches pre-merge copy |

Repeatable tests and runtime instructions remain locally in the untracked `tests/MERGE_TESTS.md`. All seven test-related files were removed from the local merge commit at the user's request, with their local contents preserved. These tests use database doubles and test-only keys; no database, external payments or production secrets are used.

### Remaining deployment checks and limits

- Apply the reviewed 6.2 SQL migration to backed-up staging data before deploying hashing code; password-column widening is required. Validate ordinary account/admin forms, manual refill/postcharge, FIFO/split allocation, scheduled cumulative invoices, CSRF forms/AJAX, cron access and live SIP/FreeSWITCH/CDR behavior there.
- The old bundled `html2pdf/_tcpdf_5.0.002/tcpdf.php` fails PHP 8 parsing at its existing `$font{0}` syntax. The identical failure was reproduced from pre-merge HEAD. This merge does not port that legacy dependency; validate PDFs with the actual deployment runtime. PHP 8.4 was a temporary local checker, not a claim of full application compatibility.
- Rotate ENCRYPTION_KEY during deployment as agreed, retaining PRIVATE_KEY; no keys were changed during integration. Legacy encryption verification passed locally with OpenSSL's Blowfish legacy provider enabled. Verify that provider on the actual host as required for legacy login/migration.
- Existing private-key-rotation tests could not run because their required `misc/rotate_private_key.php` is absent from this checkout. They are unrelated to the performed merge; no private-key rotation was attempted.
- No production database migration, live application/FreeSWITCH run, push or deployment was performed.
