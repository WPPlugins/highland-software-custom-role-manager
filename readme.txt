=== Highland Software Custom Role Manager ===
Contributors: jgrodgers
Tags: user roles, role manager, capabilities, permissions, user management
Requires at least: 5.4
Tested up to: 7.1
Stable tag: 1.0.7
Requires PHP: 7.2
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Manage multiple user roles, create custom roles, and control capabilities with an intuitive role builder.

== Description ==

Highland Software Custom Roles Manager extends WordPress role management by allowing administrators to create custom roles, assign multiple roles to users, and manage capabilities through an intuitive interface.

This plugin follows WordPress best practices for role and capability management, including strict server-side validation and protection against unsafe capability assignment.

Version 1.0.3 improves role loading, synchronization, and compatibility with third-party plugins by automatically detecting and rendering dynamically registered WordPress roles.

The plugin now correctly displays existing user roles and automatically detects roles created by third-party plugins such as WooCommerce, LMS platforms, membership systems, CRM integrations, and other custom role providers — without requiring administrators to resave settings.

== Features ==

* Create and manage unlimited custom roles
* Assign multiple roles to a single user
* Automatic detection of third-party and plugin-created roles
* Existing user roles automatically displayed and synchronized
* Group roles for better organization
* Drag-and-drop role ordering
* Capability management with toggle interface
* Role and capability change logging (audit trail)
* Protection against unsafe capability assignment
* Replace the default role dropdown with a checkbox-based interface
* Support for WordPress core roles and custom plugin roles
* Automatic synchronization with newly registered WordPress roles

== Installation ==

1. Upload the plugin folder to `/wp-content/plugins/`
2. Activate the plugin through the 'Plugins' menu in WordPress
3. Navigate to "HS Roles" in the admin menu
4. Configure roles and capabilities

== Frequently Asked Questions ==

= Can users have multiple roles? =
Yes, users can be assigned multiple roles using a checkbox interface.

= Are default roles modified? =
No. Default WordPress roles are protected and cannot be modified.

= Is the administrator role protected? =
Yes, sensitive capabilities such as `manage_options` are restricted.

= Will this plugin affect existing users? =
No. Existing users retain their roles unless explicitly changed.

= Does the plugin support WooCommerce or other plugin roles? =
Yes. The plugin automatically detects and renders roles registered by third-party plugins, including WooCommerce, LMS systems, membership plugins, CRM integrations, and other custom role providers.

= Do administrators need to resave settings when new roles are added? =
No. Newly registered WordPress roles are automatically detected and displayed in the user role interface.

= What does the logging system track? =
The plugin logs role and capability changes, including who made the change and when it occurred.

== Screenshots ==

1. Role builder interface
2. Capability management UI
3. User role assignment interface
4. Grouped roles display

== Changelog ==

= 1.0.7 = 
* Fixed: Corrected the client-side validation result where roles added with add_role were treated as duplicates


= 1.0.6 =
* Fixed: Corrected the client-side validation result so non-empty role configurations can be saved.
* Fixed: Save controls now reliably return to an enabled "Save" state after successful or failed requests.
* Fixed: Persisted the "Preserve custom roles on uninstall" setting through the role save workflow.
* Improved: Added server-side validation for required role names, valid slugs, duplicate names, duplicate slugs, and role row types.
* Improved: Prevented custom role saves from overwriting roles owned by WordPress core or third-party plugins.
* Improved: Save operations now return structured results and restore the previous configuration when synchronization fails.
* Added: Destructive saves require confirmation and create recoverable role/user assignment snapshots.
* Added: Added an "Undo last destructive save" action for restoring the most recent snapshot.
* Improved: Role builder lists are now scrollable within the content area, with automatic scrolling to newly added roles.
* Improved: Added asset versioning updates so browsers load patched JavaScript and CSS files.

= 1.0.5 =
* New: Added immutable internal Role IDs to improve role tracking and prevent accidental role replacement.
* New: Automatic migration for existing installations to assign Role IDs to previously created custom roles.
* New: Added server-side protection to prevent changing the slug of roles that have assigned users.
* New: Added server-side validation to prevent duplicate custom role slugs from being saved.
* New: Introduced a dedicated plugin management capability (hscrm_manage_roles) for improved security and future extensibility.
* New: Added automatic capability migration for existing administrators during plugin upgrades.
* Improved: Centralized permission checks across the plugin using a single management capability.
* Improved: Enhanced validation of role identifiers to prevent spoofed or invalid role IDs during save operations.
* Improved: Strengthened capability synchronization to prevent restricted capabilities from being assigned programmatically.
* Improved: Improved duplicate role name and slug validation within the role builder.
* Improved: Added additional protection against accidental overwriting of existing custom roles.
* Improved: Improved backwards compatibility when loading roles created with previous plugin versions.
* Improved: Reduced unnecessary "Unsaved Changes" warnings after initial page load.
* Fixed: Corrected duplicate validation messages when entering duplicate role slugs.
* Fixed: Corrected several text domain inconsistencies for improved translation compatibility.
* Fixed: Various code quality, security, and stability improvements.

= 1.0.4 =
* Added automatic detection and rendering of third-party plugin roles
* Fixed issue where existing custom roles were not displayed until settings were saved
* Fixed issue where existing user roles did not display correctly on profile pages
* Added capability search for faster capability management
* Added automatic capability panel expansion when search receives focus
* Improved capability grid layout and wrapping for long capability names
* Added role usage counters showing number of assigned users
* Prevented deletion of roles currently assigned to existing users
* Added protection for restricted manage_options capability
* Improved overall role synchronization and admin UI performance
* General security, validation, and code quality improvements

= 1.0.3 =
* Fix: Existing user roles now correctly render on profile and edit screens.
* Fix: Third-party plugin roles now automatically appear without requiring admin resave.
* Improvement: Enhanced role synchronization to dynamically merge stored configuration with live WordPress roles.
* Improvement: Improved compatibility with WooCommerce, LMS, membership, and other custom role providers.
* Improvement: WordPress core roles are now prioritized at the top of the role assignment interface.
* Improvement: Preserved grouping, separators, and custom ordering while supporting dynamic role discovery.
* Improvement: Improved role rendering reliability for both existing and newly registered roles.

= 1.0.2 =
* Feature: Added logging system for role and capability changes (audit trail).
* Improvement: Logs include user, action, and context for better traceability.
* Fix: Resolved issue where existing custom roles were not displayed on load.
* Improvement: Enhanced role synchronization to correctly merge stored configuration with WordPress roles.

= 1.0.1 =
* Security: Fixed a privilege escalation vulnerability in role assignment logic.
* Security: Enforced strict server-side capability checks for role modifications.
* Security: Prevented assignment of restricted capabilities such as manage_options.
* Security: Hardened AJAX endpoints with capability and nonce validation.
* Hardening: Improved role validation and synchronization logic.
* Hardening: Added rate limiting to AJAX endpoints.
* Props: Thanks to 0xherc1337 and Steven Stern (sterndata) for responsibly reporting the issue.

= 1.0.0 =
* Initial release
* Multi-role assignment
* Role grouping and ordering
* Capability management system

== Upgrade Notice ==

= 1.0.3 =
Improves compatibility with third-party WordPress roles and fixes issues where existing or dynamically registered roles were not properly displayed in user profile screens. Recommended update.

= 1.0.2 =
Adds logging for role and capability changes and fixes an issue where existing custom roles were not displayed. Recommended update.

= 1.0.1 =
Security update: fixes a role management vulnerability. All users are strongly encouraged to update immediately.

= 1.0.0 =
Initial release.
