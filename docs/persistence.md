# Persistence

## Principles

- Every plugin stores and reads only its own data. Other plugins access it through the owning
  plugin's public services, never through its tables, post types or meta keys.
- Use WordPress storage where it fits (users, user meta, custom post types) and custom tables for
  relational records that need joins or are queried in bulk.
- All names are prefixed: post types `orchestra_*`, meta keys `orchestra_{plugin}_*`,
  tables `{$wpdb->prefix}orchestra_{plugin}_*`, options `orchestra_{plugin}_*`.
- Data that history depends on is archived, not deleted.

---

## Overview

| Data | Owner | Storage |
|------|-------|---------|
| Accounts, name, email, password | WordPress | `wp_users` |
| Member profile (profile fields chosen by the administrators, active status) | orchestra-members | user meta, option |
| Pieces | orchestra-library | custom post type `orchestra_piece` |
| Parts | orchestra-library | table `orchestra_library_parts` |
| Sheet music and piece file metadata | orchestra-library | table `orchestra_library_files` |
| Sheet music and piece files | orchestra-library | private directory (see below) |
| Projects | orchestra-projects | custom post type `orchestra_project` |
| Project conductors and organizers | orchestra-projects | table `orchestra_projects_staff` |
| Program entries (with position) | orchestra-projects | table `orchestra_projects_program` |
| Participation | orchestra-projects | table `orchestra_projects_participation` |
| Assignments | orchestra-projects | table `orchestra_projects_assignments` |
| Assignment history | orchestra-projects | derived from assignments of past projects |
| Assignments members were last informed about (Parts assigned) | orchestra-projects | table `orchestra_projects_informed` |
| Registration deadline and its reminders | orchestra-projects | post meta of `orchestra_project` |
| Project fields (central list; the fields of each project) | orchestra-projects | option `orchestra_projects_fields`; post meta |
| Answers to project fields | orchestra-projects | table `orchestra_projects_answers` |
| Project fees (amounts, discount field, bank details, payment deadline and its reminders) | orchestra-projects | post meta of `orchestra_project` |
| Default bank details of the project fees | orchestra-projects | option `orchestra_projects_bank_details` |
| Payments of project fees (variant, marked as paid, verified) | orchestra-projects | columns of `orchestra_projects_participation` |
| Whether a member receives automatic emails | orchestra-members | user meta `orchestra_members_no_automatic_emails` |
| Texts of the automatic emails | orchestra-email | option `orchestra_email_automatic_templates` |
| Communication groups | orchestra-members, orchestra-projects | not stored, computed on demand |
| Email log (sender, subject, groups, counts) | orchestra-email | table `orchestra_core_email_log` (name kept from orchestra-core) |
| Emails waiting to be sent | orchestra-email | table `orchestra_core_email_queue` (name kept from orchestra-core; automatic emails with a subject and body per recipient) |
| Email attachments until sent | orchestra-email | table `orchestra_email_attachments`, files in a private directory |
| Seating plans (grid; per project, and per piece with a seating of its own) | orchestra-seating | table `orchestra_seating_plans` |
| Seats (per seating plan) | orchestra-seating | table `orchestra_seating_seats` |
| Whether a user turned the seasonal decorations off | orchestra-decorations | user meta `orchestra_decorations_hidden` |
| Seasons turned off for the whole site | orchestra-decorations | option `orchestra_decorations_disabled` |

### Why custom post types for pieces and projects

They are content-like (title, description, status), benefit from WordPress features (admin UI,
revisions, search, capability mapping) and are few in number.

### Why custom tables for the rest

Parts, participation, program entries and assignments are relational records. Assignment history
queries ("who played Horn 2 in this piece last time?") need joins and indexes that post meta
cannot provide efficiently.

### Assignment history

