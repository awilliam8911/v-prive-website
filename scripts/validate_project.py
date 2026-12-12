#!/usr/bin/env python3
"""Validate repository JSON data and protect agreed public-site content."""
from __future__ import annotations

import json
import re
import sys
from pathlib import Path

ROOT = Path(__file__).resolve().parents[1]
errors: list[str] = []

# Every tracked JSON data file must remain parseable.
for path in sorted((ROOT / "assets" / "data").glob("*.json")):
    try:
        json.loads(path.read_text(encoding="utf-8"))
    except (OSError, json.JSONDecodeError) as exc:
        errors.append(f"{path.relative_to(ROOT)}: invalid JSON ({exc})")

locations_path = ROOT / "assets/data/locations.json"
try:
    locations = json.loads(locations_path.read_text(encoding="utf-8"))
    countries = locations.get("countries")
    if not isinstance(countries, list) or not 1 <= len(countries) <= 300:
        errors.append("locations.json: countries must be an array containing 1–300 records")
    else:
        seen: set[str] = set()
        regions = {"Europe", "Asia", "Africa", "Americas", "Oceania", "Antarctica"}
        statuses = {"Available", "Requires Confirmation", "Coming Soon", "Unavailable"}
        for index, country in enumerate(countries):
            if not isinstance(country, dict):
                errors.append(f"locations.json: country #{index + 1} is not an object")
                continue
            code = country.get("code")
            if not isinstance(code, str) or not re.fullmatch(r"[A-Z]{2}", code):
                errors.append(f"locations.json: country #{index + 1} has an invalid ISO-style code")
            elif code in seen:
                errors.append(f"locations.json: duplicate country code {code}")
            else:
                seen.add(code)
            if country.get("region") not in regions:
                errors.append(f"locations.json: {code!r} has an unsupported region")
            if country.get("status") not in statuses:
                errors.append(f"locations.json: {code!r} has an unsupported status")
            if not isinstance(country.get("featured"), bool):
                errors.append(f"locations.json: {code!r} featured must be boolean")
except (OSError, json.JSONDecodeError, AttributeError) as exc:
    errors.append(f"locations.json: unable to validate schema ({exc})")

# Profile metadata must remain keyed by safe slugs and contain known string fields.
profiles_path = ROOT / "assets/data/model-search.json"
try:
    profiles = json.loads(profiles_path.read_text(encoding="utf-8"))
    if not isinstance(profiles, dict):
        errors.append("model-search.json: root must be an object")
    else:
        for slug, metadata in profiles.items():
            if not re.fullmatch(r"[a-z0-9-]+", slug):
                errors.append(f"model-search.json: unsafe profile key {slug!r}")
            if not isinstance(metadata, dict) or any(
                not isinstance(metadata.get(field), str)
                for field in ("location", "availability", "badge")
            ):
                errors.append(f"model-search.json: invalid metadata for {slug!r}")
except (OSError, json.JSONDecodeError) as exc:
    errors.append(f"model-search.json: unable to validate schema ({exc})")

# These five methods are approved project content and must remain in both enquiry forms
# and in the server-side allowlist. This is a regression guard, not a payment integration.
payment_values = ("crypto", "card", "bank_transfer", "zelle", "paypal")
for relative in ("booking/index.php", "membership/index.php", "send-message.php"):
    try:
        content = (ROOT / relative).read_text(encoding="utf-8")
        for value in payment_values:
            if f'"{value}"' not in content and f"'{value}'" not in content and f'value="{value}"' not in content:
                errors.append(f"{relative}: required payment method {value!r} is missing")
    except OSError as exc:
        errors.append(f"{relative}: unable to read file ({exc})")

