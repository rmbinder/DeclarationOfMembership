# DeclarationOfMembership

'DeclarationOfMembership' is an Admidio plugin. It creates an online membership declaration.

Version 4.0 requires Admidio 6.0 or newer and PHP 8.2 or newer. For Admidio 5 use version 3.0.2.

### Installation

1. Open Administration > Plugin manager and upload the zip file of the plugin.
   (Alternatively copy the folder 'declarationofmembership' into the folder 'plugins' of Admidio.)
2. Install the plugin in the plugin manager. A menu item is created under 'Extensions'.
3. The settings can be found under Settings > Extensions > ONLINE - Declaration of Membership.

### Update from version 3.x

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

### Application procedure (optional)

Without the application procedure every declaration is saved as a registration of Admidio, as before.
With the application procedure (Settings > Extensions > ONLINE - Declaration of Membership > Application procedure)
the applicant is saved as a contact without login in an applicant role. Optionally the applicant has to confirm
the e-mail address first (double opt-in). Authorized roles accept or refuse the applicants in the list of applications;
accepted applicants become members of the selected member role.

### Spam protection

The form is protected by an invisible honeypot field, a minimum time for filling in the form and a limit of
5 declarations per sender and 50 declarations in total per hour. In addition either the invisible ALTCHA
(proof of work in the browser, runs on your own server, no cookies, no third parties; default) or the image captcha
of Admidio is used. The ALTCHA libraries are bundled under libs/altcha-php and assets/altcha (MIT license).

### Menu item

By default the rights of the menu administration of Admidio apply. With the option *Show menu entry to:
Visitors who are not logged in and authorized roles* (Settings → Extensions → ONLINE - Declaration of Membership → Options)
the menu entry is shown to visitors who are not logged in, to administrators, to the roles with access to the settings
or the list of applications and to the roles selected under *Also show menu entry to*. Logged-in members do not see it
then; the link to the form still works for everybody.

### Uninstallation

Remove the plugin in the plugin manager. All settings of the plugin and unconfirmed applications are deleted;
registrations and members that were already saved are kept. The folder adm_my_files/declarationofmembership
is deleted as well. To keep the data, disable the plugin instead of removing it.
