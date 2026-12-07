# DeclarationOfMembership

'DeclarationOfMembership' is an Admidio plugin. It creates an online membership declaration.

Version 4.0 requires Admidio 6.0 or newer and PHP 8.2 or newer. For Admidio 5 use version 3.0.2.

### Installation

1. Open Administration > Plugin manager and upload the zip file of the plugin.
   (Alternatively copy the folder 'DeclarationOfMembership' into the folder 'plugins' of Admidio.)
2. Install the plugin in the plugin manager. A menu item is created under 'Extensions'.
3. The settings can be found under Settings > Extensions > ONLINE - Declaration of Membership.

### Update from version 3.x

After the update to Admidio 6 the old plugin is shown in the plugin manager as not compatible.

1. Upload the zip file of version 4.0 in the plugin manager and select 'Replace installed plugin'.
2. Install the plugin.

The settings of version 3.x are kept, and the existing menu item is taken over
(position and visibility stay unchanged). The file system/install.php is no longer needed.

### Uninstallation

Remove the plugin in the plugin manager. All settings of the plugin are deleted;
registrations and members that were already saved are kept.
