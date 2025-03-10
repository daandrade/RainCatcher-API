<?php
namespace App\Exceptions;

use Exception;

class InvalidWaterTrapInputException extends Exception
{
    protected $message = 'Invalid input for water trap calculation.';
}
