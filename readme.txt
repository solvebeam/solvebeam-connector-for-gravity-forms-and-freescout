=== SolveBeam Connector for Gravity Forms and FreeScout ===
Contributors: solvebeam, remcotolsma
Tags: gravity forms, freescout, helpdesk, support, tickets
Requires at least: 6.8
Tested up to: 7.2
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

The FreeScout API requires the [API & Webhooks module](https://freescout.net/module/api-webhooks/), a paid module for FreeScout that is sold separately. Tags also require the paid [Tags module](https://freescout.net/module/tags/).

== Gravity Forms ==

This plugin is an add-on for [Gravity Forms](https://www.gravityforms.com/) and does nothing without it. Gravity Forms is a premium form plugin for WordPress: you build forms in the WordPress admin, and submissions are stored as entries on your own site.

Gravity Forms is not available on WordPress.org and is not included with this plugin. You need to [buy a license](https://www.gravityforms.com/pricing/) and install it separately, version 2.5 or higher.

This plugin is developed by SolveBeam and is not affiliated with or endorsed by Gravity Forms or FreeScout.

== External services ==

This plugin connects to the API of a [FreeScout](https://freescout.net/) installation, to create helpdesk conversations from Gravity Forms entries. FreeScout is open source, self-hosted help desk software. There is no central FreeScout service: the plugin only connects to the FreeScout URL that you enter under Forms » Settings » FreeScout. Without a URL and API key, it does not connect to any external service.

What is sent, and when:

* **When a form is submitted and a FreeScout feed applies, or when you send an entry again:** the customer fields you mapped (email, and optionally first name, last name and phone), the subject and the message, plus the feed settings such as mailbox, status and assignee. By default the message contains all submitted form fields. You choose what is sent in the feed settings.
* **After the conversation is created, if you entered tags in the feed:** the tags, in a separate request.
* **After the conversation is created, if you chose a user for internal notes:** a note with a link to the entry, the form title, the entry ID and the site name.
* **When you open the FreeScout settings or feeds in the WordPress admin:** requests for the lists of mailboxes and users. No entry data is sent.

Every request contains your FreeScout API key, and WordPress adds its version and the URL of your site.

The data is stored in the FreeScout installation you connect to. The terms and privacy policy of the organization that runs that installation apply. If that is another organization, ask them for these documents. If you run it yourself, your own privacy policy applies; consider mentioning there that form entries are sent to your help desk.

About the FreeScout software and website:

* [FreeScout API documentation](https://api-docs.freescout.net/)
* [FreeScout license (AGPL-3.0)](https://github.com/freescout-help-desk/freescout/blob/dist/LICENSE)
* [FreeScout.net terms of service](https://freescout.net/legal/terms/)
* [FreeScout.net privacy policy](https://freescout.net/legal/privacy/)

== Installation ==

1. Install and activate [Gravity Forms](https://www.gravityforms.com/).
2. Upload the plugin folder to `/wp-content/plugins/` and activate the plugin.
3. In FreeScout, create an API key under Manage » API & Webhooks.
4. In WordPress, go to Forms » Settings » FreeScout and enter the FreeScout URL and API key. Save, then choose the user that adds the internal notes.
5. Go to the settings of a form, open FreeScout and add a feed.

== Screenshots ==

1. The entry links to the FreeScout conversation, and can be sent again.
2. Choose the mailbox, type, status, assignee and tags per feed.
3. Map form fields to the FreeScout customer and write the message.
4. Show the FreeScout conversation in the entry list.
5. Connect to FreeScout with the URL and an API key.

== Changelog ==

= 1.0.0 =
* Initial release.
