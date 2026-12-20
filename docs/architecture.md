# Architecture

## Purpose

The Orchestra Manager is an internal web application built on
WordPress.

The goal is to support orchestra administration while reusing standard
WordPress functionality whenever possible.

---

## Architectural Principles

### WordPress First

Standard WordPress functionality shall be reused whenever possible.

Examples:

- Users
- Authentication
- Roles
- Permissions
- Media handling

Custom development is limited to orchestra-specific functionality.

---

### Data Protection First

The plugins are mainly used by German orchestras. GDPR compliance is a fundamental requirement:
every feature stores only what it needs, shows personal data only to those who need it and
supports export, erasure and the privacy policy. See [gdpr.md](gdpr.md).

---

### Domain Separation

The system is divided into independent business domains:

- Members
- Library
- Projects
- Seating (the seating plans of projects)

Each domain is implemented in its own plugin.

---

### Single Ownership

Every business object has one owner.

Example:

Piece
→ owned by orchestra-library

Project
→ owned by orchestra-projects

Member Profile Extension
→ owned by orchestra-members

## orchestra-core

Technical infrastructure.

Responsibilities:

- roles and the capability registry (see [capabilities.md](capabilities.md))
- the shared UI for the Orchestra pages (see below)
- the check that the private file directories of the plugins cannot be downloaded
  (`Orchestra\Core\Files\PrivateDirectoryCheck`, see [persistence.md](persistence.md#sheet-music-files))
- the privacy policy text of the shared parts (login, cookie, update check;
  `Orchestra\Core\Privacy\PolicyText`) and the link to the site's privacy policy
  (`Html::privacyPolicyLink()`, since 0.18), see [gdpr.md](gdpr.md)
- PDF documents (`Orchestra\Core\Pdf\Pdf`, with dompdf): the plugins pass simple HTML with
  tables, core adds the page layout and sends the download. dompdf is bundled only here, so
  that the plugins do not load different versions of it.
- automatic updates from GitHub releases

Contains no business logic. Core owns the *roles*, but each domain plugin owns its *capabilities*
and decides which roles receive them.

All other plugins depend on orchestra-core (`Requires Plugins: orchestra-core`).
Domain plugins do not depend on each other's internals; they communicate through public services,
actions and filters.

### Dependency check

Since 0.24, `Orchestra\Core\Dependencies` checks the **versions** of the plugins a plugin needs.
`Requires Plugins:` only checks that they are active, and WordPress updates plugins one by one: a
consumer updated before its provider would call code that does not exist yet and break the site with
a fatal error.

- Every plugin's `Plugin` class declares `VERSION` (the `Version:` of its header), `REQUIRES`
  (plugin class => minimum version; without them the plugin is switched off) and, if it has
  optional integrations, `SUPPORTS` (same format).
- `Dependencies::check(Plugin::class, [shortcodes])` runs first in the plugin's `plugins_loaded`
  callback. It is true if every required plugin is active, at least the required version and itself
  not switched off (checked recursively: seating is off while library is too old for projects).
  A plugin class without `VERSION` is a release from before the check and counts as too old.
- A plugin whose check fails registers nothing. Users with `update_plugins` get one notice in
  wp-admin that lists every problem ("Orchestra Projects is switched off: it needs Orchestra Library
  0.17.0 or later (installed: 0.16.0). Please update Orchestra Library."), and the plugin's
  shortcodes say "This area is being updated. Please try again in a few minutes." instead of
  showing the raw shortcode. The update checker still runs, so the update can be installed.
- `Dependencies::supports(Plugin::class, Optional::class)` is true if an optional plugin of
  `SUPPORTS` is active, recent enough and not switched off. A missing optional plugin is normal;
  one that is too old is listed in the notice, and the integration stays off until it is updated
  (e.g. members and projects without the email groups of an old orchestra-email).
- With an orchestra-core older than 0.24 (no `Dependencies`), the plugins show their own notice
  "… requires Orchestra Core 0.24 or later" and stay switched off.

So the update order on a site no longer matters: a plugin waits, switched off, until the plugins
it needs are updated too.

---

## orchestra-members

Responsibilities:

- member profile extensions: the birth date and the profile fields chosen by the administrators
- active status and blocking inactive members from logging in
- global communication groups

Uses WordPress users as source of truth.

---

## orchestra-library

Responsibilities:

- pieces
- parts
- sheet music and piece files

Responsible for secure file access.

---

## orchestra-projects

Responsibilities:

- projects
- participation
- assignments
- assignment history
- project-based communication groups (accepted and pending participants)

---

## orchestra-email

Email is a technical service without business rules, in its own plugin since orchestra-core 0.7.

The domain plugins register **recipient groups**, following the same pattern as capabilities:
orchestra-members the global groups (everyone, all members including librarians, all conductors, all organizers),
orchestra-projects the project groups. orchestra-email resolves them,
sends one email per recipient in the background (formatted text, optionally with attachments) and
keeps a log without recipient addresses or texts, which senders see for their own emails
(administrators for all).
The plugin is optional: the domain plugins register their groups only when it runs. See the
[orchestra-email documentation](https://github.com/TheRacoonOfDeath/orchestra-email/blob/main/docs/email.md).

---

## orchestra-seating

Responsibilities:

- the seating plan of each project: a grid of seats and who sits where; the voices of every piece
  of the program can be shown on it, and a piece can get a seating plan of its own (since 0.22)

It adds a "Seating" tab to the project page with the tab filters of orchestra-projects 0.14
(`orchestra_projects_tabs`, `orchestra_projects_tab_content`), and reads participation, program
and assignments through `ProjectsService`. It has no area of its own (the master seating and its
shortcode `[orchestra_seating]` were removed in orchestra-seating 0.16). See the
[orchestra-seating documentation](https://github.com/TheRacoonOfDeath/orchestra-seating/blob/main/docs/seating.md).

---

## orchestra-decorations

Optional, without business logic and needed by no other plugin:

- small seasonal pictures and rare animations on the Orchestra pages for logged-in users
  (Christmas, Easter, Halloween), never in wp-admin or on the rest of a website
- the site setting of the seasons and a preview for administrators (Settings → General)
- the profile checkbox "Show seasonal decorations" through orchestra-members' profile settings
  (0.26 or later)

It depends only on orchestra-core: it loads its files on the pages where core's `Assets` are
enqueued. See the
[orchestra-decorations documentation](https://github.com/TheRacoonOfDeath/orchestra-decorations/blob/main/docs/decorations.md).

---

## Orchestra Pages

Members, conductors and organizers use the site, never the dashboard: every function is available
through shortcodes on normal pages ([development guidelines](development-guidelines.md#frontend-first)).

| Shortcode | Plugin | Content |
|-----------|--------|---------|
| `[orchestra_portal]` | core | start page: a card per area; the login form for visitors |
| `[orchestra_menu]` | core | navigation between the areas (without "Log out", which is in the site's menu and on the login page) |
| `[orchestra_login]` | core | login form with the messages of WordPress (e.g. inactive account) |
| `[orchestra_email]` | orchestra-email | write emails to groups, sent emails |
| `[orchestra_projects]` | orchestra-projects | projects; management for conductors and organizers |
| `[orchestra_library]` | orchestra-library | library and downloads; piece editor for conductors, organizers and librarians |
| `[orchestra_members]` | orchestra-members | member list; profiles and status for organizers |
| `[orchestra_profile]` | orchestra-members | the user's own profile and password |

The Orchestra pages are different for every logged-in user. They do not mark themselves as
uncacheable: page caches must skip logged-in users, which the common caching plugins do by default.
Check this for host-level caches (e.g. "cache logged-in users" options), or exclude the Orchestra
pages there. Visitors only see the login form, which may be cached.

Core provides the shared pieces in `Orchestra\Core\Ui`:

- `Assets`: the stylesheet and script, loaded on pages with Orchestra shortcodes and on Orchestra
  screens in wp-admin. The design inherits the theme's font and colors; the accent color follows
  the theme's primary color and can be changed with `--orchestra-accent`. On phones the Orchestra
  blocks bring their own space above and below (many themes have none there), and tab bars and the
  navigation wrap onto more lines instead of hiding tabs. Components of `orchestra-ui.css` for the
  plugins, since 0.15: `.orchestra-card--linked` (the title's `.orchestra-card__link` opens the
  page from anywhere on the card, the card's own buttons stay clickable), `.orchestra-ellipsis`
  (text cut with "…", give it a `title`), `.orchestra-footnote` (a note set apart at the end of a
  section) and compact tables (`Html::table(..., compact: true)`: on phones a row is a short block
  of lines instead of a label per cell; `.orchestra-compact-title`, `.orchestra-compact-meta`,
  `.orchestra-compact-line`, and `.orchestra-phone-only` / `.orchestra-desktop-only` for content
  shown at one width only).
- `Html`, `Form`, `Redirect`, `Notices`: building blocks for views and handlers. The behaviour of
  `assets/orchestra-ui.js` is chosen with `data-orchestra-*` attributes, listed at the top of the
  script (e.g. `data-orchestra-switch` and `data-orchestra-show-for` show the parts of a row that
  belong to the selected option, since 0.14; `data-orchestra-copy` on a hidden button copies a
  field to the clipboard, since 0.16; `data-orchestra-autosubmit` on a `<select>` submits its form
  on change and hides the form's button, which is there for use without JavaScript, since 0.20;
  `data-orchestra-required-together` on fields of a row makes all of them required as soon as one
  has a value, since 0.22, so the browser asks for a missing name before a chosen file would be lost
  to a server error and the reload after it, which no page can refill; the server checks the rule
  again). Rows of a `data-orchestra-sortable` container are moved with
  the up and down buttons of `Html::moveButtons()` (since 0.19; drag and drop until 0.18, which
  was fiddly on phones and in long lists). `Html::hint()` (since 0.23) is a "?" whose short
  explanation shows while it is hovered or focused, and after a click or tap until it is clicked
  again, clicked outside or Escape (`data-orchestra-hint`); the text is fixed to the screen, so
  tables (`overflow: hidden`) do not cut it off, and without JavaScript the browser shows it as the
  button's title. orchestra-members uses it for the inactivity hint next to a member's status,
  orchestra-library (since 0.15) for the archive hint next to a piece.
  Everything else also works without JavaScript.
  Confirmations (`data-orchestra-confirm`, `data-orchestra-move-confirm`) ask in a `<dialog>` of
  the page since 0.21, whose confirm button repeats the label of the button that submitted (e.g.
  "Accept"); clicks in its first 300 ms are ignored, so a double tap cannot confirm. Until 0.20
  they used `window.confirm()`, which browsers can suppress ("prevent this page from creating
  additional dialogs", some in-app browsers): it then returns false at once and the form was
  silently never sent, e.g. a member's "Accept". `window.confirm()` remains only as the fallback
  for browsers without `<dialog>`.
  Leaving a page with unsaved changes in an Orchestra form (one posting to `admin-post.php`) asks
  first, with the browser's own question (since 0.19); scripts that change a form without input
  events, like the seating editor, dispatch an `orchestra:change` event on it, and
  `data-orchestra-no-unsaved` leaves a form or field out. After a form
  returns to the same page, the script restores the scroll position (kept in `sessionStorage` for
  a minute) and floats that page's notices at the bottom of the screen; success notices disappear
  after a few seconds. wp-admin screens open at the top, where WordPress shows the notices.
- `Pages`: finds the page that contains a shortcode, so pages link to each other without settings.
- `Menu` / `MenuItem`: the areas registered by the plugins.
- `AdminAccess`: sends users whose roles are all Orchestra roles (and subscriber) from wp-admin to
  the start page, hides the admin toolbar for them and sends them there after login. The filter
  `orchestra_core_restrict_admin` can change this.
- `PageSetup`: a wp-admin notice for administrators that lists every missing Orchestra page (start
  page, login, and the page of every area) with an unticked checkbox and creates the selected ones;
  area pages become children of the start page. "I will add the shortcodes myself" hides it for the
  pages missing at that moment (option `orchestra_core_page_setup_dismissed`, a list of shortcodes);
  a new area brings it back.
- `LoginShortcode` and `LoginPageRedirect`: the login page. Orchestra links that need a login,
  i.e. an Orchestra page (a page with an Orchestra shortcode) or an Orchestra action of
  `admin-post.php` (`orchestra_*`, e.g. a sheet music download), lead to the Orchestra login page
  with `redirect_to`, and the login returns there (only URLs of the site). Without a login page, the
  start page with its login form is used. All other login links of the site (e.g. of a shop or the
  theme), wp-admin and forced re-logins keep WordPress's login screen, so the Orchestra pages can
  be an area inside a website with logins of its own. The Orchestra pages have no "Log out" link of
  their own: it is the "Log in / Log out" entry of the site's menu and on the login page. For
  visitors, the start page shows "<site name> – internal area" and a line about what is inside
  above the login form. Failed logins show one message for an unknown name or email address and a
  wrong password (since 0.18), so the page does not tell who has an account; other messages, e.g.
  that an account is inactive, which orchestra-members only reports after the correct password,
  are shown as they are. The page links to the site's privacy policy.
- `PasswordReset` (since 0.15): "Forgot your password?" happens on the Orchestra login page too.
  `lostpassword_url` leads to `?orchestra_login=lostpassword`, where WordPress's email is requested
  (`retrieve_password()`; the page never says whether the account exists). The link in that email
  and in the welcome email of new accounts opens `wp-login.php?action=rp`, which moves the key into
  a cookie (like WordPress, so the key does not stay in the URL) and continues on
  `?orchestra_login=resetpass`; the new password needs at least 8 characters. Results are shown with
  a fixed `orchestra_password` state in the URL, since visitors have no notices. Without an
  Orchestra login or start page, WordPress's screens are used.
- `LoginPageRedirect::requireLogin()`: the plugins hook it to `admin_post_nopriv_<action>` for
  every action that needs a login; it always uses the Orchestra login page. WordPress's
  `auth_redirect` must not be used for this: it always forces a new login and therefore leads to
  WordPress's login screen. After a form (`POST`), the login returns to the page the form was sent
  from.
- `InternalSite`: the Orchestra pages are internal, also when they are an area inside a public
  website; the rest of the site is left alone. Pages (and posts) with an Orchestra shortcode have
  `noindex`, are left out of the sitemaps and cannot be embedded (oEmbed). The author archives of
  users with an Orchestra role who have published nothing are not found, so visitors cannot find
  out who has an account (WordPress itself already hides users without published posts in the REST
  API and the users sitemap). Sheet music and attachments are private anyway (see
  [persistence.md](persistence.md)). They are not blocked in `robots.txt`: search engines have to
  read the pages to see `noindex`, and the file would list them. A site that is only the orchestra
  ticks "Discourage search engines" (Settings → Reading), which makes every page `noindex`, blocks
  `robots.txt` and turns off the sitemaps. Up to orchestra-core 0.11 the whole site was internal;
  the filter `orchestra_core_internal_site` no longer exists.
