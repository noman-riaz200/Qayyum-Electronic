<?php

namespace Tests;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Facades\Cache;

abstract class TestCase extends BaseTestCase
{
    protected bool $authenticateShopkeeper = true;

    protected function setUp(): void
    {
        parent::setUp();

        Cache::flush();

        if ($this->authenticateShopkeeper && in_array(RefreshDatabase::class, class_uses_recursive(static::class), true)) {
            $this->actingAs(User::factory()->create());
        }
    }
}
