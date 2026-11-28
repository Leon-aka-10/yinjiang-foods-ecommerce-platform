<?php

namespace App\Domain\Payments\Exceptions;

use RuntimeException;

/** A payment rule was broken. The message is safe to show to the user. */
class PaymentException extends RuntimeException {}
