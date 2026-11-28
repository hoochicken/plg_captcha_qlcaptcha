# Changelog

## 3.0.0 – 2026-11-28

Joomla 6 only, PHP 8.3+, PHP extension gd (with FreeType).

- Rewritten as a Joomla 6 plugin: `services/provider.php`, namespace `Hoochicken\Plugin\Captcha\Qlcaptcha`,
  subscriber for `onCaptchaSetup` that registers a captcha provider (`CaptchaProviderInterface`) instead of the
  legacy `onInit` / `onDisplay` / `onCheckAnswer` methods. `qlcaptcha.php`, `php/classes/*` and all `index.html` removed.
  Version 2.0.0 crashed on Joomla 6 (`Class "JFactory" not found`).
- The image is embedded as data URI. No more GIF files in the public `tmp/qlcaptcha/` folder, whose names
  contained the visitor's **session id** (anyone who saw the image URL could take over the session).
- Each captcha can be checked **once**: a solved captcha can't be replayed and a wrong guess can't be retried
  against the same image. Solutions expire after an hour; at most 20 open captchas per session.
- Random characters, numbers and keys come from a CSPRNG (`Random\Randomizer`, `random_bytes`) instead of
  `mt_srand(microtime)` / `rand()`; answers are compared with `hash_equals()`, case- and space-insensitive.
- The answer input is named like the form field (`jform[captcha]`, `qlform[captcha]`), so Joomla's
  captcha rule hands the answer to the plugin; the request value `qlcaptcha` still works as fallback.
- Output is escaped (description/placeholder, name, id); `label for` points to the input (was `captcha`),
  image has an `alt` text, the input gets `form-control`, `required`, `autocomplete="off"`.
- New option **Type**: characters or calculation (the calculation captcha existed in the code but could not be
  selected). Empty description → default text matching the type.
- All stored settings are kept (param names unchanged).
- Language files renamed to `plg_captcha_qlcaptcha.ini` / `.sys.ini` (no tag prefix), real UTF-8 instead of
  HTML entities, texts revised. Yes/no options as switcher.
- Update server: target platform `6\..*`, `php_minimum` 8.3.
- Unit tests (PHPUnit 11), php-cs-fixer and rector config.

## 2.0.0

- `JPlugin` → `CMSPlugin` (legacy plugin structure).
