<?php
// This file is part of the GGCMS project.
// The standard language here is Americanized English.

namespace Guzzle\Tests\Mock;

class MockMulti extends \Guzzle\Http\Curl\CurlMulti
{
    public function getHandle()
    {
        return $this->multiHandle;
    }
}
