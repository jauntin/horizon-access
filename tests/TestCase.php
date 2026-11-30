<?php

namespace Jauntin\HorizonAccess\Tests;

use Jauntin\HorizonAccess\HorizonAccessServiceProvider;
use Orchestra\Testbench\TestCase as BaseTestCase;

class TestCase extends BaseTestCase
{
    protected function getPackageProviders($app): array
    {
        return [HorizonAccessServiceProvider::class];
    }
}
