# TYPO3 extension :: Message board

A simple message board for the frontend users of your website: every logged-in frontend user can publish one message which the other logged-in users can read. Users who want to can be informed by email about new and changed messages.

## Change log

Not every version listed here has been released. Especially during larger restructurings, intermediate steps are listed as versions of their own, so that it stays clear how the finally released state was reached.

* 5.6.1 :: FIX: The scheduler task saves the two selected pages (they were empty after saving).
* 5.6.0 :: UPD: The editor CKEditor 5 is replaced by TinyMCE 8.10.2. Pictures are scaled down in the browser (new setting "Maximum image width", default 1024 pixels) and stored inside the message. Own templates must be adapted.
* 5.6.0 :: CLN: Removed the old CKEditor build and the unused libraries jQuery UI and Inputosaurus.
* 5.6.0 :: ADD: Messages are sanitized on the server when saved and limited to 5 MB.
* 5.5.1 :: DOC: New documentation, unified file headers, license file renamed to LICENSE.txt.
* 5.5.0 :: CLN: **Breaking change:** Removed the upgrade wizard for the old table `tx_messageboard_domain_model_message`. If you still have data in it, update to 4.0.3 and run the wizard first.
* 5.4.2 :: FIX: Revised all English and German labels, added missing ones and removed unused ones (XLIFF 1.2). The default subject of a new scheduler task is German.
* 5.4.1 :: MTN: Removed ext_emconf.php, all metadata is in composer.json.
* 5.4.0 :: UPD: **Breaking change:** The static template is replaced by the site set `cylancer/cy-messageboard`. Activate the set in your site configuration and remove the static template "MessageBoard" from your template records. Own template paths are configured in the site settings. The old TypoScript (including the `lib.parseFunc.allowTags` lines) had been registered with a wrong extension key and is removed.
* 5.3.4 :: FIX: Visible message for visitors who are not logged in; the label of the info mail setting switches the checkbox.
* 5.3.4 :: FIX: Repaired the English HTML info mail and removed empty text blocks from the mails.
* 5.3.4 :: MTN: Cleaned up the templates and the editor script. Own templates should be compared.
* 5.3.3 :: FIX: Saving an unchanged message no longer discards the pending info mail.
* 5.3.2 :: MTN: Dependency injection, removed debug output.
* 5.3.1 :: FIX: Deleting a message needs a form submit (POST), a plain link no longer works.
* 5.3.1 :: FIX: Saving, deleting and the user settings do nothing if no frontend user is logged in.
* 5.3.0 :: UPD: The info mail is created with the TemplatedEmailFactory and respects the e-mail settings of the site.
* 5.2.0 :: CLN: **Breaking change:** Messages no longer support workspaces and translations. Update the database schema.
* 5.2.0 :: UPD: Modernized the TCA of the message records.
* 5.1.0 :: UPD: The scheduler task is registered as a native TCA task type with a page selector and a site selector.
* 5.0.2 :: FIX: Replaced the removed "magic" repository finders (save, remove and scheduler task).
* 5.0.1 :: FIX: Plugin registration and FlexForm adapted to TYPO3 14.3; the message board settings are on the tab "Common settings".
* 5.0.0 :: UPD: **Breaking change:** Migration to TYPO3 14.3, TYPO3 13.4 is no longer supported. Update to 4.0.x first.
* 5.0.0 :: FIX: Corrected the extension key in composer.json (`cy_messageboard`).
* 5.0.0 :: CLN: Removed the empty ext_tables.php.

<details>
<summary>Older versions (before 5.0.0)</summary>

* 4.0.3 :: CLN : Cleaning the TCA configuration and fe users integration.
* 4.0.3 :: FIX : Clean TCA and update the message icon.
* 4.0.2 :: FIX : Background task uses the wrong table name.
* 4.0.1 :: FIX : upgrade wizard
* 4.0.0 :: Update to TYPO3 13.4
* 3.0.1 :: Fix missing flush the changes.
* 3.0.0 :: Update to TYPO3 12.4
* 2.1.0 :: Add a expiry date / Update the UI.
* 2.0.1 :: Fix the contact link.
* 2.0.0 :: Fix the plugin registration/configuration.

