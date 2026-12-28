<?php

namespace App\Logging;

use Illuminate\Log\Logger;

class RedactCnicTap
{
    public function __invoke(Logger $logger): void
    {
        foreach ($logger->getLogger()->getHandlers() as $handler) {
            $handler->pushProcessor(new RedactCnic);
        }
    }
}
