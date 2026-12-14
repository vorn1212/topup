<?php

namespace App\Exceptions;

use RuntimeException;

class TelegramException extends RuntimeException
{
    /**
     * @param  bool  $permanent  trying again cannot help (wrong token, wrong chat, bot not allowed to post)
     * @param  int  $retryAfter  seconds Telegram asked us to wait, 0 when it did not say
     */
    public function __construct(string $message, public readonly bool $permanent = false, public readonly int $retryAfter = 0)
    {
        parent::__construct($message);
    }
}
