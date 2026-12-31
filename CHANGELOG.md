# Release Notes for Webmention for Craft CMS

## 1.6.1 – 2026-12-31

### Security
- **High**: Raised the minimum version of `masterminds/html5` to 2.13.1. Older versions take quadratic time to parse deeply nested HTML, so a crafted source page could keep a queue worker busy for minutes. ([GHSA-c8mh-53w2-xfxq](https://github.com/Masterminds/html5-php/security/advisories/GHSA-c8mh-53w2-xfxq))
- **Medium**: Fixed the DNS-rebinding protection from 1.5.0 not taking effect for most outbound requests. The plugin passed the validated address to Guzzle as a cURL option, but Guzzle sent these requests through PHP's stream handler, which ignores cURL options. An attacker controlling a domain's DNS could therefore still return a public address to the check and a private one to the connection. This affected source pages, avatars, endpoint discovery in the page body, and webmention delivery. All of these requests now go through cURL and connect to the validated address. Sites with PHP's `allow_url_fopen` setting turned off weren't affected.

### Changed
- The 30-second timeout for these requests now covers the whole response. Before, it only limited the wait between two chunks of data, so a slow server could keep a request open for much longer.

## 1.6.0 – 2026-11-08

### Fixed
- Fixed the Webmention Switch field's **Default Value** setting being ignored. New entries now start with the switch set to the default, so on fields where the default is on, new entries will start sending webmentions. Existing entries with no stored value stay off.
- Fixed the string `"false"` turning the Webmention Switch on, which sent webmentions when a client such as Craft's MCP server (Craft 5.12 and later) meant to prevent them.
- Fixed `craft resave/entries` and other bulk resaves sending webmentions for every resaved entry with its switch on.
- Fixed webmentions to non-primary sites not being linked to their entry on installs that serve each site from its own domain. The target was always looked up in the primary site, so it was saved without an entry, or could be linked to a primary-site entry with the same URI. To repair existing webmentions, use the **Update** action in the control panel or the `webmention/update` command.

### Changed
- The Webmention Switch field is now a boolean in GraphQL and MCP. It was previously a string, so GraphQL clients will receive `true`/`false` instead of `"1"`/`""`, and must send a boolean in mutations.

## 1.5.1 – 2026-10-22

### Fixed
- Fixed a Composer conflict that prevented updating to Craft 5.11. The plugin now allows `enshrined/svg-sanitize` 1.x, which Craft 5.11 requires; 0.19 and later remain supported for older Craft 5 releases. ([#20](https://github.com/matthiasott/webmention/issues/20))

## 1.5.0 – 2026-08-16

### Security
- **High**: Closed an SSRF and resource-exhaustion hole on the *sending* side. `Sender` previously fetched every outbound target with a bare Guzzle client — no host validation, no redirect control, no size cap, no timeouts — while the receiving side had all four. Anyone able to get a URL into entry content (front-end guest entries, imports, or simply being a site you link to) could answer endpoint discovery with a redirect to `127.0.0.1`, `169.254.169.254`, or any intranet host, and the plugin would follow it and POST attacker-chosen `source`/`target` parameters there. Endpoint discovery and webmention delivery now run through the same guarded pipeline as the receive path, and the discovered endpoint itself is re-validated before anything is sent to it. The send side is strictly public-only — there is no `trustedSourceHosts` bypass for outbound delivery.
- **Medium**: Closed a DNS-rebinding time-of-check/time-of-use gap in the outbound guards. The IP validation and the actual connection each performed their own DNS lookup, so an attacker controlling a domain with TTL-0 records could return a public address to the check and a private one to the connection. Outbound requests now resolve the host once, validate every returned A/AAAA record, and pin the connection to a validated address via `CURLOPT_RESOLVE`, so the address that was checked is the address that is dialled. TLS certificate validation is unaffected — the hostname is still used for SNI and certificate matching.
- **Medium**: Redirect following is now performed explicitly rather than delegated to Guzzle, with the full host resolution, private-range check, IP pin, and `http(s)`-scheme check re-applied at every hop, and a hard cap on hop count. `303` responses (and `301`/`302` on the send path) correctly downgrade `POST` to `GET`, so a redirect can't be used to replay form parameters at a second host.
- **Medium**: Added `webmentions-view` and `webmentions-manage` user permissions. Previously any authenticated control-panel user — including accounts provisioned for a single low-privilege purpose — could read the failure log (which exposes source/target URLs and redacted stack traces), trigger retries that force outbound fetches, purge failure records, and delete webmention elements.
- **Low**: Host values interpolated into the Mastodon parent-lookup `LIKE` patterns are now escaped, so `%` and `_` can't widen the match. The queries were already parameter-bound, so this was never SQL injection; the worst case was a reply threaded under the wrong parent.
- **Low**: Backlink verification is stricter. URL normalization no longer lowercases the path, so `/Post/1` and `/post/1` are treated as different pages, and the `ref` tracking parameter is now stripped only as an exact key or a `ref_*` prefix instead of matching anything starting with `ref` — `referrer` and `reference` are treated as content parameters again.
- **Low**: The per-IP rate limit and the 5-minute `(source, target)` deduplication are now mutex-guarded instead of read-then-write, so a burst of concurrent requests can no longer all slip past the same check. Both fail closed under lock contention. The unique database index remains the authoritative dedup backstop.

### Fixed
- Fixed replies being attributed to the wrong person when the source page carries several h-cards. When neither the source URL nor the author URL yielded a representative h-card, the parser fell back to taking the *last* h-card found anywhere in the document — on thread and conversation pages (Mastodon in particular) that is usually an unrelated participant or the site owner, whose name and avatar were then stamped onto the reply. An h-card is now only adopted if its `u-url` matches the entry's author URL, or if it is the single unambiguous h-card on the page; otherwise the author data parsed from the h-entry is kept as-is.

### Added
- Added a `webmention/webmentions/refetch-bad-authors` console command that re-queues existing webmentions for re-parsing, so rows whose `authorName` was corrupted by the old h-card fallback can be repaired in place. Supports `--like`, `--target`, `--limit`, and `--dry-run`.

### Changed
- Outbound webmention delivery now refuses endpoints on non-public hosts outright. If you send webmentions to a receiver on a private network, delivery to it will now fail.
- Backlink matching is case-sensitive in the path and stricter about `ref` parameters. A source that previously verified only because of a path-case difference or a stray `ref=` parameter will no longer verify.
- Control-panel access now requires the new `webmentions-view` / `webmentions-manage` permissions. Admins (and all users on Craft Solo) are unaffected; on Team and Pro, grant the permissions to the relevant user groups after upgrading, or the Webmentions nav item will be hidden for non-admins.

## 1.4.4 – 2026-06-10

### Fixed
- Fixed `m260511_000000_webmentions_unique_index` crashing on MySQL/utf8mb4 with `SQLSTATE[42000]: ... Specified key was too long; max key length is 3072 bytes`. The unique index spans `(source, target, targetId, targetSiteId)`; with `varchar(384)` URL columns at 4 bytes/char plus two 4-byte int columns, the key was 3080 bytes — 8 over InnoDB's limit. The index now uses a 380-char prefix on `source`/`target` on MySQL (3048 bytes), keeping the columns and their stored data unchanged. Postgres (which charges actual byte length, not the column max) keeps the full-column index. The migration is also now idempotent, so it re-applies cleanly after the earlier failure. Installs whose URL columns were still `utf8` (3 bytes/char) were unaffected and are unchanged.
- `Install` now also creates the unique dedup index on fresh installs, which previously only created the non-unique indexes.
- Fixed a stale webmention count being shown when a webmention is deleted. `Webmention::afterDelete()` now invalidates the target entry's element caches, mirroring the existing `afterSave()` invalidation. Without this, eager-loaded counts (e.g. `entry.getTotalWebmentions()`) would return the pre-deletion total until the cache expired.

## 1.4.3 – 2026-05-21

### Fixed
- Fixed Bluesky reply threading regression introduced in 1.3.1. Bridgy stores Bluesky webmentions' `hEntryUrl` in either DID form (`/profile/did:plc:.../post/{rkey}`) or handle form (`/profile/{handle}/post/{rkey}`), but the `at://` → `bsky.app` conversion in `extractInReplyToUrls()` always emits the DID form. Parent-lookup did an exact-string match on `hEntryUrl`, so replies whose parent was stored in handle form fell back to top-level. Resolution now falls back to matching by the post's `rkey` (a globally-unique TID), mirroring the existing Mastodon `/web/statuses/{id}` ↔ `/@user/{id}` fallback. Both directions (`resolveParentWebmention()` and `resolveChildWebmentions()`) handle the variation.

### Added
- Added a backfill migration (`m260521_000000_backfill_parent_ids_bluesky`) that re-resolves `parentId` for existing webmentions with the new rkey matching. The migration only touches rows that still have `parentId = NULL`, so prior backfills are preserved. As a side effect, it also picks up any Mastodon stragglers received after the 1.1.0 backfill ran.
- Added a `webmention/backfill/bluesky` console command with a `--dry-run` flag so the backfill can be previewed before applying. Useful for verifying matches against production data without writing anything.

## 1.4.2 – 2026-05-13

### Fixed
- Broadened the `enshrined/svg-sanitize` Composer constraint even more to `>=0.19,<1.0` to track Craft's own version bumps (Craft 5.6 pinned `~0.19.0`, Craft 5.9 pinned `~0.22.0`). The plugin's usage of the Sanitizer API is stable across all 0.x releases, so the wider range introduces no functional changes — only avoids future "satisfiable but conflicts with another require" install errors when Craft moves its constraint forward.

## 1.4.1 – 2026-05-13

### Fixed
- Widened the `enshrined/svg-sanitize` Composer constraint to `^0.19 || ^0.20 || ^0.21` to avoid a dependency conflict on sites running Craft 5.6+ that already pull in a newer svg-sanitize version. The plugin's usage (Sanitizer construction + `sanitize()` call) is stable across all supported versions.

## 1.4.0 - 2026-05-13

### Security
- **Critical**: Added `safeOutboundRequest()` helper enforcing per-hop SSRF protection on all outbound Guzzle requests. Source fetches and avatar downloads now validate resolved IP addresses against private/reserved ranges.
- **Critical**: Response-body size caps of 5 MB for source HTML and avatars enforced via streaming `on_headers` guard and byte-counting sink, preventing memory exhaustion from oversized responses.
- **High**: SVG avatars are now sanitized via `enshrined/svg-sanitize` before being written to the asset volume, removing `<script>`, event handlers, and `<foreignObject>`.
- **High**: Avatar file extension is now derived from `Content-Type` header first, with URL path as fallback, and validated against an allowlist (`jpg`, `jpeg`, `png`, `gif`, `webp`, `svg`). Files with unrecognised MIME types or disallowed extensions are refused.
- **High**: Replaced catastrophic-backtracking regexes in `Sender::_findEndpointInBody()` and `Sender::_findEndpointInHeaders()` with DOMDocument/XPath and structured Link-header parsing, eliminating ReDoS risk on attacker-controlled page bodies and headers. Body-parsed `rel` values are now compared case-insensitively, matching the existing header behavior and the HTML living standard.
- **Medium**: Hardened the URL-extraction regex in `extractTargets()` against ReDoS. The `%` character was removed from the path bare character class so percent-encoded sequences (`%XY`) have exactly one valid parsing instead of two, eliminating the exponential-backtracking root cause. The regex's existing recognition of markdown-link URLs with embedded parens (Wikipedia's `_(physicist)` style), `ftp://` URLs, trailing slashes, and percent-encoded paths is preserved unchanged.
- **Medium**: Added a unique database index on `(source, target, targetId, targetSiteId)` in the `webmentions` table to prevent duplicate rows from concurrent queue workers. A migration deduplicates existing rows (keeping the most recently processed record, with preference for rows containing thread reply links). An `IntegrityException` guard in the queue job handles any remaining races gracefully.
- **Low**: Server filesystem paths are now redacted from `errorTrace` before storage in the database. Stored traces use `[plugin]` and `[craft]` placeholders instead of absolute paths visible to anyone with DB access.

### Added

- The `trustedSourceHosts` setting now also exempts matching sources from the private/reserved-IP check (in addition to the rate limit). This lets self-hosted senders on internal networks, e.g. homelab Mastodon, intranet Micropub servers, deliver Webmentions to public Craft sites without disabling the SSRF guard for everyone. Trust remains opt-in and admin-controlled; unlisted sources are still validated as before.

## 1.3.1 – 2026-05-08

### Fixed
- Fixed "Unable to parse URI: at://" failures when processing Bluesky webmentions routed through Bridgy. Bridgy's Bluesky comment pages contain `at://` ATProto URIs in their `<a href>` elements, which crash Guzzle's URL parser. The link iteration in `validateWebmention()` now pre-filters non-http(s) hrefs and is wrapped in a try/catch, so a single unparseable link no longer kills the whole validation loop. Affected failure rows clear on retry.
- Fixed Bluesky reply threading. mf2 `in-reply-to` values pointing at `at://did:.../app.bsky.feed.post/{rkey}` are now converted to their canonical `https://bsky.app/profile/{did}/post/{rkey}` form so they can be matched against existing webmentions' `hEntryUrl`. Replies to other Bluesky posts now nest correctly under their parent in threaded display.

## 1.3.0 – 2026-05-06

### Security
- Fixed a stored XSS vulnerability in author and entry URLs displayed in the control panel and front-end Webmention templates. The plugin now validates URL schemes (only `http(s):` allowed) at storage and at render time, so `javascript:`, `data:`, and similar URI schemes from a malicious source page can no longer be rendered as clickable links. URLs containing whitespace, userinfo (`user:pass@…`), illegal host characters, or longer than 2048 characters are also rejected. **Sites running prior versions should upgrade.**
- Added a per-IP rate limit on the public Webmention endpoint (default: 100 submissions/hour, configurable via the new `rateLimitPerHour` setting). High-traffic non-Bridgy senders that previously had no cap will now receive 429 responses past the limit; raise the limit or add the host to `trustedSourceHosts` if needed. Set to 0 to disable.
- Added a failure-backoff threshold (default: 5, configurable via the new `failureBackoffThreshold` setting). Once a `(source, target)` pair has been recorded as a failure this many times, further submissions for that pair are no longer queued or fetched until the cleanup command purges the record. The failure row's attempt counter still increments so repeated abuse stays visible in the Failed Webmentions view.
- Submissions for the same `(source, target)` pair received within a 5-minute window are now deduplicated at the controller, so a flood of identical submissions cannot amplify outbound HTTP fetches.

### Added
- Added a `trustedSourceHosts` setting (default: `['brid.gy']`) that lets configured source hosts bypass the per-IP rate limit, so viral traffic routed through Bridgy isn't dropped during a spike. Subdomain matches are included automatically, so the default covers `fed.brid.gy` and `bsky.brid.gy`.

### Fixed
- Stopped HTML-encoding URL field values during parsing. URL escaping is now handled at the rendering layer, so stored URLs no longer have `&` characters corrupted to `&amp;`.

## 1.2.0 – 2026-03-22

### Added
- Added a Failed Webmentions view to the control panel. Webmentions that cannot be processed are now recorded in a new `webmention_failures` table instead of disappearing silently into the logs.
- Failed webmentions are shown in a dedicated "Failed" subnav item with a badge displaying the current failure count.
- The failures table shows source, target, error message, attempt count, and last attempted timestamp for each failure.
- Added per-row Retry and Dismiss actions. Retry re-queues the webmention for processing and removes the failure record; a successful retry also clears the record automatically.
- Added bulk Retry All and Dismiss All actions above the failures table.
- If a source+target combination fails repeatedly, the existing failure record is updated (incrementing the attempt count) rather than creating duplicates.
- Added a `failureRetentionDays` setting (default: 30) to automatically prune old failure records.
- Added a `webmention/cleanup/failures` console command to manually prune failure records older than the retention setting.
- Added Bluesky author fallback via the public AT Protocol API. When a webmention from Bridgy Fed (`bsky.brid.gy`) contains no author data in its mf2, the plugin now extracts the Bluesky DID from the URL and fetches the author's display name, profile URL, and avatar from `public.api.bsky.app`. The avatar is stored locally via the existing asset saving flow.
- Tracking parameters (`utm_*`, `fbclid`, `gclid`, and similar) are now stripped from URLs during normalization to prevent duplicate webmention records for the same source.

## 1.1.3 – 2026-03-22

- Fixed avatar saving failures in queue context caused by the volume filesystem using a relative Base Path that didn't resolve correctly in CLI.
- Fixed file extension detection for avatar URLs containing query strings (e.g. `avatar.webp?cb=123`).
- Added validation for empty or truncated avatar responses from CDNs.
- Added error handling for `cleanImage()` failures that could destroy the temp file before asset saving.
- Fixed a crash when processing Bluesky webmentions with `at://` protocol URIs in `in-reply-to` data.

## 1.1.2 – 2026-03-21

- Fixed a race condition where concurrent queue jobs processing webmentions from the same author would write to the same temporary file path, causing avatar assets to fail with an "Unable to copy stream" error.
- Avatar assets are now reused across webmentions from the same author instead of being re-downloaded and re-saved for each incoming webmention.

## 1.1.1 – 2026-03-14
- Missed to bump up the $schemaVersion…

## 1.1.0 – 2026-03-14

- Added threaded/nested display for webmentions. Replies to other webmentions are now tracked via `in-reply-to` from mf2 data and displayed as nested threads.
- Added `parentId` to the Webmention element, linking replies to the webmention they respond to.
- Added reverse resolution: when a new webmention arrives, existing orphan replies are automatically linked to it.
- Added retroactive backfill: existing webmentions with `in-reply-to` data are connected to their parents on migration.
- Added "Threaded Display" setting in the control panel to toggle between threaded and flat display.
- Added `getThreadedWebmentions()`, `getThreadedWebmentionsForElement()`, `getParentWebmention()`, `getChildWebmentions()`, and `getInReplyToUrl()` template helpers.
- Added `parentId()` and `hasParent()` query params to `WebmentionQuery`.
- Improved accessibility of the default template with semantic list markup and ARIA labels.
- Added retry logic for avatar asset saving to handle transient stream errors.

## 1.0.7 – 2026-03-07

- Fixed a database error caused by oversized `name` values from senders that populate the h-entry `name` property with UI chrome and article excerpts due to the mf2 implied name algorithm.

## 1.0.6 – 2026-03-05

- Fixed Bridgy source URL type and site detection to match path segments only, preventing false positives where e.g. `app.bsky.feed.post` in Bluesky URLs would incorrectly match as a mention type.

## 1.0.5 – 2026-03-04
 
- Added alt text support for author photos. ([#9](https://github.com/matthiasott/webmention/issues/9))
- Added `loading="lazy"` to the webmention Twig template.
- Improved reliability: unresolvable URLs (local/test TLDs, localhost, IP addresses) are now detected via DNS lookup and handled gracefully without blocking the queue.
- Improved performance: avatar images are no longer loaded twice, and Guzzle connection/request timeouts are now configured to better handle slow responses.
- Improved URL matching by normalizing URLs for comparison.
- Fixed multiple bugs in webmention parsing and avatar handling, including null checks for representative h-card property access, graceful handling of missing published dates, avatar filename collision prevention (by hashing the full URL), and correct Bridgy type detection.
- Fixed form submission check to use URL parameter.

## 1.0.4 – 2025-05-16

- Added support for eager-loading webmentions
- Added new `element.getTotalWebmentions()` and `getTotalWebmentionsByType()` methods, which support eager-loading as well.

## 1.0.3 – 2025-05-12
- Improved performance by automatically eager-loading avatars the first time `getAvatar()` is called. ([#13](https://github.com/matthiasott/webmention/pull/13))
- Added the “Host” condition rule type. ([#12](https://github.com/matthiasott/webmention/pull/12))
- “Source” and “Target” condition rules no longer have “has a value” or “is empty” operators. ([#12](https://github.com/matthiasott/webmention/pull/12))
- `authorName` values now use the h-card’s `nickname` property as a fallback. ([#10](https://github.com/matthiasott/webmention/pull/10))
- Fixed a bug where webmention validation wasn’t catching `ConnectException` errors.
- Fixed a bug where jobs for webmentions whithout a valid backlink to the target got stuck in the queue.
- Fixed a bug where Bluesky source URLs from Brid.gy weren’t always being stored in their entirety.

## 1.0.2 – 2025-03-21
- Fixed a bug where getting the the avatar photo from the parsed representative h-card would fail because the URL was the value inside of an array instead of being a string. Now the plugin supports both cases.

## 1.0.1 – 2025-03-15
- Added `avatarId`, `host`, and `properties` as optional table attributes
- Fixed Bluesky (via Bridgy) avatars: if an avatar image has no extension, the extension is now determined by the respective MIME type

## 1.0.0 – 2025-03-09
- Added Craft 5 compatibility.
- Added the “Avatar Location” setting.
- Avatar assets are now accessible via `webmention.avatar`.
- Webmentions now store which element they are associated with.
- Added the ability to update webmentions from the control panel.
- Added the `resave/webmentions` CLI command.
- Added the `webmention/example-template` CLI command.
- Added the `webmention/update` CLI command.
- Added the `webmention/update-avatars` CLI command.
- Added the `getWebmentions()` and `getWebmentionsByType()` element behaviors
- Added support for the Bridgy site types `mastodon`, `bluesky`, `github`, and `reddit`.
- Added a new icon based on Paul Robert Lloyd’s IndieWeb icon designs
- Fixed the regex that scans for URLs in entries so that it now correctly handles Markdown links
- Lots of smaller bugfixes and improvements

## 0.3.1 - 2017-04-02
- Changed the retrieval method for links within an entry to fix a bug where a very long article with many links would lead to a PHP execution timeout
- Minor bugfixes and improvements

## 0.3.0 - 2017-01-06
- Webmention sending functionality implemented
- Setting added: Entry Types (for Webmention sending)
- New “Webmention Switch” field type

## 0.2.0 - 2016-06-07
- Webmentions are now stored as Craft elements (ElementType: `Webmention_webmention`)
- Improved backend functionality: Webmentions are displayed under the tab *Webmentions* and can be deleted
- The plugin now sets the `type` property of an incoming Webmention correctly, based on the [Microformats](http://microformats.org/wiki/h-entry) properties `u-like-of`, `u-like`, `u-repost-of`, and `u-repost`.

## 0.1.0 - 2016-06-03
- First version
