<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Facades\Storage;

abstract class TestCase extends BaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        // Every test uses a fake public disk. Deleting an equipment deletes its photo folder
        // (Equipamento::booted), so without this the tests would delete the real photos in storage/.
        Storage::fake('public');
    }
}
