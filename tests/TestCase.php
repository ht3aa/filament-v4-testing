<?php

namespace Tests;

use App\Models\User;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    public function setUp(): void
    {
        User::create([
            'name' => 'Test User',
            'email' => 'test@example.com',
        ]);

        $this->actingAs(User::first());
    }
}
