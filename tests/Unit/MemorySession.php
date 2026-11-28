<?php

/**
 * @package        plg_captcha_qlcaptcha
 * @copyright      Copyright (C) 2026 ql.de All rights reserved.
 * @license        GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace Hoochicken\Plugin\Captcha\Qlcaptcha\Tests\Unit;

use Joomla\Session\Session;
use Joomla\Session\Storage\RuntimeStorage;

/**
 * Started in-memory Joomla session for tests.
 */
final class MemorySession extends Session
{
    public function __construct()
    {
        parent::__construct(new RuntimeStorage());
        $this->start();
    }
}
