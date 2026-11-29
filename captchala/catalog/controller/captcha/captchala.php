<?php
/**
 * CaptchaLa CAPTCHA — OpenCart catalog (storefront) controller.
 *
 * Copyright (C) 2026 CaptchaLa <supply@captcha.la>
 *
 * This program is free software: you can redistribute it and/or modify
 * it under the terms of the GNU General Public License as published by
 * the Free Software Foundation, either version 3 of the License, or
 * (at your option) any later version.
 *
 * This program is distributed in the hope that it will be useful,
 * but WITHOUT ANY WARRANTY; without even the implied warranty of
 * MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
 * GNU General Public License for more details.
 *
 * You should have received a copy of the GNU General Public License
 * along with this program.  If not, see <https://www.gnu.org/licenses/>.
 *
 * @package    captchala/opencart
 * @license    GPL-3.0-or-later
 * @link       https://captcha.la
 *
 * SPDX-License-Identifier: GPL-3.0-or-later
 */

declare(strict_types=1);

namespace Opencart\Catalog\Controller\Extension\Captchala\Captcha;

use Captchala\Client;
use Captchala\Cms\Action;
use Captchala\Cms\Errors;
use Captchala\Cms\Widget;
use Captchala\OpenCart\Bootstrap;

/**
 * Storefront captcha provider for the OpenCart 4 captcha slot
 * (System -> Settings -> Option -> Captcha). OpenCart calls:
 *
 *   extension/captchala/captcha/captchala           index()    render the widget
 *   extension/captchala/captcha/captchala.validate  validate() check the posted token
 *
 * index() issues a one-time server token for the form's action and renders
 * the widget. validate() checks the posted pass token once and returns ''
 * on success or an error string, which OpenCart shows in the form.
 *
 * token() hands the browser a fresh server token after an AJAX submit that
 * did not leave the page (the pass token of that submit has been used).
 */
class Captchala extends \Opencart\System\Engine\Controller
{
    /** Server token lifetime in seconds. */
    private const TOKEN_TTL = 900;

    public function __construct($registry)
    {
        parent::__construct($registry);
        require_once DIR_EXTENSION . 'captchala/system/library/captchala/Bootstrap.php';
        Bootstrap::init();
    }

    /**
     * Render the widget. OpenCart's captcha slot expects the HTML string.
     */
    public function index(): string
    {
        $this->load->language('extension/captchala/captcha/captchala');

        $client = $this->client();
        if ($client === null) {
            return '';
        }

        $action = self::resolveAction(self::currentRoute($this->request));
        $issue  = $client->issueServerToken($action, null, self::TOKEN_TTL, null, null);
        if (!$issue->isOk()) {
            return '<div class="text-danger mb-3">' . htmlspecialchars($this->language->get('error_service_unavailable'), ENT_QUOTES, 'UTF-8') . '</div>';
        }

        $product = (string)$this->config->get('captcha_captchala_product');
        $lang    = (string)$this->config->get('captcha_captchala_lang');
        $opts    = [];
        if ($product !== '') $opts['product'] = $product;
        if ($lang !== '')    $opts['lang']    = $lang;

        $parts = Widget::renderParts((string)$this->config->get('captcha_captchala_app_key'), (string)$issue->getToken(), $action, $opts);

        $data['markup']          = $parts['markup'];
        $data['loader_url']      = $parts['loader_url'];
        $data['element_id']      = $parts['element_id'];
        $data['refresh']         = str_replace('&amp;', '&', $this->url->link('extension/captchala/captcha/captchala.token', 'language=' . $this->config->get('config_language')));
        $data['text_powered_by'] = $this->language->get('text_powered_by');

        return $this->load->view('extension/captchala/captcha/captchala', $data);
    }

    /**
     * Server-side check. '' on success, an error string otherwise.
     */
    public function validate(): string
    {
        $this->load->language('extension/captchala/captcha/captchala');

        $client = $this->client();
        if ($client === null) {
            return $this->language->get('error_config_missing');
        }

        $token = isset($this->request->post['captchala_token']) ? trim((string)$this->request->post['captchala_token']) : '';
        if ($token === '') {
            return $this->language->get('error_empty');
        }

        $result = $client->validate($token, false, null);
        if ($result->isValid()) {
            return '';
        }

        return self::localizeError($this->language, $result->getError());
    }

    /**
     * JSON {"server_token": "sct_..."} for the requested action.
     */
    public function token(): void
    {
        $json   = [];
        $action = isset($this->request->get['action']) ? (string)$this->request->get['action'] : '';
        $client = $this->client();

        if ($client !== null && Action::isValid($action)) {
            $issue = $client->issueServerToken($action, null, self::TOKEN_TTL, null, null);
            if ($issue->isOk()) {
                $json['server_token'] = $issue->getToken();
            }
        }
        if (!$json) {
            $json['error'] = 'unavailable';
        }

        $this->response->addHeader('Content-Type: application/json');
        $this->response->addHeader('Cache-Control: no-store');
        $this->response->setOutput(json_encode($json));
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

    // ------------------------------------------------------------------
    //  Helpers
    // ------------------------------------------------------------------

    /**
     * Map the active OpenCart route to a CaptchaLa action.
     */
    public static function resolveAction(string $route): string
    {
        $route = strtolower(trim($route));
        // OpenCart 4 method routes: "account/register.register" (4.0.2+)
        // or "account/register|register" (4.0.0 / 4.0.1).
        $head = preg_split('/[.|]/', $route, 2)[0];

        switch ($head) {
            case 'account/register':
                return Action::REGISTER;
            case 'checkout/register':
            case 'checkout/checkout':
                return Action::CHECKOUT;
            case 'information/contact':
                return Action::CONTACT_FORM;
            case 'product/product':
            case 'product/review':
            case 'cms/blog':
            case 'cms/comment':
                return Action::COMMENT;
        }
        return Action::GENERIC_FORM;
    }

    public static function currentRoute($request): string
    {
        if (isset($request->get['route']) && is_string($request->get['route'])) {
            return $request->get['route'];
        }
        return '';
    }

    /**
     * Translate an API error code into a language string, falling back to
     * the SDK's English message.
     */
    public static function localizeError($language, ?string $code): string
    {
        $map = [
            'token_consumed'      => 'error_token_consumed',
            'token_expired'       => 'error_token_expired',
            'request_failed'      => 'error_service_unavailable',
            'rate_limit_exceeded' => 'error_rate_limit',
            'invalid_app_key'     => 'error_config_missing',
            'invalid_app_secret'  => 'error_config_missing',
        ];
        $key = ($code !== null && isset($map[$code])) ? $map[$code] : 'error_validate_failed';
        $localized = $language->get($key);
        if (is_string($localized) && $localized !== '' && $localized !== $key) {
            return $localized;
        }
        return Errors::standardize($code);
    }
}
