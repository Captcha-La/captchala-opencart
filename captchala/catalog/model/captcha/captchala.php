<?php
/**
 * CaptchaLa CAPTCHA — OpenCart catalog (storefront) model.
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

declare(strict_types=1);

namespace Opencart\Catalog\Model\Extension\Captchala\Captcha;

use Captchala\Client;
use Captchala\Cms\Action;
use Captchala\Cms\Errors;
use Captchala\OpenCart\Bootstrap;

/**
 * Issue / validate helpers for themes and third-party form modules:
 *   $this->load->model('extension/captchala/captcha/captchala');
 *   $sct = $this->model_extension_captchala_captcha_captchala->issue('contact_form');
 *   $res = $this->model_extension_captchala_captcha_captchala->validate($ptToken);
 */
class Captchala extends \Opencart\System\Engine\Model
{
    public function __construct($registry)
    {
        parent::__construct($registry);
        require_once DIR_EXTENSION . 'captchala/system/library/captchala/Bootstrap.php';
        Bootstrap::init();
    }

    public function issue(string $action): ?string
    {
        if (!Action::isValid($action)) {
            return null;
        }
        $client = $this->client();
        if ($client === null) {
            return null;
        }
        $issue = $client->issueServerToken($action, null, 900, null, null);
        return $issue->isOk() ? $issue->getToken() : null;
    }

    /**
     * @return array{valid:bool,error:?string,message:?string}
     */
    public function validate(string $token): array
    {
        $client = $this->client();
        if ($client === null) {
            return ['valid' => false, 'error' => 'config_missing', 'message' => Errors::standardize('invalid_app_key')];
        }
        $result = $client->validate($token, false, null);
        if ($result->isValid()) {
            return ['valid' => true, 'error' => null, 'message' => null];
        }
        $error = $result->getError();
        return ['valid' => false, 'error' => $error, 'message' => Errors::standardize($error)];
    }

    private function client(): ?Client
    {
        $appKey    = trim((string)$this->config->get('captcha_captchala_app_key'));
        $appSecret = trim((string)$this->config->get('captcha_captchala_app_secret'));
        if ($appKey === '' || $appSecret === '' || !Bootstrap::ready()) {
            return null;
        }
        return new Client($appKey, $appSecret);
    }
}