# Public pages and public profile metadata must never disclose numeric prices.
# Admin-only membership_plans.price_amount remains private and is deliberately not scanned.
public_price_pattern = re.compile(
    r"(?:[$£€₦¥₹₱₩₫₽₺฿]\s*\d|\b(?:USD|GBP|EUR|NGN|NAIRA|CAD|AUD|JPY|INR|AED|SAR)\s*[\d,]+|\b[\d,]+(?:\.\d{1,2})?\s*(?:USD|GBP|EUR|NGN|CAD|AUD|JPY|INR|AED|SAR)\b)",
    re.IGNORECASE,
)
# Scan every public-renderable source type, not only static HTML. Exclude code and
# data that is intentionally administrator-only or operationally private.
private_parts = {"admin", "docs", "tests", "includes", "config", "database", "scripts", "velora-private"}
public_sources = [
    path for path in ROOT.rglob("*")
    if path.is_file()
    and path.suffix.lower() in {".html", ".php", ".js", ".json"}
    and not private_parts.intersection(path.relative_to(ROOT).parts)
]
for path in public_sources:
    try:
        content = path.read_text(encoding="utf-8")
        if public_price_pattern.search(content):
            errors.append(f"{path.relative_to(ROOT)}: numeric public pricing must remain private")
    except (OSError, UnicodeDecodeError) as exc:
        errors.append(f"{path.relative_to(ROOT)}: unable to scan public source ({exc})")

# Public data endpoints must not query or serialize administrator-only membership prices.
for path in sorted(p for p in ROOT.rglob("*-data.php") if p.is_file()):
    if private_parts.intersection(path.relative_to(ROOT).parts):
        continue
    try:
        endpoint = path.read_text(encoding="utf-8")
        if any(field in endpoint for field in ("membership_plans", "price_amount", "currency")):
            errors.append(f"{path.relative_to(ROOT)}: private membership pricing fields must not be exposed publicly")
    except OSError as exc:
        errors.append(f"{path.relative_to(ROOT)}: unable to scan public endpoint ({exc})")

# Keep the public payment explanation accurate: these are preferences arranged
# privately, not a payment gateway or a claim that the site accepts payments.
for relative in ("index.php", "booking/index.php", "membership/index.php", "privacy-policy/index.php"):
    try:
        content = (ROOT / relative).read_text(encoding="utf-8")
        if "Payment preferences are arranged privately." not in content:
            errors.append(f"{relative}: payment caption must state that arrangements are private")
        if "Secure payments accepted" in content:
            errors.append(f"{relative}: misleading on-site payment claim remains")
    except OSError as exc:
        errors.append(f"{relative}: unable to validate payment caption ({exc})")


# Public PHP pages that display payment marks must use the accurate private-arrangement
# caption or load the shared deferred site script that enforces the same wording.
for path in sorted(ROOT.rglob("*.php")):
    if private_parts.intersection(path.relative_to(ROOT).parts):
        continue
    try:
        content = path.read_text(encoding="utf-8")
        if "velora-payment-caption" in content and "Payment preferences are arranged privately." not in content:
            if "/assets/theme/site.js" not in content:
                errors.append(f"{path.relative_to(ROOT)}: misleading payment caption has no shared correction script")
    except OSError as exc:
        errors.append(f"{path.relative_to(ROOT)}: unable to validate payment caption ({exc})")

site_script = (ROOT / "assets/theme/site.js").read_text(encoding="utf-8")
if "caption.textContent = 'Payment preferences are arranged privately.'" not in site_script:
    errors.append("assets/theme/site.js: shared payment caption correction is missing")

# Public profile metadata is allowlisted; private price fields must never be added here.
if isinstance(profiles, dict):
    private_price_fields = {"price", "price_amount", "currency", "rate", "hourly_rate", "fee"}
    for slug, metadata in profiles.items():
        if isinstance(metadata, dict) and private_price_fields.intersection(metadata):
            errors.append(f"model-search.json: private pricing fields found for {slug!r}")

