<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use l3aro\Passportless\Testing\InteractsWithPassportless;

abstract class TestCase extends BaseTestCase
{
    use InteractsWithPassportless;
}