History is not stored separately. It is the set of assignments of a piece in other projects, in
the order they were made (not by the projects' dates). This avoids duplicated data, but requires that projects, pieces and parts
referenced by assignments are archived instead of deleted.

---

## Sheet Music Files

Sheet music must never be reachable through a direct URL, so it is **not** stored in the
WordPress media library (attachment URLs are public).

- Files are stored in a private directory.
  - Preferred: a directory outside the web root, configured with
    `define('ORCHESTRA_LIBRARY_STORAGE_DIR', '/path/outside/webroot');` in `wp-config.php`.
  - Fallback: a directory inside `wp-content/uploads` with a random, unguessable name, plus
    `.htaccess` (`Require all denied`) and an empty `index.php`. nginx ignores `.htaccess`, so on
    nginx hosts the directory must be denied in the server configuration or the constant used.
- Since orchestra-core 0.13, core checks that these directories (and those of orchestra-email)
  cannot be downloaded: `Orchestra\Core\Files\PrivateDirectoryCheck` writes a test file into
  every directory under the web root and requests it over HTTP, daily with WP-Cron, at once when a
  directory changes, and whenever Site Health is opened. A public directory is a critical issue in
  **Tools → Site Health**, with the `wp-config.php` lines and nginx rules to fix it, and a notice at
  the top of wp-admin for administrators. Plugins add their directories during
  `orchestra_core_register_private_directories`.
- A file belongs either to a part (at most one file per part; a new upload replaces it) or to the
  piece itself (any number of piece files).
- Files are stored under generated names (e.g. a UUID). The original file name is kept in the
  metadata table and used in the `Content-Disposition` header.
- Downloads go through a PHP endpoint that checks `orchestra_library_sheet_music_download` and
  whether the user may read the piece, then streams the file with `Cache-Control: private, no-store`.
  Downloads change nothing, so they need no nonce, and links stay valid across sessions.
- The library offers a service that bundles several files into one zip download. orchestra-projects
  uses it for "download my sheet music" per project, passing the part IDs of the member's
  assignments.
- Uploads are validated by size and by detected MIME type (not by extension).

---

## Cross-Plugin References

Plugins reference other plugins' objects by ID only (e.g. an assignment stores a part ID).

Deleting a referenced object must not leave dangling references. The owning plugin asks before
deleting, through a filter that consumers hook into, so that the owner does not depend on its
consumers:

```php
// orchestra-library, before deleting a piece
$blockers = apply_filters('orchestra_library_piece_delete_blockers', [], $pieceId);
if ($blockers !== []) {
    // refuse and show $blockers, e.g. "Used in project Spring Concert 2027"
}

// orchestra-projects
add_filter('orchestra_library_piece_delete_blockers', function (array $blockers, int $pieceId): array {
    // add a message for every project whose program contains the piece
    return $blockers;
}, 10, 2);
```

orchestra-members asks the same way before an organizer deletes a member
(`orchestra_members_member_delete_blockers`, since 0.24): blockers there mean the member has
history, which only an administrator may anonymize by deleting the account.

---

## Personal Data

What is stored, why, for how long and who sees it is documented in [gdpr.md](gdpr.md), the
central data protection document of the suite. In short:

- When a member is set to inactive or loses the Orchestra role, orchestra-members deletes the
  sensitive profile meta (the values of all profile fields, e.g. financial support and dietary
  restrictions).
- Every plugin that stores personal data registers a personal data exporter and eraser
  (`wp_privacy_personal_data_exporters`, `wp_privacy_personal_data_erasers`) and a privacy policy
  text. Records needed for history (participation, assignments) are kept by the eraser and
  anonymized when the account is deleted; everything else is erased.
- On `deleted_user`, every plugin removes or anonymizes its references to the user, including
  "who did it" columns and the author of pieces and projects.
- The email log keeps the message text and attachments only until the email has been sent and
  never stores recipient addresses; single recipients are kept as a user ID, not by name. The queue
  holds user IDs until delivery. Log entries are deleted after 12 months.

---

## Schema Management

- Each plugin creates its tables with `dbDelta()` and stores a schema version in an option
  (`orchestra_{plugin}_schema_version`). On every request it compares that option with the code's
  version and migrates if needed. Activation hooks do not run on updates, so they are not enough.
- `uninstall.php` drops the plugin's tables, post types' posts, meta and options.
  Deactivation never deletes data.