</details>

## Requirements

- TYPO3 14.3
- PHP 8.2 or newer
- The templates use Bootstrap CSS classes (for example from `bk2k/bootstrap-package`). Without Bootstrap everything works, but looks plain.
- A working mail configuration, if the info mails are used.

## Limitations

- The message board and the user settings are only usable for logged-in frontend users.
- Each frontend user has **one** message in the whole installation, even if you use several message boards.
- Messages cannot be translated and cannot be edited in workspaces.
- Messages are read-only in the TYPO3 backend.

## Installation

1. Install the extension with Composer or place it in `typo3conf/ext/cy_messageboard` and activate it.
2. Update the database schema (Admin Tools > Maintenance > Analyze Database Structure).
3. Flush all caches.

### Activate the site set

Add the set `cylancer/cy-messageboard` ("Message board") to your site configuration (Site Management > Sites).

If you update from 4.x: remove the static template "MessageBoard" from your template records.

### Mail sender

The info mails are sent with the default sender address of your installation (`$GLOBALS['TYPO3_CONF_VARS']['MAIL']['defaultMailFromAddress']`). Ask your hoster which address you may use, so that the mails are not classified as spam.

## Configuration

### Users and folders

- Create a folder for the messages.
- The info mails only reach frontend users who are stored in folders marked "Contains plugin: Website users" (page properties, tab "Behaviour").
- Each frontend user can switch the info mail on or off with the user settings plugin. It is switched on by default.

### Scheduler task

Without the task there are no info mails and expired messages are not deleted. Create a task of the type "Message board: notification" (Administration > Scheduler):

| Field | Meaning |
| --- | --- |
| Storage folder of the messages | The folder which the message board plugin uses |
| Page with the message board | Target of the link in the info mail |
| Validity of messages without expiry date (days) | Only used for messages which have no expiry date |
| Sender name | Empty: the default sender name of the installation |
| Email subject | Subject of the info mail |
| Site | Site used to build the link in the info mail |

Each run sends at most one info mail per user, even if several messages have changed.

## Add the plugins to your website

| Plugin | Purpose |
| --- | --- |
| Message board | Shows all messages and lets the user write, change and delete the own message |
| Message board: user settings | Switches the info mail on or off |

### Plugin settings (message board)

Tab "Common settings":

| Setting | Meaning |
| --- | --- |
| Link to the user list | Optional. The author name links to this page, with the anchor `#name_<username>` |
| Display period (days) | How long a message is kept after the last change (default: 30) |
| Maximum image width (pixels) | Wider pictures are scaled down when they are inserted (default: 1024) |
| Record storage page | The folder for the messages |

### Own templates

Set the paths of your own templates, partials and layouts in the site settings (category "Message board"). The mail templates can be overridden with the e-mail template paths of your installation or site.

## Using

### Message board

- Write your text and press "Save".
- To change your message, edit the text and press "Update". Saving an empty text deletes the message.
- "Remove" deletes your message.
- Pictures: use the image button, or paste or drag an image file into the editor. JPEG, PNG, GIF and WebP are possible; animated pictures lose their animation.

### Editor and pictures

The editor is TinyMCE (self-hosted, GPL v2 or later, see `Resources/Public/JavaScript/tinymce/VERSION.txt`). Pictures are part of the message text, so they are removed together with the message. Metadata such as the position of a photo is removed. A message including its pictures may have up to 5 MB.

### User settings

Tick the checkbox to be informed by email about new and changed messages, then press "Save".

## Known issues

- A message which is too large is not saved, and the text which was just entered is lost.
- The width is only limited when a picture is inserted. Pictures of older messages keep their size.
- The message text is sent as HTML. A web application firewall of your hoster may block such requests. If saving fails with an error page of the web server, ask your hoster for an exception and give them the rule ID from your own log.
