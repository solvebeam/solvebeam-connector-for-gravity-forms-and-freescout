=== SolveBeam FreeScout Add-On for Gravity Forms ===
Contributors: solvebeam, remcotolsma
Tags: gravity forms, freescout, helpdesk, support, tickets
Requires at least: 6.8
Tested up to: 7.1
Requires PHP: 8.3
Stable tag: 1.0.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Send Gravity Forms entries to FreeScout as conversations, with links back and forth between the entry and the conversation.

== Description ==

This Gravity Forms add-on creates a FreeScout conversation for each form entry, through the FreeScout API instead of email.

* Choose the mailbox, type, status, assignee and tags per feed.
* Map form fields to the FreeScout customer: email, first name, last name and phone.
* Write the subject and message with Gravity Forms merge tags, `{all_fields}` by default.
* The entry gets a note and a meta box with a link to the FreeScout conversation.
* The conversation gets an internal note with a link back to the Gravity Forms entry.
* Send an entry to FreeScout again from the entry detail page.
* Supports conditional logic and delayed payment processing.

The FreeScout API requires the [API & Webhooks module](https://freescout.net/module/api-webhooks/).

== Installation ==

1. Upload the plugin folder to `/wp-content/plugins/` and activate the plugin.
2. In FreeScout, create an API key under Manage » API & Webhooks.
3. In WordPress, go to Forms » Settings » FreeScout and enter the FreeScout URL and API key. Save, then choose the user that adds the internal notes.
4. Go to the settings of a form, open FreeScout and add a feed.

== Screenshots ==

1. The entry links to the FreeScout conversation, and can be sent again.
2. Choose the mailbox, type, status, assignee and tags per feed.
3. Map form fields to the FreeScout customer and write the message.
4. Show the FreeScout conversation in the entry list.
5. Connect to FreeScout with the URL and an API key.

== Changelog ==

= 1.0.0 =
* Initial release.
