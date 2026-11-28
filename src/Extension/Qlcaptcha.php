<?php

/**
 * @package        plg_captcha_qlcaptcha
 * @copyright      Copyright (C) 2026 ql.de All rights reserved.
 * @author         Mareike Riegel mareike.riegel@ql.de
 * @license        GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace Hoochicken\Plugin\Captcha\Qlcaptcha\Extension;

use Hoochicken\Plugin\Captcha\Qlcaptcha\Provider\QlcaptchaProvider;
use Joomla\CMS\Application\CMSWebApplicationInterface;
use Joomla\CMS\Event\Captcha\CaptchaSetupEvent;
use Joomla\CMS\Plugin\CMSPlugin;
use Joomla\Event\SubscriberInterface;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * Captcha plugin "qlcaptcha": registers the image captcha in Joomla's captcha registry.
 */
final class Qlcaptcha extends CMSPlugin implements SubscriberInterface
{
    public const string FONT = 'fonts/LS-Bold.otf';

    protected $autoloadLanguage = true;

    public static function getSubscribedEvents(): array
    {
        return [
            'onCaptchaSetup' => 'onCaptchaSetup',
        ];
    }

    public function onCaptchaSetup(CaptchaSetupEvent $event): void
    {
        $application = $this->getApplication();

        $event->getCaptchaRegistry()->add(new QlcaptchaProvider(
            $this->params,
            $application instanceof CMSWebApplicationInterface ? $application : null,
            \dirname(__DIR__, 2) . '/' . self::FONT
        ));
    }
}
