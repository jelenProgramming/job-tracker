<?php

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

// every feature test starts with an empty in-memory sqlite db (see phpunit.xml)
pest()->extend(TestCase::class)
    ->use(RefreshDatabase::class)
    ->in('Feature');
