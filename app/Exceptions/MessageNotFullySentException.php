<?php

namespace App\Exceptions;
use Exception;

class MessageNotFullySentException extends Exception
{
    protected $message = 'Не все получатели получили свои оповещения';
}
