=== Highland Software Custom Role Manager ===
Contributors: jgrodgers
Tags: user roles, role manager, capabilities, permissions, user management
Requires at least: 5.4
Tested up to: 6.9
Stable tag: 1.0.0
Requires PHP: 7.2
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Manage multiple user roles, create custom roles, and control capabilities with an intuitive role builder.

== Description ==

Highland Software Custom Roles Manager extends WordPress role management by allowing administrators to create custom roles, assign multiple roles to users, and manage capabilities through an intuitive interface.

== Features ==

* Create and manage unlimited custom roles
* Assign multiple roles to a single user
* Group roles for better organization
* Drag-and-drop role ordering
* Capability management with toggle interface
* Protection against unsafe capability assignment
* Replace the default role dropdown with a checkbox-based interface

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

== Screenshots ==

1. Role builder interface
2. Capability management UI
3. User role assignment interface
4. Grouped roles display

== Changelog ==

= 1.0.0 =
* Initial release
* Multi-role assignment
* Role grouping and ordering
* Capability management system

== Upgrade Notice ==

= 1.0.0 =
Initial release.