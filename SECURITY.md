# Security Policy

Thank you for helping to keep Webmention for Craft CMS and its users safe.

## Supported versions

Only the latest release of the plugin receives security updates. Please update before you report an issue, if you can. Past security fixes are listed in the [changelog](CHANGELOG.md).

## Reporting a vulnerability

**Please don't report vulnerabilities in public**, for example in issues, discussions, pull requests, forums, or chat.

Report them privately instead:

- Use the [private reporting form](https://github.com/matthiasott/webmention/security/advisories/new) on GitHub.
- Send an email to [security@matthiasott.com](mailto:security@matthiasott.com).

Please include:

- the affected version and any relevant configuration
- steps to reproduce the issue, or a minimal proof of concept
- the impact: what an attacker could do, and what access they would need

You're welcome to use scanners or AI tools, but please verify the issue yourself before you report it.

Please test only on installations that belong to you, and never on other people's sites, accounts, or data.

## What happens next

1. I confirm that I received your report within 10 working days.
2. I tell you whether I can reproduce the issue, and how I rate it, within 20 working days.
3. I keep you up to date while I work on a fix.
4. I release the fix and describe it in the [changelog](CHANGELOG.md). I credit you there, unless you prefer to stay anonymous.

Please keep the details private until the fix is released. If there is no fix after 90 days, I'll agree on a publication date with you.

Please don't request a CVE ID yourself. I request one through GitHub where it is appropriate.

I don't offer a bug bounty.

## Scope

This policy covers the plugin code in this repository, including the bundled templates and the example endpoint template.

Examples of issues I want to hear about:

- a source page that gets a script or an unsafe link into the site or the Control Panel, for example through an author name, comment text, URL, or avatar
- a webmention or a linked page that makes the plugin send requests to internal or private network addresses
- a Control Panel user who can see or manage webmentions or the failure log without the matching permission
- a webmention that is accepted although its source doesn't link to the target, or that changes someone else's webmention
- a way around the rate or size limits that lets a sender overload a site

Not covered:

- vulnerabilities in Craft CMS or in the libraries the plugin uses. Please report those to their maintainers. If the plugin uses them in an unsafe way, I do want to know.
- actions that already require admin or server access, such as changing the plugin settings or running console commands
- custom templates that leave out the `safeUrl()` and `purify` steps described in the [README](README.md#customizing-the-markup)
- scanner results or theoretical issues without a realistic way to exploit them
