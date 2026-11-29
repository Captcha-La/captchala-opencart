<?php
/**
 * CaptchaLa CAPTCHA — OpenCart catalog language strings (en-gb).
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

// Visible string under the widget.
$_['text_powered_by']           = 'Protected by CaptchaLa';

// Errors surfaced into the host form's error stack — keys aligned with
// plugins/shared/i18n-source/en.json `errors.*`.
$_['error_empty']               = 'Please complete the CAPTCHA verification.';
$_['error_validate_failed']     = 'CAPTCHA verification did not pass. Please try again.';
$_['error_token_expired']       = 'CAPTCHA token expired. Please refresh and try again.';
$_['error_token_consumed']      = 'CAPTCHA token already used. Please refresh and try again.';
$_['error_service_unavailable'] = 'CAPTCHA service is temporarily unavailable. Please try again shortly.';
$_['error_rate_limit']          = 'Too many CAPTCHA attempts. Please wait a moment.';
$_['error_config_missing']      = 'CAPTCHA is not configured for this site. Contact the site owner.';
