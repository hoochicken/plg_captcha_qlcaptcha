<?php

/**
 * @package        plg_captcha_qlcaptcha
 * @copyright      Copyright (C) 2026 ql.de All rights reserved.
 * @license        GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace Hoochicken\Plugin\Captcha\Qlcaptcha\Tests\Unit\Extension;

use Hoochicken\Plugin\Captcha\Qlcaptcha\Extension\Qlcaptcha;
use Hoochicken\Plugin\Captcha\Qlcaptcha\Helper\ChallengeGenerator;
use Hoochicken\Plugin\Captcha\Qlcaptcha\Provider\QlcaptchaProvider;
use Joomla\CMS\Application\CMSWebApplicationInterface;
use Joomla\CMS\Captcha\CaptchaRegistry;
use Joomla\CMS\Event\Captcha\CaptchaSetupEvent;
use Joomla\Registry\Registry;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\UsesClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(Qlcaptcha::class)]
#[UsesClass(QlcaptchaProvider::class)]
#[UsesClass(ChallengeGenerator::class)]
final class QlcaptchaTest extends TestCase
{
    public function testSubscribesToCaptchaSetup(): void
    {
        $this->assertSame(['onCaptchaSetup' => 'onCaptchaSetup'], Qlcaptcha::getSubscribedEvents());
    }

    public function testRegistersProviderUnderPluginName(): void
    {
        $plugin = new Qlcaptcha(['name' => 'qlcaptcha', 'type' => 'captcha', 'params' => new Registry()]);
        $plugin->setApplication($this->createStub(CMSWebApplicationInterface::class));
        $registry = new CaptchaRegistry();

        $plugin->onCaptchaSetup(new CaptchaSetupEvent('onCaptchaSetup', ['subject' => $registry]));

        $this->assertTrue($registry->has('qlcaptcha'));
        $this->assertInstanceOf(QlcaptchaProvider::class, $registry->get('qlcaptcha'));
    }

    public function testFontShippedWithPlugin(): void
    {
        $this->assertFileExists(\dirname(__DIR__, 3) . '/' . Qlcaptcha::FONT);
    }
}
