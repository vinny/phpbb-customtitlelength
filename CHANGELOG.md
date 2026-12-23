# Changelog

All notable changes to the Custom Topic Title Length extension will be documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.1.0/), and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [1.1.2] - 2026-12-23

### Fixed
- Handed phpBB core a safely truncated 120-character copy of `$subject` and `$topic_title` during `core.modify_submit_post_data` so core's `truncate_string()` does not decode emoji NCRs before writing `LOG_POST_EDITED`, preventing MySQL `utf8mb3` error `[1366]` when moderators edit another member's post with a long emoji title.
- Subscribed to `core.pm_modify_message_subject` to shorten subjects offered when quoting a post in a private message (124-character limit with UCR/NCR preservation), preventing SQL errors on PM send and Save draft.
- Preserved the full topic title (up to 250 characters) in `$data['topic_title']` during replies so reply notifications are not shortened after the ACP limit is lowered.
- Improved `styles/all/template/js/customtitlelength.js` to handle pasting emoji-heavy titles (`maxlength = max * 2`), preserve the tail and caret position when typing in the middle of a full title, and wait for IME `compositionend` before enforcing limits.

### Changed
- Updated frontend linting dev dependencies and expanded PHPUnit coverage for moderator edits, PM quoting, and reply notifications.

## [1.1.1] - 2026-12-11

### Fixed
- Preserved phpBB's UCR/NCR encoding (`utf8_encode_ucr()`) when truncating topic titles and post subjects containing 4-byte UTF-8 characters (such as emoji), preventing MySQL `utf8mb3` SQL error `[1366]` on long titles or when the limit is lowered.
- Enforced phpBB's 255-character stored length limit client-side in `styles/all/template/js/customtitlelength.js` (accounting for `&`, `"`, `<`, `>`, and emoji NCR expansion), preventing SQL "Data too long" errors when saving drafts, editing drafts in the UCP, or splitting topics in the MCP.
- Aligned client-side character counting and `maxlength` handling with server-side Unicode code-point counting (`Array.from`) so emoji count as one character instead of two UTF-16 code units.
- Clarified in the `en` and `pt_br` ACP descriptions that existing titles longer than a lowered limit are shortened the next time their first post is edited.

## [1.1.0] - 2026-11-18

### Added
- Optional live character counter (`customtitlelength_show_counter`) displayed next to the subject input while typing, configurable in **ACP > Post settings** (enabled by default).
- Subtle prosilver-compatible stylesheet (`styles/all/theme/customtitlelength.css`) with RTL-safe logical spacing and limit highlight styling.
- Expanded PHPUnit test coverage for ACP config insertion, boundary clamping, first-post editing, `delete` mode state reset, and UTF-8/HTML entity truncation.

### Changed
- Modernized `styles/all/template/js/customtitlelength.js` to ES6 Vanilla JavaScript with zero jQuery dependency and form-scoped subject input lookup.
- Replaced `class="hidden"` and unused `data-customtitlelength-target` attributes in template events with the native HTML5 `hidden` attribute.
- Refactored first-post detection in `event/listener.php` into a dedicated `is_first_post()` helper with strict integer comparisons.
- Updated `composer/installers` constraint to `~1.0 || ~2.0`.

### Fixed
- Removed ineffective `S_LINK_FORUM` top-level check from `posting_editor_subject_append.html`.
- Added defensive state reset for `$custom_subject` and `$custom_topic_title` at the start of `capture_subject_before_truncate()`.

## [1.0.0] - 2026-11-04

### Added
- Initial release of Custom Topic Title Length extension for phpBB.
- Configurable maximum topic title length setting (`customtitlelength_max_chars`, from 1 to 250 characters, default: 120) integrated directly into **ACP > Post settings**.
- Automatic 4-character reservation for the `Re: ` prefix in replies and quotes (up to 254 characters) while respecting phpBB's native `VARCHAR(255)` column storage limits.
- Server-side truncation override in `submit_post()` via `core.modify_submit_post_data` and `core.submit_post_modify_sql_data` without modifying core database table schemas.
- Dynamic `maxlength` updates across the full post editor (`posting_editor.html`), UCP topic draft editor (`ucp_main_drafts.html`), Quick Reply (`quickreply_editor.html`), and MCP Split Topic (`mcp_topic.html`).
- Private message exclusion (`not S_PRIVMSGS`) so private message subject limits remain untouched.
- English (`en`) and Brazilian Portuguese (`pt_br`) language packs.
- Automated test suites and linters including PHPUnit unit tests, ESLint, PHP_CodeSniffer, and GitHub Actions CI workflow.

### Security
- Explicit integer clamping (`1` to `250`) and multi-byte safe `truncate_string()` enforcement within phpBB's 255-byte storage limit.
- Strict `|e('html_attr')` Twig attribute escaping and decoupled jQuery handler without selector injection sinks.

[1.1.2]: https://github.com/vinny/phpbb-customtitlelength/compare/1.1.1...1.1.2
[1.1.1]: https://github.com/vinny/phpbb-customtitlelength/compare/1.1.0...1.1.1
[1.1.0]: https://github.com/vinny/phpbb-customtitlelength/compare/1.0.0...1.1.0
[1.0.0]: https://github.com/vinny/phpbb-customtitlelength/releases/tag/1.0.0
