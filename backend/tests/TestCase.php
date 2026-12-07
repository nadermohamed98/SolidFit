<?php

namespace Tests;

use Database\Seeders\PlanSeeder;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    /** Tests that refresh the database get the Free and Pro plans, which every request needs. */
    protected bool $seed = true;

    protected string $seeder = PlanSeeder::class;
}
