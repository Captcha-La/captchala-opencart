<?php
/**
 * CaptchaLa OpenCart bridge — bootstrap the bundled SDK autoloader.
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

namespace Captchala\OpenCart;

/**
 * Loads the captchala/captchala-php SDK that the extension package carries
 * under system/library/captchala/vendor/ (installed to
 * extension/captchala/system/library/captchala/vendor/).
 *
 * OpenCart 4 has no shared composer autoloader for extensions, so the
 * bundled one is registered on first use. The vendor/ tree is produced at
 * build time by build.sh.
 */
final class Bootstrap
{
    private static bool $loaded = false;

    public static function init(): void
    {
        if (self::$loaded) {
            return;
        }
        self::$loaded = true;

        $vendorAutoload = __DIR__ . '/vendor/autoload.php';
        if (is_file($vendorAutoload)) {
            require_once $vendorAutoload;
        }
    }

    /** True when the bundled SDK classes are available. */
    public static function ready(): bool
    {
        self::init();
        return class_exists(\Captchala\Client::class);
    }
}
