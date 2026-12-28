<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    protected function setUpTraits(): array
    {
        // Guard keras sebelum RefreshDatabase berjalan: cegah test menghapus db_rentcar bila config:cache aktif.
        $conn = (string) config('database.default');
        $db   = (string) config("database.connections.{$conn}.database");
        if ($db !== ':memory:' && ! str_ends_with($db, '_test')) {
            throw new \RuntimeException(
                "PHPUnit diblokir karena mengarah ke database '{$db}' (bukan *_test). Jalankan 'php artisan config:clear' terlebih dahulu."
            );
        }

        return parent::setUpTraits();
    }
}
