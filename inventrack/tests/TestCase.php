<?php

declare(strict_types=1);

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    /** Bila true, setiap permintaan mengikuti pengalihan sampai halaman akhir seperti peramban. */
    public bool $sepertiPeramban = false;

    public function call($method, $uri, $parameters = [], $cookies = [], $files = [], $server = [], $content = null)
    {
        $this->followRedirects = $this->followRedirects || $this->sepertiPeramban;

        return parent::call($method, $uri, $parameters, $cookies, $files, $server, $content);
    }
}
