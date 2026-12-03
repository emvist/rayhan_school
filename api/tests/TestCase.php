<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    /** Run DatabaseSeeder (roles, permissions, classes, fee heads) after RefreshDatabase migrates. */
    protected bool $seed = true;
}
