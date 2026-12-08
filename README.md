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
plugin ID are written in lower case: 'declarationofmembership'. Admidio does not rename the old folder.

1. Make a backup of the database and of the folder adm_my_files.
2. Update Admidio to version 6. The update moves the old plugin folder to plugins/DeclarationOfMembership.
   Settings, menu item and registrations are kept.
3. In the plugin manager the old plugin 'DeclarationOfMembership' is listed under 'Incompatible plugins'
   because it has no plugin.json. Remove it with the trash icon ('Remove plugin'). The confirmation says
   that all data of the plugin are deleted, but only the old files are removed: settings, menu item and
   registrations are kept.
4. Upload the zip file of version 4.0 (folder 'declarationofmembership'). The plugin is installed and
   enabled.

The settings of version 3.x are taken over, and the existing menu item now points to the new folder
(position and visibility stay unchanged). The file system/install.php is no longer needed.

If the old plugin is removed only after version 4.0 was uploaded, Admidio disables version 4.0
at the same time. Enable it again in the plugin manager; nothing else is lost.

### Application procedure (optional)

Without the application procedure every declaration is saved as a registration of Admidio, as before.
With the application procedure (Settings > Extensions > ONLINE - Declaration of Membership > Application procedure)
the applicant is saved as a contact without login in an applicant role. Optionally the applicant has to confirm
the e-mail address first (double opt-in). Authorized roles accept or refuse the applicants in the list of applications;
accepted applicants become members of the selected member role.

### Uninstallation

Remove the plugin in the plugin manager. All settings of the plugin and unconfirmed applications are deleted;
registrations and members that were already saved are kept. The folder adm_my_files/declarationofmembership
is deleted as well. To keep the data, disable the plugin instead of removing it.
