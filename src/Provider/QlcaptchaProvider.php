<?php

/**
 * @package        plg_captcha_qlcaptcha
 * @copyright      Copyright (C) 2026 ql.de All rights reserved.
 * @author         Mareike Riegel mareike.riegel@ql.de
 * @license        GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace Hoochicken\Plugin\Captcha\Qlcaptcha\Provider;

use Hoochicken\Plugin\Captcha\Qlcaptcha\Helper\ChallengeGenerator;
use Hoochicken\Plugin\Captcha\Qlcaptcha\Helper\ChallengeStore;
use Hoochicken\Plugin\Captcha\Qlcaptcha\Helper\ImageRenderer;
use Hoochicken\Plugin\Captcha\Qlcaptcha\Helper\ImageSettings;
use Joomla\CMS\Application\CMSWebApplicationInterface;
use Joomla\CMS\Captcha\CaptchaProviderInterface;
use Joomla\CMS\Form\FormField;
use Joomla\CMS\Language\Text;
use Joomla\Registry\Registry;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * The qlcaptcha image captcha, registered in Joomla's captcha registry.
 *
 * Markup: image, answer input (named like the form field, so the form passes the answer to
 * checkAnswer()), hidden key input, label/description.
 */
final class QlcaptchaProvider implements CaptchaProviderInterface
{
    public const string NAME = 'qlcaptcha';
    /** request names, kept from version 2 */
    public const string INPUT_ANSWER = 'qlcaptcha';
    public const string INPUT_KEY = 'qlcaptchakey';

    private readonly ChallengeGenerator $generator;

    public function __construct(
        private readonly Registry $params,
        private readonly ?CMSWebApplicationInterface $application,
        private readonly string $fontPath,
        ?ChallengeGenerator $generator = null,
    ) {
        $this->generator = $generator ?? new ChallengeGenerator();
    }

    public function getName(): string
    {
        return self::NAME;
    }

    public function display(string $name = '', array $attributes = []): string
    {
        if (!$this->application instanceof CMSWebApplicationInterface) {
            return '';
        }

        $type = (int) $this->params->get('captcha', ChallengeGenerator::TYPE_SIMPLEX);
        $challenge = $this->generator->create($type, (int) $this->params->get('captcha_intTextLenght', 4));

        try {
            $image = (new ImageRenderer($this->fontPath, ImageSettings::fromParams($this->params)))->dataUri($challenge->text);
        } catch (\RuntimeException $e) {
            return '<div class="alert alert-info">' . $this->escape($e->getMessage()) . '</div>';
        }

        $key = (new ChallengeStore($this->application->getSession()))->add($challenge);

        $id = (string) ($attributes['id'] ?? '') ?: self::INPUT_ANSWER;
        $class = trim('form-control ' . ($attributes['class'] ?? ''));
        $description = $this->description($type);
        $labelsWithin = 1 === (int) $this->params->get('captchaLabelswithin', 0);

        $html = [];
        $html[] = '<div class="image">';
        $html[] = '<img src="' . $image . '" alt="' . $this->escape(Text::_('PLG_CAPTCHA_QLCAPTCHA_IMAGE_ALT')) . '">';
        $html[] = '</div>';
        $html[] = '<div class="input">';
        $html[] = '<input type="text" name="' . $this->escape($name ?: self::INPUT_ANSWER) . '" id="' . $this->escape($id) . '"'
            . ' class="' . $this->escape($class) . '" value="" required autocomplete="off" autocorrect="off" autocapitalize="off" spellcheck="false"'
            . ($labelsWithin ? ' placeholder="' . $this->escape($description) . '" aria-label="' . $this->escape($description) . '"' : '')
            . '>';
        $html[] = '<input type="hidden" name="' . self::INPUT_KEY . '" value="' . $key . '">';
        $html[] = '</div>';
        if (!$labelsWithin) {
            $html[] = '<div class="description">';
            $html[] = '<label for="' . $this->escape($id) . '"><span>' . $this->escape($description) . '</span></label>';
            $html[] = '</div>';
        }

        return implode("\n", $html);
    }

    /**
     * @param string|null $code the answer from the form field; falls back to the request value "qlcaptcha"
     */
    public function checkAnswer(?string $code = null): bool
    {
        if (!$this->application instanceof CMSWebApplicationInterface) {
            return false;
        }

        $input = $this->application->getInput();
        if (null === $code || '' === trim($code)) {
            $code = $input->getString(self::INPUT_ANSWER, '');
        }

        $valid = (new ChallengeStore($this->application->getSession()))
            ->verify($input->getAlnum(self::INPUT_KEY, ''), $code);

        if (!$valid) {
            $this->application->enqueueMessage(Text::_('PLG_CAPTCHA_QLCAPTCHA_MSG_CAPTCHAFAILED'), 'warning');
        }

        return $valid;
    }

    public function setupField(FormField $field, \SimpleXMLElement $element): void {}

    private function description(int $type): string
    {
        $description = trim((string) $this->params->get('captchadesc', ''));
        if ('' !== $description) {
            return Text::_($description);
        }

        return Text::_(ChallengeGenerator::TYPE_CALCULATOR === $type
            ? 'PLG_CAPTCHA_QLCAPTCHA_CAPTCHADESC_CALCULATOR'
            : 'PLG_CAPTCHA_QLCAPTCHA_CAPTCHADESC_CONTENT');
    }

    private function escape(string $value): string
    {
        return htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
    }
}
