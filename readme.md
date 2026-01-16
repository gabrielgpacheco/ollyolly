# Olly Olly Multi-step Form

A custom WordPress plugin that provides a beautiful, responsive multi-step form with modal support. Made by Gabriel Pacheco for a Olly Olly Developer Test.

## Features ✨

- **Multi-step Experience**: 3-step form with progress indicator
- **Modal & Page Support**: Use as embedded form or modal popup
- **AJAX Powered**: Smooth transitions without page reloads
- **Secure**: Nonce protection and data validation
- **Admin Dashboard**: View and manage submissions
- **Email Notifications**: Get notified of new submissions
- **Responsive Design**: Works on all devices
- **Session Management**: Save progress between steps

## Requirements 📋

- WordPress 5.0+
- PHP 7.4+
- MySQL 5.6+

## Installation 🚀

### Option 1: WordPress Admin
1. Download the latest release zip file
2. Go to WordPress Admin → Plugins → Add New
3. Click "Upload Plugin" and select the zip file
4. Click "Install Now" and then "Activate"

### Option 2: Manual Installation
1. Upload the `olly-olly-multistep-form` folder to `/wp-content/plugins/`
2. Activate the plugin through the 'Plugins' menu in WordPress

## Usage 📖

### Shortcodes

**Basic Form (Embedded):**
```php
[olly_olly_form]
[olly_olly_form is_modal="true"]


**Modal Triggers**
**Add to any button or link:**
<button data-modal="olly-form">Open Form</button>
<a href="#olly-form">Open Form</a>

##Admin Settings##
##After activation, you'll find:##

- Olly Olly Form → Dashboard: Overview and statistics

- Olly Olly Form → Submissions: View all form submissions

- Olly Olly Form → Settings: Customize form text and behavior

##Form Customization##
##You can customize:##

- Step titles and subtitles
- Button labels
- Email notifications

##Form colors via CSS##

##Database Structure 🗃️##
##The plugin creates one table:#

- wp_olly_olly_submissions - Stores all form submissions