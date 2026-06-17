<?php

namespace App\DTO;

use ReflectionProperty;

class PropertyObject
{
    public function __construct(public string $name, public ReflectionProperty $reflectionProperty, public mixed $defaultValue) {}
}
