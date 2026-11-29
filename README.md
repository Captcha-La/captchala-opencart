# CaptchaLa for OpenCart 4

Privacy-first CAPTCHA for OpenCart 4.x — drop-in replacement for reCAPTCHA,
hCaptcha and Turnstile. Powered by [CaptchaLa](https://captcha.la/).

- License: GPL-3.0-or-later
- Distribution: OCMOD ZIP (`captchala.ocmod.zip`; OpenCart takes the extension code from the file name)
- SDK: [`captchala/captchala-php`](https://packagist.org/packages/captchala/captchala-php) `^1.2.8`, bundled
- Support: <supply@captcha.la>

## What it protects

The extension plugs into OpenCart's captcha slot, so it protects every form
selected under **System -> Settings -> (store) -> Option -> Captcha Page**:

| Captcha page | OpenCart form                     | CaptchaLa action |
|--------------|-----------------------------------|------------------|
| Register     | account/register, checkout guest register | `register` / `checkout` |
| Review       | product review                    | `comment`        |
| Comment      | blog comment                      | `comment`        |
| Returns      | account/returns                   | `generic_form`   |
| Contact      | information/contact               | `contact_form`   |

## Install

1. Build the ZIP (or grab a release artefact):

   ```bash
   cd plugins/opencart
   ./build.sh
   # -> plugins/opencart/release/captchala.ocmod.zip
   ```

2. In OpenCart admin: **Extensions -> Installer -> Upload** `captchala.ocmod.zip`,
   then click **Install** on the CaptchaLa row.
3. **Extensions -> Extensions -> Captchas -> CaptchaLa -> Install**, then **Edit**.
4. Fill in **App Key** and **App Secret** from <https://dash.captcha.la/>,
   pick the **Widget mode** (default `bind`) and **Language** (`auto` or a
   BCP-47 tag), click **Test connection**, switch **Status** on and save.
5. **System -> Settings -> (store) -> Option**: set **Captcha** to
   `CaptchaLa` and tick the **Captcha Page** entries to protect.

## How it works

1. When a protected form renders, the extension issues a one-time server
   token for the form's action and renders the widget.
2. The visitor passes the challenge; the widget writes the pass token into
   the hidden `captchala_token` field and submits the form through
   OpenCart's own AJAX handler.
3. On submit OpenCart calls the extension's `validate()`, which checks the
   token once with the CaptchaLa API and returns an error message on
   failure. If the response keeps the visitor on the page, the widget gets
   a fresh server token for the next attempt.

The settings page holds the keys, widget mode, language and status.

## Uninstall

In **Extensions -> Installer**, remove the OCMOD entry. The
`uninstall()` hook clears the `captcha_captchala` setting group; no
custom DB tables to drop.

## Development

- Source layout follows OpenCart 4 conventions
  (`extension/<vendor>/<type>/<code>` namespacing).
- Source lives in `captchala/` with the layout OpenCart extracts to
  `extension/captchala/`. The bundled SDK goes to
  `system/library/captchala/vendor/` at build time; runtime bootstrap is
  `system/library/captchala/Bootstrap.php`. `CAPTCHALA_SDK_PATH=/path/to/captchala-php ./build.sh`
  builds against a local SDK checkout; the build refuses an SDK older than 1.2.8.
- Composer is **build-time only**. The shipped ZIP carries vendor/, so end
  users do not need composer on their server.

## Compatibility

- OpenCart **4.0.2+** and **4.1.x** (tested on 4.1.0.4, PHP 8.3).
- OpenCart 3.x uses a different controller namespace and route prefix
  (no leading `extension/`); 3.x support is intentionally out of scope for
  v1 — track it in a separate branch.

## Documentation

- Privacy policy: <https://captcha.la/privacy>
