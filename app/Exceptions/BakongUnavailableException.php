<?php

namespace App\Exceptions;

use RuntimeException;

/** Bakong did not give an answer we can trust: the payment state is unknown, not "unpaid". */
class BakongUnavailableException extends RuntimeException
{
}
