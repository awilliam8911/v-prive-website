# Velora Privé — cPanel website template

A static HTML site with a small PHP layer for enquiry forms and invitation-only member access. It needs no WordPress, Node.js, database, or build process. It is designed for Apache/cPanel shared hosting with PHP 8.1+.

## Deploy to cPanel

1. In cPanel Domains, confirm the domain document root. Upload the contents of this folder, including hidden files such as .htaccess, into that document root.
2. In MultiPHP Manager, select PHP 8.1 or newer for the domain. The PHP layer uses sessions, JSON files, and PHP password hashing functions.
3. In includes/contact-config.php, enter the recipient and sender addresses with mailboxes you control on the domain. Confirm the host allows PHP mail(); configure SPF and DKIM for the domain and verify that messages arrive. The forms return an error when mail is not configured.
4. Issue an SSL certificate in cPanel. After HTTPS works, turn on Force HTTPS Redirect in Domains.
5. Verify Apache .htaccess overrides and mod_rewrite are enabled. They provide clean directory URLs and redirect explicit .html requests. If the host returns an HTTP 500, ask which directive it rejected before changing the rules.
6. Replace the privacy notice operator details and confirm its data, retention, legal basis, and third-party descriptions match your actual business.

## Booking and enquiries

- The booking form accepts a profile, service, preferred date/time, duration, general area, and reply details. A request is not a confirmed booking; the team must confirm availability and quote.
- Model pages link to the booking form with the profile preselected. The models directory supports the fields already in the project (language, gender, service), search, and sorting.
- Optional location, availability, and profile badges appear when those fields have verified values in assets/data/model-search.json. All booking and membership pricing is provided on request; do not publish numeric rates.
- Optional direct messaging links are controlled by assets/data/contact-channels.json. Enter the business WhatsApp number in international digits and/or a Telegram username only when those channels are active.
- Public forms use server-side validation, a session-bound CSRF token, a honeypot, and a short hashed-IP submission throttle. Configure the recipient in includes/contact-config.php before accepting enquiries.

## Membership and private gallery

The membership page presents monthly and annual plans with pricing on request and accepts applications for either plan. Pricing and listed benefits must be confirmed by the business before launch. Member accounts are invitation-only; there is no public registration, checkout, subscription billing, or card-data collection.

1. Before deployment, replace setup_key in includes/member-config.php with a unique random secret at least 32 characters long. Do not publish or reuse it.
2. Set private_dir to a writable absolute path outside the domain document root if your hosting account permits it. When left blank, protected records are stored in includes/.private/, which is denied by the included .htaccess file.
3. Visit /member-setup.php over HTTPS and create the first administrator with a unique password of at least 12 characters. The setup route then requires an administrator login to create member accounts.
4. Remove image location metadata before upload, then place approved .jpg, .jpeg, .png, or .webp images into the private directory's gallery subfolder using cPanel File Manager. The gallery is shared with all active member accounts. Use a separate system if members need different access to different files.
5. Create member accounts from the administrator member area and share temporary passwords through a separate secure channel. Members can change their passwords after signing in. Deactivate an account by setting its active value to false in the protected members JSON file.

No payment processing or checkout endpoint is included. If you add billing, choose a payment provider and use its hosted checkout, then publish accurate plan prices/terms. Never collect or store payment card data in these PHP forms.

## Live chat (tawk.to)

The site includes a privacy-conscious tawk.to launcher on every page. It does not load the third-party widget during ordinary browsing; it loads only after a visitor selects “Start live chat.” The widget is disabled until account IDs are configured.

1. Create the site property and chat widget in your tawk.to account.
2. Enable the widget consent form in tawk.to, add the privacy-policy link, and set the widget availability and offline behavior. The widget uses cookies and browser storage once loaded.
3. Copy the Property ID and Widget ID from Administration → Chat Widget. Set `enabled` to `true` and enter both IDs in `assets/data/live-chat.json`.
4. Confirm that the `tawk.to` data processing and retention details in `privacy-policy/` match your account settings and business practices. Test the launcher on desktop and mobile, including declining the tawk.to consent prompt and the offline state.

## Before publishing

- The files in assets/data/model-search.json are blank metadata slots. Fill location, current availability, and badge values only after the business verifies them. Booking and membership pricing remains on request; clear availability promptly when schedules change.
- Check every profile, service description, testimonial, image, and usage right. The site keeps the existing sample profile content and does not verify those claims.
- Review privacy-policy/ for the actual legal operator, hosting/email providers, retention schedule, and any analytics or embedded third-party content. It is a template notice, not legal advice.
- Add real social/messaging contacts in the JSON config or remove those channels. No competitor contact details are copied.
- If the business content or jurisdiction requires age assurance, configure a suitable provider and obtain current legal advice. A simple “I am 18” checkbox is not age verification.

## Project map

- index.html, services/, models/, model/, service/, language/, and blog/: public pages and profiles.
- booking/, faq/, membership/, login/: enquiry and discovery pages.
- send-message.php: validated mail handler for contact, booking, membership, and comment forms.
- member-auth.php, member-setup.php, member-area.php, private-gallery.php: member access, account setup, and protected image delivery.
- includes/: protected configuration and shared PHP logic.
- assets/theme/velora-features.*: reusable enhancements, responsive page styling, search, and filter behavior.
- assets/data/: editable profile metadata and contact channels.
- .htaccess: clean URLs, denied directory listing, response headers, and static asset caching.
