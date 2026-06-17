<?php

namespace App\DTO;


use ArrayAccess;
use Illuminate\Contracts\Support\Arrayable;
use Illuminate\Support\Collection;
use Illuminate\Support\Arr;
use Illuminate\Support\Str;
use ReflectionClass;
use ReflectionException;
use ReflectionIntersectionType;
use ReflectionNamedType;
use ReflectionProperty;
use ReflectionUnionType;

abstract class DataTransferObject implements Arrayable
{
    /**
     * @throws ReflectionException
     */
    public function __construct(array $data = [])
    {
        foreach ($this->getReflectionProperties() as $property) {
            $default = $property->defaultValue ?? null;
            $value = Arr::get($data, $property->name, $default);
            // Пропускаем null-значения для ненулевых типизированных свойств
            if ($value === null && $property->reflectionProperty->getType() instanceof \ReflectionNamedType && !$property->reflectionProperty->getType()->allowsNull()) {
                continue;
            }
            $this->offsetSet($property->name, $value);
        }
    }

    /**
     * Возвращает значение свойства
     * @param string $offset Имя свойства
     * @return mixed Значение свойства
     * @throws ReflectionException
     */
    protected function offsetGet(string $offset): mixed
    {
        $method = 'get' . ucfirst(Str::camel($offset));
        if (method_exists($this, $method)) {
            return $this->{$method}();
        }

        $method = 'is' . ucfirst(Str::camel($offset));
        if (method_exists($this, $method)) {
            return $this->{$method}();
        }

        if ($method = strstr(Str::camel($offset), 'is')) {
            if (method_exists($this, $method)) {
                return $this->{$method}();
            }
        }

        if (property_exists($this, Str::snake($offset))) {
            $reflectionProperty = new ReflectionProperty($this, Str::snake($offset));
            return $reflectionProperty->getValue($this);
        }

        if (property_exists($this, Str::camel($offset))) {
            $reflectionProperty = new ReflectionProperty($this, Str::camel($offset));
            return $reflectionProperty->getValue($this);
        }

        return null;
    }


    /**
     * Устанавливает значение свойства
     * @param string $offset Имя свойства
     * @param mixed $value Значение свойства
     * @throws ReflectionException
     */
    protected function offsetSet(string $offset, mixed $value): void
    {
        if (property_exists($this, $offset)) {
            $reflectionProperty = new \ReflectionProperty($this, $offset);
        } elseif (property_exists($this, Str::camel($offset))) {
            $reflectionProperty = new \ReflectionProperty($this, Str::camel($offset));
        } else {
            return;
        }

        if ($propertyType = $reflectionProperty->getType()) {
            if ($propertyType instanceof ReflectionNamedType) {
                $this->setReflectionPropertyValue($value, $reflectionProperty, $propertyType);
            } elseif (
                $propertyType instanceof ReflectionUnionType
                || $propertyType instanceof ReflectionIntersectionType
            ) {
                foreach ($propertyType->getTypes() as $subType) {
                    $this->setReflectionPropertyValue($value, $reflectionProperty, $subType);
                }
            }

        } else {
            $reflectionProperty->setValue($this, $value);
        }
    }

    /**
     * @throws ReflectionException
     */
    protected function setReflectionPropertyValue(mixed $value, ReflectionProperty $property, ReflectionNamedType $propertyType): void
    {
        if ($value !== null && class_exists($propertyType->getName())) {
            $innerReflection = new ReflectionClass($propertyType->getName());
            if ($innerReflection->isEnum()) {
                if (!$value instanceof \UnitEnum) {
                    $property->setValue($this, $propertyType->getName()::from($value));
                    return;
                }
            }

            if (is_array($value) && $innerReflection->isInstance(new Collection())) {
                foreach ($property->getAttributes() as $attribute) {
                    if (is_subclass_of($attribute->getName(), DataTransferObject::class)) {
                        $class = $attribute->getName();
                        $property->setValue($this, $class::collect($value));
                        return;
                    }
                }
                $property->setValue($this, collect($value));
                return;
            }

            if (method_exists($propertyType->getName(), 'fromArray')) {
                $property->setValue($this, $propertyType->getName()::fromArray($value));
                return;
            }
        }
        $property->setValue($this, $value);
    }

    /**
     * Возвращает массив из приватных свойств DTO класса
     * @return array<int, PropertyObject>
     */
    protected function getReflectionProperties(): array
    {
        $class = new ReflectionClass(static::class);
        $properties = [];
        foreach ($class->getProperties(ReflectionProperty::IS_PRIVATE) as $reflectionProperty) {
            if ($reflectionProperty->isStatic()) {
                continue;
            }
            $propertyName = Str::snake($reflectionProperty->getName());

            $defaultValue = null;
            try {
                $defaultValue = $reflectionProperty->getValue($this);
            } catch (\Throwable $th) {
            }

            $properties[] = new PropertyObject($propertyName, $reflectionProperty, $defaultValue);
        }

        return $properties;
    }

    /**
     * Возвращает значения всех свойств из DTO
     * Если есть вложенные объекты - они не будут преобразованы в массив
     * @return array<string, mixed>
     * @throws ReflectionException
     */
    public function get(): array
    {
        $array = [];
        foreach ($this->getReflectionProperties() as $property) {
            $array[$property->name] = $this->offsetGet($property->name);
        }
        return $array;
    }

    /**
     * @return static
     */
    public static function fromArray(array $array): self
    {
        return new static($array);
    }

    /**
     * @return array<string, mixed>
     * @throws ReflectionException
     */
    public function toArray(): array
    {
        return $this->parseArray($this->get());
    }

    /**
     * @return array<string, mixed>
     * @throws ReflectionException
     */
    private function parseArray(array $array): array
    {
        foreach ($array as $key => $value) {
            if ($value instanceof Arrayable) {
                $array[$key] = $value->toArray();
                continue;
            }

            if ($value instanceof ArrayAccess) {
                foreach ($value as $subkey => $subvalue) {
                    if ($subvalue instanceof Arrayable) {
                        $value[$subkey] = $subvalue->toArray();
                    }
                }
            }

            if ($value instanceof \UnitEnum) {
                if ($value->value instanceof Arrayable) {
                    $value[$subkey] = $value->value->toArray();
                } else {
                    $array[$key] = $value->value;
                }
            }

            if (!is_array($value)) {
                continue;
            }

            $array[$key] = $this->parseArray($value);
        }

        return $array;
    }

    public function __set(string $name, $value): void
    {
        $this->offsetSet($name, $value);
    }

    public function __get(string $name): mixed
    {
        return $this->offsetGet($name);
    }

    public function __isset(string $name): bool
    {
        return $this->offsetGet($name) !== null;
    }
}
