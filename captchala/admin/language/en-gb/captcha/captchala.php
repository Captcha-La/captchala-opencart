<?php
/**
 * CaptchaLa CAPTCHA — OpenCart admin language strings (en-gb).
 *
 * Copyright (C) 2026 CaptchaLa <supply@captcha.la>
 *
 * This program is free software: you can redistribute it and/or modify
 * it under the terms of the GNU General Public License as published by
 * the Free Software Foundation, either version 3 of the License, or
 * (at your option) any later version.
 *
 * SPDX-License-Identifier: GPL-3.0-or-later
 */

// Heading
$_['heading_title']             = 'CaptchaLa';

// Text
$_['text_extension']            = 'Extensions';
$_['text_home']                 = 'Home';
$_['text_edit']                 = 'Edit CaptchaLa CAPTCHA';
$_['text_save_success']         = 'Settings saved.';
$_['text_test_success']         = 'Connection OK.';
// %s = error code or message returned by the CaptchaLa API.
$_['text_test_failure']         = 'Connection failed: %s';

// Entry — settings.* keys mirrored from plugins/shared/i18n-source/en.json
$_['entry_app_key']             = 'App Key';
$_['entry_app_secret']          = 'App Secret';
$_['entry_product']             = 'Widget mode';
$_['entry_lang']                = 'Language';
$_['entry_status']              = 'Status';
$_['entry_test_connection']     = 'Test connection';

// Help (mirror i18n-source/en.json settings.*.help)
$_['help_app_key']              = 'Find this in your CaptchaLa dashboard. Required.';
$_['help_app_secret']           = 'Server-side only. Never expose to the browser.';
$_['help_product']              = 'popup, float, embed, or bind. Defaults to bind for action buttons.';
$_['help_lang']                 = "BCP-47 tag (e.g. ja, pt-BR) or 'auto' to follow the visitor's browser.";

// Button
$_['button_save']               = 'Save';
$_['button_back']               = 'Back';
$_['button_test_connection']    = 'Test connection';

// Error
$_['error_permission']          = 'Warning: You do not have permission to modify CaptchaLa!';
$_['error_keys_required']       = 'Both App Key and App Secret are required to test the connection.';
$_['error_validate_failed']     = 'CAPTCHA verification did not pass. Please try again.';
$_['error_token_expired']       = 'CAPTCHA token expired. Please refresh and try again.';
$_['error_token_consumed']      = 'CAPTCHA token already used. Please refresh and try again.';
$_['error_service_unavailable'] = 'CAPTCHA service is temporarily unavailable. Please try again shortly.';
$_['error_rate_limit']          = 'Too many CAPTCHA attempts. Please wait a moment.';
$_['error_config_missing']      = 'CAPTCHA is not configured for this site. Contact the site owner.';
