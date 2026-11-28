<?php

/**
 * @package        plg_captcha_qlcaptcha
 * @copyright      Copyright (C) 2026 ql.de All rights reserved.
 * @license        GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace Hoochicken\Plugin\Captcha\Qlcaptcha\Tests\Unit\Provider;

use Hoochicken\Plugin\Captcha\Qlcaptcha\Helper\Challenge;
use Hoochicken\Plugin\Captcha\Qlcaptcha\Helper\ChallengeGenerator;
use Hoochicken\Plugin\Captcha\Qlcaptcha\Helper\ChallengeStore;
use Hoochicken\Plugin\Captcha\Qlcaptcha\Helper\ImageRenderer;
use Hoochicken\Plugin\Captcha\Qlcaptcha\Helper\ImageSettings;
use Hoochicken\Plugin\Captcha\Qlcaptcha\Provider\QlcaptchaProvider;
use Hoochicken\Plugin\Captcha\Qlcaptcha\Tests\Unit\MemorySession;
use Joomla\CMS\Application\CMSWebApplicationInterface;
use Joomla\CMS\Factory;
use Joomla\CMS\Language\Language;
use Joomla\Input\Input;
use Joomla\Registry\Registry;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\RequiresPhpExtension;
use PHPUnit\Framework\Attributes\UsesClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(QlcaptchaProvider::class)]
#[UsesClass(Challenge::class)]
#[UsesClass(ChallengeGenerator::class)]
#[UsesClass(ChallengeStore::class)]
#[UsesClass(ImageRenderer::class)]
#[UsesClass(ImageSettings::class)]
#[RequiresPhpExtension('gd')]
final class QlcaptchaProviderTest extends TestCase
{
    private const FONT = __DIR__ . '/../../../fonts/LS-Bold.otf';

    private MemorySession $session;
    private Input $input;
    /** @var list<array{string, string}> */
    private array $messages = [];
    private ?Language $languageBefore;

    protected function setUp(): void
    {
        $this->session = new MemorySession();
        $this->input = new Input([]);

        // Text::_() returns the key
        $this->languageBefore = Factory::$language;
        $language = $this->createStub(Language::class);
        $language->method('_')->willReturnArgument(0);
        Factory::$language = $language;
    }

    protected function tearDown(): void
    {
        Factory::$language = $this->languageBefore;
    }

    private function application(): CMSWebApplicationInterface
    {
        $app = $this->createStub(CMSWebApplicationInterface::class);
        $app->method('getSession')->willReturn($this->session);
        $app->method('getInput')->willReturn($this->input);
        $app->method('enqueueMessage')->willReturnCallback(function (string $msg, string $type = 'info'): void {
            $this->messages[] = [$msg, $type];
        });

        return $app;
    }

    private function provider(array $params = [], string $font = self::FONT): QlcaptchaProvider
    {
        return new QlcaptchaProvider(new Registry($params), $this->application(), $font);
    }

    /** @return array{answer: string, key: string} names and values of the rendered inputs */
    private function submitted(string $html): array
    {
        preg_match('/<input type="text" name="([^"]+)"/', $html, $answer);
        preg_match('/name="qlcaptchakey" value="([0-9a-f]{32})"/', $html, $key);
        $this->assertNotEmpty($answer, $html);
        $this->assertNotEmpty($key, $html);

        return ['answer' => $answer[1], 'key' => $key[1]];
    }

    /** the solution stored in the session for a key */
    private function solution(string $key): string
    {
        return $this->session->get(ChallengeStore::SESSION_KEY)[$key]['solution'];
    }

    public function testName(): void
    {
        $this->assertSame('qlcaptcha', $this->provider()->getName());
    }

    public function testDisplayRendersInlineImageInputsAndLabel(): void
    {
        $html = $this->provider()->display('jform[captcha]', ['id' => 'jform_captcha', 'class' => 'captcha']);

        $this->assertStringContainsString('<img src="data:image/gif;base64,', $html);
        $this->assertStringContainsString('alt="PLG_CAPTCHA_QLCAPTCHA_IMAGE_ALT"', $html);
        $this->assertStringContainsString('id="jform_captcha" class="form-control captcha"', $html);
        $this->assertStringContainsString('<label for="jform_captcha"><span>PLG_CAPTCHA_QLCAPTCHA_CAPTCHADESC_CONTENT</span></label>', $html);
        $this->assertStringNotContainsString('placeholder', $html);
        $this->assertStringNotContainsString('tmp/', $html, 'no image files any more');
        $this->assertSame('jform[captcha]', $this->submitted($html)['answer']);
    }

    public function testDisplayDefaultsAndLabelsWithin(): void
    {
        $html = $this->provider(['captchaLabelswithin' => '1', 'captchadesc' => 'Code <b>here</b>', 'captcha' => '2'])->display();

        $this->assertSame('qlcaptcha', $this->submitted($html)['answer']);
        $this->assertStringContainsString('id="qlcaptcha" class="form-control"', $html);
        $this->assertStringContainsString('placeholder="Code &lt;b&gt;here&lt;/b&gt;"', $html, 'description escaped');
        $this->assertStringNotContainsString('<label', $html);
    }

    public function testCalculatorUsesItsOwnDefaultDescription(): void
    {
        $html = $this->provider(['captcha' => '2'])->display('x');

        $this->assertStringContainsString('PLG_CAPTCHA_QLCAPTCHA_CAPTCHADESC_CALCULATOR', $html);
        $this->assertMatchesRegularExpression('/^\d+$/', $this->solution($this->submitted($html)['key']));
    }

    public function testNameAndIdAreEscaped(): void
    {
        $html = $this->provider()->display('a"b', ['id' => '"><script>']);

        $this->assertStringNotContainsString('<script>', $html);
        $this->assertStringContainsString('name="a&quot;b"', $html);
    }

    public function testCheckAnswerWithCodeFromFormField(): void
    {
        $fields = $this->submitted($this->provider(['captcha_intTextLenght' => '6'])->display('jform[captcha]'));
        $this->input->set('qlcaptchakey', $fields['key']);
        $solution = $this->solution($fields['key']);

        $this->assertSame(6, \strlen($solution));
        $this->assertTrue($this->provider()->checkAnswer(strtoupper($solution)));
        $this->assertSame([], $this->messages);
        $this->assertFalse($this->provider()->checkAnswer($solution), 'second submit of the same captcha');
        $this->assertSame([['PLG_CAPTCHA_QLCAPTCHA_MSG_CAPTCHAFAILED', 'warning']], $this->messages);
    }

    public function testCheckAnswerFallsBackToRequestValue(): void
    {
        $fields = $this->submitted($this->provider()->display());
        $this->input->set('qlcaptchakey', $fields['key']);
        $this->input->set('qlcaptcha', $this->solution($fields['key']));

        $this->assertTrue($this->provider()->checkAnswer(null));
    }

    public function testWrongAnswerAndMissingKeyFail(): void
    {
        $fields = $this->submitted($this->provider()->display());

        $this->assertFalse($this->provider()->checkAnswer($this->solution($fields['key'])), 'no key in request');
        $this->input->set('qlcaptchakey', $fields['key']);
        $this->assertFalse($this->provider()->checkAnswer('wrong'));
    }

    public function testMissingFontShowsMessageInsteadOfCaptcha(): void
    {
        $html = $this->provider([], '/nowhere/font.otf')->display('x');

        $this->assertStringContainsString('<div class="alert alert-info">', $html);
        $this->assertStringContainsString('font.otf', $html);
        $this->assertNull($this->session->get(ChallengeStore::SESSION_KEY));
    }

    public function testWithoutWebApplicationNothingHappens(): void
    {
        $provider = new QlcaptchaProvider(new Registry(), null, self::FONT);

        $this->assertSame('', $provider->display('x'));
        $this->assertFalse($provider->checkAnswer('x'));
    }
}
