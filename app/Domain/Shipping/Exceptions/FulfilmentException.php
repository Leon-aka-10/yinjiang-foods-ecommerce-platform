<?php

namespace App\Domain\Shipping\Exceptions;

use RuntimeException;

/** A fulfilment or inventory rule was broken. The message is written for staff. */
class FulfilmentException extends RuntimeException {}
