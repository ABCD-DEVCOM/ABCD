# Security Policy

## Reporting a vulnerability

Please report security problems **privately**, not as a public issue or pull
request, so that users can be protected before the details become public.

Preferred: use GitHub's private reporting on this repository —
**Security → Report a vulnerability** ("Advisories" → "Report a vulnerability").
This opens a private channel between you and the maintainers.

Alternatively, e-mail **contact@abcd-community.org**.

Please include:
- the affected component (Central, OPAC, abcd-api, isis-oai-provider, CISIS) and,
  if you know it, the version or commit;
- what an attacker can do, and whether they need to be logged in;
- the steps or a small proof of concept to reproduce it.

## What to expect
- We aim to acknowledge your report within a few working days.
- We will confirm the issue, prepare a fix, and agree with you on a disclosure
  date before publishing any advisory.
- With your permission we will credit you in the advisory. Tell us the name (and
  any handle) you would like us to use, or ask to stay anonymous.
- When appropriate we request a CVE for the issue.

## Supported versions
Security fixes are applied to the current release line of ABCD. Older versions
may not receive fixes; upgrading to the latest release is recommended.

## Scope
This policy covers the ABCD source code in this repository. Problems in a
specific library's own installation (web server, PHP, operating system
configuration) should be reported to that project, though we are happy to advise
on hardening an ABCD deployment.
