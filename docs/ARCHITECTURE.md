# Architecture

## Current architecture (source inspection)

```mermaid
flowchart TD
  Visitor[Visitor browser] --> Pages[Static HTML routes]
  Pages --> Assets[CSS and vanilla JavaScript]
  JS[Browser JavaScript] --> JSON[JSON data files]
  Visitor --> Forms[Booking, contact and membership forms]
  Forms --> PHP[send-message.php]
  PHP --> Mail[PHP mail transport]
  Member[Member browser] --> Auth[member-auth.php]
  Auth --> Lib[includes/member-lib.php]
  Lib --> Store[Filesystem JSON member records]
  Member --> Gallery[private-gallery.php]
  Gallery --> Lib
  Admin[Admin browser] --> LocationsAdmin[locations-admin.php]
  LocationsAdmin --> Lib
  LocationsAdmin --> LocationJSON[assets/data/locations.json]
```

## Stack and constraints

- Static HTML pages and directory-style routes.
- Vanilla JavaScript and CSS; no frontend build tool was found in the repository inventory.
- PHP 8.1+ intended runtime, Apache/cPanel and `.htaccess`.
- JSON files for public metadata and file-based member records.
- PHP `mail()` for enquiry delivery.
- No database, Composer manifest, package manifest, or framework was identified in the initial tree inventory.
- Optional tawk.to integration is disabled by default and configured through JSON.

## Boundaries and caveats

The repository README is the source for the intended cPanel deployment model. Hosting configuration, PHP version, mail delivery, Apache module availability, file permissions, and production environment variables were not independently verified. The static site may be served separately from the PHP endpoints only if the actual host is configured to support the required PHP routes.

The project is not a conventional WordPress runtime despite WordPress-style class names and exported markup in its HTML.

## Architectural direction

Retain the static HTML + vanilla JS + PHP + JSON approach. Introduce no framework, database, or paid service without evidence that current hosting cannot support the requirement.
