# plg_captcha_qlcaptcha – notes for Claude

Image captcha (characters or calculation) for Joomla forms. User documentation: `README.md`,
history: `CHANGELOG.md`.

## Structure

- Joomla 6 plugin: `services/provider.php`, namespace `Hoochicken\Plugin\Captcha\Qlcaptcha`.
- `src/Extension/Qlcaptcha.php`: subscriber for `onCaptchaSetup`, adds the provider to Joomla's
  `CaptchaRegistry` (font `fonts/LS-Bold.otf`).
- `src/Provider/QlcaptchaProvider.php` (`CaptchaProviderInterface`, name `qlcaptcha`):
  - `display($name, ['id','class'])`: challenge → GIF as data URI (no files) → key into session →
    markup `div.image` / `div.input` (answer input named `$name` or `qlcaptcha`, hidden `qlcaptchakey`) /
    `div.description` (label, or placeholder with `captchaLabelswithin`). gd/font missing → `alert alert-info`.
  - `checkAnswer($code)`: `$code` (form field value) or request `qlcaptcha`; key from request `qlcaptchakey`;
    failure → enqueued warning `PLG_CAPTCHA_QLCAPTCHA_MSG_CAPTCHAFAILED`.
- `src/Helper/`: `ChallengeGenerator` (simplex/calculator, `Random\Randomizer`), `Challenge` (+ `normalize()`),
  `ChallengeStore` (session `plg_captcha_qlcaptcha`: key → solution/time, one-time use, 1 h, max 20),
  `ImageSettings` (params → settings, clamped), `ImageRenderer` (GD).
- Params keep the names of version 2 (typos `captcha_intTextLenght`, `captcha_intFontAngel` included) –
  never rename them, stored settings would be lost. `captcha` = type (1 simplex, 2 calculator).
- `fonts/LS-Bold.ufo` is the font source (OFL), shipped with the `fonts` folder.

## Tests

```sh
docker.exe exec -e XDEBUG_MODE=off -w /var/www/html/plugins/captcha/qlcaptcha webserver vendor/bin/phpunit
docker.exe exec -e XDEBUG_MODE=off -w /var/www/html/plugins/captcha/qlcaptcha webserver vendor/bin/php-cs-fixer fix --dry-run --diff
```

- `Helper/*`: generator (lengths, charset, calculator results), store (one-time use, expiry, limit,
  broken/v2 session data), image settings + GIF rendering.
- `Provider/QlcaptchaProviderTest`: markup, escaping, check with field value / request fallback / replay.
- `Extension/QlcaptchaTest`: registration in the registry.
- `Package/PackageTest`: manifest ↔ files, version = `_jupdate` (Joomla `6\..*`), language keys (manifest and
  `src/`), legacy files gone, PHP lint.
- Rector: don't apply `RemoveEmptyClassMethodRector` (`setupField()` is required by the interface) or
  `LogicalToBooleanRector` (Joomla's `or die`).

## Live test on the Carolushaus site

No form uses it by default. Temporarily set module 112 (contact form, article 3) param `captcha` to
`qlcaptcha` (HEX backup of `params` first), GET the page with a cookie jar, decode the data-URI GIF to read the
code, POST wrong / right / replay, restore the params.

## Release

Version in `qlcaptcha.xml` and `_jupdate/plg_captcha_qlcaptcha.xml` (skill `joomla-version`), entry in
`CHANGELOG.md`, tag `vX.Y.Z` (the download URL points to the tag zip).
After changing the namespace on a site: delete `administrator/cache/autoload_psr4.php`.
