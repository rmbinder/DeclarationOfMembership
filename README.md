<picture>
  <source media="(prefers-color-scheme: dark)" srcset="docs/images/banner-en-dark.webp">
  <source media="(prefers-color-scheme: light)" srcset="docs/images/banner-en-light.webp">
  <img src="docs/images/banner-en-light.webp" alt="DeclarationOfMembership: Admidio plugin for online membership applications (online application, review and approval, member integration)" width="100%">
</picture>

# Declaration of membership for Admidio (declarationofmembership)

🇬🇧 **English** · 🇩🇪 [Deutsch](README.de.md)

[![Admidio 6](https://img.shields.io/badge/Admidio-6.x-0c3550)](https://www.admidio.org)
[![PHP 8.2+](https://img.shields.io/badge/PHP-8.2%2B-777bb4)](https://www.php.net)
[![License: GPL-2.0-only](https://img.shields.io/badge/License-GPL--2.0--only-blue)](LICENSE)
[![Release](https://img.shields.io/github/v/release/rmbinder/DeclarationOfMembership)](https://github.com/rmbinder/DeclarationOfMembership/releases)

An online declaration of membership for [Admidio](https://www.admidio.org): applicants fill in the form and their data is stored
in Admidio as a registration or an application. With the optional application procedure, approvers accept or refuse the
applications, paper applications can be entered as well, and an archive with deletion periods and a deletion log supports
data protection.

- Version 4.0.0-beta.3, plugin ID `declarationofmembership`
- Repository: <https://github.com/rmbinder/DeclarationOfMembership>
- Downloads: <https://github.com/rmbinder/DeclarationOfMembership/releases>
- License: GPL-2.0-only

Detailed documentation: [Documentation](docs/documentation-en.pdf) (English, PDF) · [Dokumentation](docs/documentation-de.pdf) (German, PDF)

## Contents

1. [Requirements](#requirements)
2. [Installation](#installation)
3. [Update from version 3.x](#update-from-version-3x)
4. [Settings](#settings)
5. [Application procedure (optional)](#application-procedure-optional)
6. [Approvers, paper applications and archive](#approvers-paper-applications-and-archive)
7. [Deletion log and data protection role](#deletion-log-and-data-protection-role)
8. [Maintenance job (cron)](#maintenance-job-cron)
9. [Web server: protect the documents folder](#web-server-protect-the-documents-folder)
10. [Spam protection](#spam-protection)
11. [Menu item](#menu-item)
12. [Uninstallation](#uninstallation)

## Requirements

Version 4.0 requires Admidio 6.0 or newer and PHP 8.2 or newer. For Admidio 5 use version 3.0.2.

## Installation

1. Open Administration > Plugin manager and upload the zip file of the plugin.
   (Alternatively copy the folder 'declarationofmembership' into the folder 'plugins' of Admidio.)
2. Install the plugin in the plugin manager. A menu item is created under 'Extensions'.
3. The settings can be found under Settings > Extensions > ONLINE - Declaration of Membership.

## Update from version 3.x

Version 3.x was installed in the folder 'DeclarationOfMembership'. From version 4.0 on the folder and the
plugin ID are written in lower case: 'declarationofmembership'.

1. Make a backup of the database and of the folder adm_my_files.
2. Update Admidio to version 6. Settings, menu item and registrations are kept.
3. Upload the zip file of version 4.0 (folder 'declarationofmembership') in the plugin manager.
   The plugin is installed and enabled.
4. Depending on the system, the old folder 'DeclarationOfMembership' is renamed to 'declarationofmembership'
   or it stays in place. If the plugin manager still lists the old plugin 'DeclarationOfMembership'
   (e.g. under 'Incompatible plugins', because it has no plugin.json), remove it with the trash icon
   ('Remove plugin'). The confirmation says that all data of the plugin are deleted, but only the old
   files are removed: settings, menu item and registrations are kept.

The settings of version 3.x are taken over, and the existing menu item now points to the new folder
(position and visibility stay unchanged). The file system/install.php is no longer needed.

If the old plugin is removed only after version 4.0 was uploaded, Admidio may disable version 4.0
at the same time. Enable it again in the plugin manager; nothing else is lost.

## Settings

Settings → Extensions → ONLINE - Declaration of Membership groups the cards by purpose:

1. **Form and fields:** *Display fields*, *Mandatory fields and info texts*, *Form options* (kiosk mode, automatic
   login name, spam protection) and *Auto-reply mail*.
2. **Application procedure:** the card *Application procedure* (on/off, opt-in, refusing, login data, board
   resolution, texts) and the organization for applications of visitors.
3. **Roles and permissions:** all role selections in one card: role for applicants and role on acceptance, approvers
   (list of applications), data protection (deletion log), access to the settings, and the visibility of the menu
   entry. Approvers, data protection and settings can only be changed by administrators.
4. **Paper applications, deletion periods and log.**

The plugin does not create roles itself. Next to every role selection the links *Manage roles* (Groups & roles of
Admidio) and *Create new role* are shown to users who may manage roles; after saving a new role Admidio returns to the
settings, where the role can be selected. Settings not saved before are lost. The role for applicants needs these
switches under Groups & roles → Edit role:

- *Default role assignment on registration*: off (Admidio needs it on at least one other role, e.g. the member role)
- no rights ticked under *Permissions*
- *View role memberships* and *View profiles of role members*: *Nobody* or *Leaders*, so applicants cannot see each other
- no members added by hand; the plugin assigns the applicants

## Application procedure (optional)

Without the application procedure every declaration is saved as a registration of Admidio, as before.
With the application procedure (Settings > Extensions > ONLINE - Declaration of Membership > Application procedure;
select the roles first under *Roles and permissions*) the applicant is saved as a contact without login in an applicant role. Optionally the applicant has to confirm
the e-mail address first (double opt-in). Authorized roles accept or refuse the applicants in the list of applications;
accepted applicants become members of the selected member role.

## Approvers, paper applications and archive

Logged-in users with access to the list of applications (approvers) land on the list of applications when they open
the menu entry; visitors see the form. In the list approvers can:

- enter a signed paper application (*Enter paper application*). It counts as confirmed right away: no confirmation
  mail, no automatic reply mail. The date of signature and the approver who entered it are stored. Optionally the
  scanned application can be uploaded as PDF, JPG or PNG (default up to 5 MB, never more than `upload_max_filesize`
  and `post_max_size` of the server). The file type is checked by its content.
- view the document (*View document*). Only approvers can open it; the file is delivered by a script that checks
  the rights.
- look at the tabs *Accepted* and *Refused* (archive).

With the option *Admission by board resolution* (card *Application procedure*, off by default) the date of the board
resolution is asked for when an application (online or on paper) is accepted. It is preset to today, can be changed,
must not be in the future and is shown in the tab *Accepted*. When the option is off, nothing of it is shown.

The deletion periods are set centrally under *Paper applications, deletion periods and log*: accepted applications
3 years after the membership in the member role ended, refused or deleted applications 3 months after the decision
(defaults; the club sets its own periods). An automatic clean-up deletes the archive entry and the document, never
the contact. Each application gets an entry in the table adm_plugin_pdm_records (status, names, paper details,
reference to the document; no form data).

The clean-up runs once a day with the first page call, whenever the list of applications is opened and, if set up,
with the maintenance jobs of Admidio (see below). Expired unconfirmed applications are deleted at the same time.

## Deletion log and data protection role

Every deletion of application data is written to the deletion log (table adm_plugin_pdm_deletion_log): automatic
deletions after the deletion period, expired confirmation links, deleted contacts and manual deletions (deleting an
unconfirmed application, refusing with *Delete refused applicants*). An entry holds the time, the running number of
the application, status, month of receipt and decision, reason, period, paper application yes/no, document deleted
yes/no and the trigger (manual, daily, list of applications, maintenance job). It holds **no names, e-mail addresses
or other form data** of the applicants and no name of the user who deleted. Entries are deleted after their own
period (*Keep deletion log*, default 3 years, card *Paper applications, deletion periods and log*).

The log is opened with the link in that card or with *Deletion log* in the list of applications, and can be exported
as CSV (UTF-8, separator `;`, opens in Excel and LibreOffice).

For data protection officers without administrator rights select their role under *Data protection (deletion log)*
in the card *Roles and permissions* (Settings → Extensions → ONLINE - Declaration of Membership). Members of these roles see the menu
entry when logged in and land directly on the deletion log. They may only read and export the log: the list of
applications, the archive, the documents, paper applications and the settings stay closed to them, which is checked
on the server for every page. Administrators always have access.

## Maintenance job (cron)

The plugin registers the job `declarationofmembership:cleanup` for the maintenance jobs of Admidio 6. It runs the
clean-up described above independent of visitors. Set up a cron job on the server, for example hourly:

```
0 * * * * cd /path/to/admidio && php admidio --as=<admin login> maintenance:run
```

`maintenance:run` works per organization; with several organizations add one line per organization with
`--organization=<shortname>`. To run only this job use `--job=declarationofmembership:cleanup`. Without a cron job
the clean-up keeps running with the daily page call and when the list of applications is opened.

## Web server: protect the documents folder

The uploaded documents are stored in `adm_my_files/declarationofmembership/documents/` with random names and no
file extension. Under **Apache** the bundled `.htaccess` blocks direct access (`AllowOverride` must allow it).
**nginx does not read `.htaccess`**: add a rule to the `server` block of your site, before the PHP `location`:

```nginx
location ^~ /adm_my_files/declarationofmembership/documents/ {
    deny all;
    return 404;
}
```

Then check and reload the configuration: `nginx -t && systemctl reload nginx`. Test it by opening a stored file
directly (`curl -I https://example.org/adm_my_files/declarationofmembership/documents/<file>`); the answer must be
403 or 404. *View document* keeps working because PHP reads the file itself. With Docker or a reverse proxy the rule
belongs to the server that delivers the files.

## Spam protection

The form is protected by an invisible honeypot field, a minimum time for filling in the form and a limit of
5 declarations per sender and 50 declarations in total per hour. In addition either the invisible ALTCHA
(proof of work in the browser, runs on your own server, no cookies, no third parties; default) or the image captcha
of Admidio is used. The ALTCHA libraries are bundled under libs/altcha-php and assets/altcha (MIT license).

## Menu item

By default the rights of the menu administration of Admidio apply. With the option *Show menu entry to:
Visitors who are not logged in and authorized roles* (Settings → Extensions → ONLINE - Declaration of Membership → Roles and permissions)
the menu entry is shown to visitors who are not logged in, to administrators, to the roles with access to the settings
or the list of applications, to the data protection roles (deletion log) and to the roles selected under *Also show menu entry to*. Logged-in members do not see it
then; the link to the form still works for everybody. New installations use this option by default; installations
taken over from version 3.x keep their previous setting.

## Uninstallation

Remove the plugin in the plugin manager. All settings of the plugin, unconfirmed applications, the archive of
applications, the deletion log and all uploaded documents are deleted;
registrations and members that were already saved are kept. The folder adm_my_files/declarationofmembership
is deleted as well. To keep the data, disable the plugin instead of removing it.