# Business identity is configured centrally by an authorized administrator.
# PHP-rendered public routes must never ship an invented/sample street address; only explicitly
# public addresses are projected from site-structure-data.php at runtime.
for relative in ("index.php", "privacy-policy/index.php", "contact/index.php", "member-setup.php", "member-area.php"):
    try:
        content = (ROOT / relative).read_text(encoding="utf-8")
        if "Calle Falsa 123" in content or "Grafton Street" in content:
            errors.append(f"{relative}: an unverified sample business address/map remains embedded")
    except OSError as exc:
        errors.append(f"{relative}: unable to read file ({exc})")
identity_admin = ROOT / "admin/business-identity.php"
identity_endpoint = ROOT / "site-structure-data.php"
if not identity_admin.is_file() or not identity_endpoint.is_file():
    errors.append("business identity management page or public projection endpoint is missing")
else:
    if "imagewebp" not in identity_admin.read_text(encoding="utf-8"):
        errors.append("business identity manager must validate and re-encode uploaded brand assets")
    if "publicAddresses" not in identity_endpoint.read_text(encoding="utf-8"):
        errors.append("public site identity must filter private addresses")



# Guard Apache directives against accidental double-escaping. These rules protect
# dotfiles/private configuration and preserve the site's clean URL redirects.
try:
    apache_rules = (ROOT / ".htaccess").read_text(encoding="utf-8")
    expected_apache_rules = [
        'DirectoryIndex index.php index.html',
        'Header always set Strict-Transport-Security "max-age=31536000" env=HTTPS',
        r'<FilesMatch "(^\.|^contact-config\.php$|^member-config\.php$|^member-lib\.php$)">',
        r"RewriteRule ^velora-private(?:/|$) - [F,L,NC]",
        r"RewriteRule (^|/)\.(?!well-known(?:/|$)) - [F,L,NC]",
        r"RewriteRule ^(?:config|database|tests|scripts|docs|includes)/ - [F,L,NC]",
        r"RewriteCond %{THE_REQUEST} \s/+(.*/)?index\.php(?:[\s?]|$) [NC]",
        r"RewriteRule ^(.*/)?index\.php$ /$1 [R=301,L,NE]",
        r"RewriteRule ^sitemap\.xml$ /sitemap.php [R=301,L]",
        r"RewriteRule ^robots\.txt$ /robots.php [L]",
        r"RewriteRule ^404\.html$ - [L]",
        r"RewriteCond %{THE_REQUEST} \s/+(.*/)?index\.(?:htm|html)(?:[\s?]|$) [NC]",
        r"RewriteRule ^(.*/)?index\.(?:htm|html)$ /$1 [R=301,L,NE]",
        r"RewriteCond %{THE_REQUEST} \s/+(.+)\.html(?:[\s?]|$) [NC]",
        r"RewriteRule ^(.+)\.html$ /$1/ [R=301,L,NE]",
    ]
    for rule in expected_apache_rules:
        if rule not in apache_rules:
            errors.append(f".htaccess: expected Apache security or rewrite rule missing/incorrect: {rule}")
    hsts_rule = 'Header always set Strict-Transport-Security "max-age=31536000" env=HTTPS'
    if hsts_rule not in [line.strip() for line in apache_rules.splitlines()]:
        errors.append(".htaccess: HSTS must be a standalone Apache directive, not embedded in a comment or escaped line")
    if r'\n  Header always set Strict-Transport-Security' in apache_rules:
        errors.append(".htaccess: HSTS directive contains literal escaped newline characters")
except OSError as exc:
    errors.append(f".htaccess: unable to validate Apache rules ({exc})")

if errors:
    print("\n".join(f"ERROR: {error}" for error in errors), file=sys.stderr)
    raise SystemExit(1)

print("Project data validation passed.")
print(f"Validated {len(list((ROOT / 'assets/data').glob('*.json')))} JSON data files.")
print(f"Validated {len(countries)} location records and {len(profiles)} profile metadata records.")
print("Confirmed all five payment methods and centrally managed, private-by-default business identity.")
