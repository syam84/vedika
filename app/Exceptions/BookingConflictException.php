<?php

namespace App\Exceptions;

use RuntimeException;

/** Thrown when a slot overlaps an existing booking or blocked period. */
class BookingConflictException extends RuntimeException
{
}
