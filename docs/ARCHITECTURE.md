# Architecture

## Current architecture (source inspection)

```mermaid
flowchart TD
  Visitor[Visitor browser] --> Pages[Static HTML routes]
  Pages --> Assets[CSS and vanilla JavaScript]
  Assets --> PublicData[JSON and PHP public data endpoints]
  Visitor --> Forms[Contact, booking and membership forms]
  Forms --> Handler[send-message.php]
  Handler --> Enquiries[(MySQL enquiries)]
  Handler --> Memberships[(MySQL membership applications)]
  Handler --> Mail[PHP mail notification]
  Admin[Admin browser] --> Auth[PHP authentication and RBAC]
  Auth --> AdminDB[(Admin users, roles and sessions)]
  Admin --> Modules[Permission-gated admin modules]
  Modules --> BusinessDB[(Services, profiles, locations, media and plans)]
  Modules --> Audit[(Audit logs)]
  LocationsJS[locations.js] --> LocationsEndpoint[locations-data.php]
  LocationsEndpoint --> BusinessDB
  LocationsEndpoint --> JSONFallback[Locations JSON fallback]
  BookingJS[Booking page] --> ServicesEndpoint[services-data.php]
  ServicesEndpoint --> BusinessDB
  Member[Legacy member browser] --> MemberPHP[Member PHP endpoints]
  MemberPHP --> MemberStore[Protected filesystem JSON and gallery]
```

## Stack and constraints

- Static HTML pages and directory-style routes.
- Vanilla JavaScript and CSS; no frontend build tool was found in the repository inventory.
- PHP 8.4+ recommended runtime, Apache/cPanel and `.htaccess`; CI checks PHP 8.4 and 8.5.
- MySQL/MariaDB via PDO for admin accounts/RBAC, audit/session records, services, enquiries, membership applications, countries, profiles and media metadata.\n- JSON files remain for some public metadata and as the locations directory fallback.
- PHP `mail()` as a separate enquiry-notification channel; SQL persistence occurs first.
- No database, Composer manifest, package manifest, or framework was identified in the initial tree inventory.
- Optional tawk.to integration is disabled by default and configured through JSON.

## Boundaries and caveats

The repository README is the source for the intended cPanel deployment model. Hosting configuration, PHP version, mail delivery, Apache module availability, file permissions, and production environment variables were not independently verified. The static site may be served separately from the PHP endpoints only if the actual host is configured to support the required PHP routes.

The project is not a conventional WordPress runtime despite WordPress-style class names and exported markup in its HTML.

## Architectural direction

Retain the static HTML + vanilla JS + PHP + MySQL/MariaDB hybrid architecture. Do not add a frontend framework or paid service without evidence.
