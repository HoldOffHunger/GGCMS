<?php
// This file is part of the GGCMS project.
// The standard language here is Americanized English.

namespace Guzzle\Tests\Mock;

class ExceptionMock
{
    public function __construct()
    {
        throw new \Exception('Oh no!');
    }
}
