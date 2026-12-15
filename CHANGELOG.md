# Changelog
This file hosts the complete changelog of this plugin.

## 1.7.32
* **SECURITY**: Fixed a stored cross-site scripting issue (CWE-79): users allowed to write posts (Contributor and above) could inject HTML/JavaScript through the `id` attribute of the `[multi-step-form]` shortcode or the form block. The form ID must now be a positive whole number, and IDs written into the form markup are escaped.

## 1.7.31
* **SECURITY**: Temporary file uploads can only be attached to a submission or deleted by the visitor who uploaded them (CWE-639). Previously, anyone who guessed the file name of another visitor's not-yet-submitted upload could have it deleted and attached to their own submission. Each upload is now stored under a random, unguessable token that is only returned to the uploader.
* Uploaded files are no longer deleted when sending the submission mail fails, so the form can be submitted again.
* Fixed removing an uploaded file when the visitor replaces it or leaves the form.

## 1.7.30
* Fixed the JSON import losing field information: all options of radio/checkbox blocks were imported empty, paragraph text lost line breaks and formatting. The import now uses the same block-type specific sanitization as the form builder. The 5-step limit of the free version is now applied correctly on import.
* Paragraph blocks keep bold text, links and line breaks when a form is saved (sanitized with wp_kses).

## 1.7.29
* Fixed PHP 8.2+ deprecation notices "Creation of dynamic property Mondula_Form_Wizard::$admin/$shortcode is deprecated". Both properties are now declared on the class. On servers with `display_errors` enabled the notices were emitted into page output and could break the frontend and the Elementor editor.

## 1.7.28
* **SECURITY**: Hardened the unauthenticated file upload handler (CWE-862). Uploads are now restricted to a safe file-type whitelist and limited in size and number of files per request to prevent file-hosting abuse and resource exhaustion.

## 1.7.27
* tested up to bumped to 6.8.3

## 1.7.26
* **SECURITY**: Enhanced file upload validation for improved security
* Improved file type checking for JSON imports
* Added content validation for uploaded files
* Enhanced JSON structure validation
* Better error handling and file cleanup
* Maintained full JSON import functionality

## 1.7.25
* improved

## 1.7.24
* added bold and link functionality to the paragraph block

## 1.7.23
* fixed a security issue for file upload

## 1.7.22
* fixed a security issue for file upload

## 1.7.21
* fixed a bug and tested up to bumped to 6.6.1

## 1.7.20
* added more translation

## 1.7.19
* bugfix

## 1.7.18
* security patch

## 1.7.17
* json form sanitization

## 1.7.16
* fixed a problem with the recaptcha form

## 1.7.15
* frontend step title bug fix

## 1.7.14
* removed option to add HTML to Paragraph block

## 1.7.13
* added nonce checks to msf form admin delete and duplicate

## 1.7.12
* fixed the vulnerable to Cross Site Request Forgery (CSRF) 

## 1.7.11
* tested up to bumped to 6.3.1
* fixed a bug with the select block

## 1.7.10
* Accessibility improvements

## 1.7.9
* tested up to bumped to 6.1.1

## 1.7.8
* Fixed some bugs

## 1.7.7
* Improved sanitization

## 1.7.6
* tested up to bumped to 6.0

## 1.7.5
* New EMail Block Option: Confirmation
* tested up bumped to 5.8

## 1.7.3
* tested up to bumped to 5.7

## 1.7.2
* More small improvements

## 1.7.1
* Small improvements

## 1.7.0
* Per form settings for email copy to user
* Added variable get parameter field
* String replacements for email subject and headline
* Internal code structure changes

## 1.6.1
* Better Troubleshooting page
* Save a form using Ctrl-S/Command-S
* Replaced reCAPTCHA v3 with v2 because v3 caused too many problems
* Default E-Mail Bugfix
* Section Name Bugfix

## 1.6.0
* New Troubleshooting page allows faster debugging and better support
* Confirmation dialog before form deletion
* Fixed bug with additional email headers
* Display max. filesize for upload fields

## 1.5.6
* User copy bugfix

## 1.5.5
* Small changes
* Wordpress 5.4 compatibility tested

## 1.5.4
* Bugfix: wp_register_ error message

## 1.5.3
* Custom Reply-To email from input
* JSON Quote Bugfix
* Removed limitation on element count
* Better code quality
* Higher compatibility with caching plugins
* Gutenberg Bugfix
* Select Bugfix
* Upgraded vendor scripts

## 1.5.2
* JS Media Bugfix

## 1.5.1
* New, more stable core
* More translations
* Media block
* Embed shortcode in paragraph
* Form upload bugfix

## 1.4.1
* Captcha Bugfix

## 1.4.0
* Gutenberg support
* reCAPTCHA v3 support
* JavaScript Bugfixes
* Code cleanup

## 1.3.3
* HTML email header span changed
* Bugfix: Backend i-icons were misplaced
* CSS Chrome icon fix
* Datepicker year range resized
* Removed need for Google Fonts

## 1.3.2
* Sanitazation changed: Restricted HTML in paragraphs and radio buttons
* JavaScript gets only loaded on pages using the form
* Custom HTML ids for the most input fields

## 1.3.1
* Bugfix: email validation on android
* Bugfix: linebreaks in emails
* Other small changes

## 1.3.0
* Added numeric input field
* Many small bugfixes

## 1.2.9
* Small fixes

## 1.2.8
* Fix style issues

## 1.2.7
* Bundle external assets

## 1.2.6
* Fix a security issue

## 1.2.5
* Fix date format not saving as specified
* Choose month/year with dropdown menus in datepicker

## 1.2.4
* Custom Email Headers (Reply-To, BCC...)
* Relevant error message for invalid Email
* Small Bugfixes

## 1.2.3
* Upload multiple files with a single form element

## 1.2.2
* Conditional Field fix

## 1.2.1
* Multi Step Form Plus compatibility
* Bugfixes

## 1.2.0
* Import & Export Forms as JSON
* CSS fix: input icons
* preparing for PLUS
* settings menu has moved to MSF-menu
* ISO date format by default

## 1.1.8
* Datepicker Hotfix

## 1.1.7
* Implemented Action Hooks
* Select/Dropdown required works now
* Allow custom date format
* Bugfixes

## 1.1.6
* Duplicating forms and steps feature
* Compatibility improvements

## 1.1.5
* Prepared the plugin for translation
* Fixed form rendering position
* New, less generic shortcode
* Fixed bug where summary was disappearing

## 1.1.4
* Warning Message on exiting page only showing if a file was uploaded
* Layout Clearfix added

## 1.1.3
* Critical Bugfix

## 1.1.1
* Minor CSS fixes

## 1.1.0
* Dynamic File Upload
* Extended E-Mail Settings
* Bugfixes

## 1.0.8
* Breakpoint transitions now fluid

## 1.0.7
* Adjust font sizes
* Display progress bar differently when there is less space

## 1.0.6
* fixed progress-bar style importance
* you can now choose to send a cc mail to the user (optional)

## 1.0.5
* redirect to a custom URL after submit (optional)
* search functionality in select boxes (optional)
* backend side menu is sticky now

## 1.0.4
* Make plugin multisite compatible

## 1.0.3
* Step title rendering bugfix

## 1.0.2
* WordPress 4.7 compatibility
* E-mail validation bugfix

## 1.0.1
* Modify default colors
* Change wording in settings

## 1.0.0
* Initial release
