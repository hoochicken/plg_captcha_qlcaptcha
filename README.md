# plg_captcha_qlcaptcha

Image captcha for Joomla forms: the visitor types the characters shown in an image, or solves a small
calculation. No external service, no cookies of third parties.

## Requirements

- Joomla 6
- PHP 8.3 or newer with the extension **gd** (with FreeType support)

## Installation

* Go to System > Install > Extensions
* Install the zip of qlcaptcha

## Configuration

* Go to System > Manage > Plugins
* Enable "Captcha - qlcaptcha"
* Options: type (characters / calculation), description text, number of characters,
  and in "Styles" image size, font size, position, angle, colours and transparency

## Usage

* Select qlcaptcha as captcha in your form, e.g.
  * globally: System > Global Configuration > Site > Default Captcha
  * contact form: Components > Contacts > Options > Form > Captcha
  * mod_qlform: module options > Captcha
* Done!

Every captcha can be submitted once. After a wrong answer the form shows a new image.

## Development

```sh
composer install
vendor/bin/phpunit                         # needs a Joomla 6 installation, see tests/bootstrap.php (JOOMLA_ROOT)
vendor/bin/php-cs-fixer fix --dry-run --diff
```

## What about a coffee ..

I love coding. My extensions are for free. Wanna say thanks? You're welcome!
<https://www.buymeacoffee.com/mareikeRiegel>
