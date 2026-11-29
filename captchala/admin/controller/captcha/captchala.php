<?php
/**
 * CaptchaLa CAPTCHA — OpenCart admin controller.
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

namespace Opencart\Admin\Controller\Extension\Captchala\Captcha;

use Captchala\Client;
use Captchala\OpenCart\Bootstrap;

/**
 * Admin settings + Test Connection AJAX endpoint.
 *
 * Routes (OpenCart 4 dispatcher):
 *   extension/captchala/captcha/captchala        → index()
 *   extension/captchala/captcha/captchala.save   → save()
 *   extension/captchala/captcha/captchala.test   → test() [AJAX]
 *
 * Note: OpenCart 4 stores extension settings via the core `setting` model
 * keyed by group name. We use group `captcha_captchala`.
 */
class Captchala extends \Opencart\System\Engine\Controller
{
    private const SETTING_GROUP = 'captcha_captchala';

    private const KEYS = [
        'captcha_captchala_app_key',
        'captcha_captchala_app_secret',
        'captcha_captchala_product',
        'captcha_captchala_lang',
        'captcha_captchala_status',
    ];

    public function index(): void
    {
        $this->load->language('extension/captchala/captcha/captchala');

        $this->document->setTitle($this->language->get('heading_title'));

        $data['breadcrumbs'] = [
            [
                'text' => $this->language->get('text_home'),
                'href' => $this->url->link('common/dashboard', 'user_token=' . $this->session->data['user_token']),
            ],
            [
                'text' => $this->language->get('text_extension'),
                'href' => $this->url->link('marketplace/extension', 'user_token=' . $this->session->data['user_token'] . '&type=captcha'),
            ],
            [
                'text' => $this->language->get('heading_title'),
                'href' => $this->url->link('extension/captchala/captcha/captchala', 'user_token=' . $this->session->data['user_token']),
            ],
        ];

        $data['save'] = $this->url->link('extension/captchala/captcha/captchala.save', 'user_token=' . $this->session->data['user_token']);
        $data['test'] = $this->url->link('extension/captchala/captcha/captchala.test', 'user_token=' . $this->session->data['user_token']);
        $data['back'] = $this->url->link('marketplace/extension', 'user_token=' . $this->session->data['user_token'] . '&type=captcha');

        // Hydrate values from settings table.
        foreach (self::KEYS as $k) {
            $data[$k] = $this->config->get($k);
        }

        // Sensible defaults on first load.
        if ($data['captcha_captchala_product'] === null || $data['captcha_captchala_product'] === '') {
            $data['captcha_captchala_product'] = 'bind';
        }
        if ($data['captcha_captchala_lang'] === null || $data['captcha_captchala_lang'] === '') {
            $data['captcha_captchala_lang'] = 'auto';
        }
        if ($data['captcha_captchala_status'] === null) {
            $data['captcha_captchala_status'] = 0;
        }

        $data['user_token']    = $this->session->data['user_token'];
        $data['header']        = $this->load->controller('common/header');
        $data['column_left']   = $this->load->controller('common/column_left');
        $data['footer']        = $this->load->controller('common/footer');

        $this->response->setOutput($this->load->view('extension/captchala/captcha/captchala', $data));
    }

    /**
     * Persist settings.
     */
    public function save(): void
    {
        $this->load->language('extension/captchala/captcha/captchala');

        $json = [];

        if (!$this->user->hasPermission('modify', 'extension/captchala/captcha/captchala')) {
            $json['error']['warning'] = $this->language->get('error_permission');
        }

        if (!$json) {
            $this->load->model('setting/setting');

            $payload = [];
            foreach (self::KEYS as $k) {
                $payload[$k] = isset($this->request->post[$k]) ? (string)$this->request->post[$k] : '';
            }
            // Cast booleans.
            $payload['captcha_captchala_status'] =
                !empty($this->request->post['captcha_captchala_status']) ? 1 : 0;

            $this->model_setting_setting->editSetting(self::SETTING_GROUP, $payload);

            $json['success'] = $this->language->get('text_save_success');
        }

        $this->response->addHeader('Content-Type: application/json');
        $this->response->setOutput(json_encode($json));
    }

    /**
     * Test Connection — issues a server token with the keys posted from the
     * settings form.
     */
    public function test(): void
    {
        $this->load->language('extension/captchala/captcha/captchala');

        $appKey    = isset($this->request->post['captcha_captchala_app_key'])
            ? trim((string)$this->request->post['captcha_captchala_app_key']) : '';
        $appSecret = isset($this->request->post['captcha_captchala_app_secret'])
            ? trim((string)$this->request->post['captcha_captchala_app_secret']) : '';

        $json = ['ok' => false, 'message' => ''];

        if ($appKey === '' || $appSecret === '') {
            $json['message'] = $this->language->get('error_keys_required');
            $this->response->addHeader('Content-Type: application/json');
            $this->response->setOutput(json_encode($json));
            return;
        }

        // Bring SDK classes online.
        require_once DIR_EXTENSION . 'captchala/system/library/captchala/Bootstrap.php';
        Bootstrap::init();

        try {
            $client = new Client($appKey, $appSecret);
            $issue  = $client->issueServerToken('generic_form', null, 60, 1, null);

            if ($issue->isOk()) {
                $json['ok']      = true;
                $json['message'] = $this->language->get('text_test_success');
            } else {
                $json['ok']      = false;
                $json['message'] = sprintf(
                    $this->language->get('text_test_failure'),
                    (string)($issue->getError() ?? 'unknown_error')
                );
            }
        } catch (\Throwable $e) {
            $json['ok']      = false;
            $json['message'] = sprintf(
                $this->language->get('text_test_failure'),
                $e->getMessage()
            );
        }

        $this->response->addHeader('Content-Type: application/json');
        $this->response->setOutput(json_encode($json));
    }

    /**
     * OpenCart 4 extension install / uninstall hooks.
     */
    public function install(): void
    {
        // No DB schema changes: settings live in the core `setting` table.
    }

    public function uninstall(): void
    {
        $this->load->model('setting/setting');
        $this->model_setting_setting->deleteSetting(self::SETTING_GROUP);
    }
}
