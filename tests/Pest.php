<?php

declare(strict_types=1);

use Illuminate\Foundation\Testing\RefreshDatabase;

/*
|--------------------------------------------------------------------------
| Test Case
|--------------------------------------------------------------------------
|
| Configure the Pest test suite:
|   - Use RefreshDatabase for all Feature tests (rolls back after each test)
|   - All tests can use Laravel's HTTP testing helpers
|
*/

uses(RefreshDatabase::class)->in('Feature');
