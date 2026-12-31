<?php

declare(strict_types=1);

namespace App\Ship\Abstracts\Dtos;

use Illuminate\Http\Request;
use Illuminate\Support\Str;
use ReflectionClass;

abstract class Dto
{
    /**
     * Create a DTO instance from an HTTP Request.
     */
    public static function fromRequest(Request $request): static
    {
        $data = method_exists($request, 'validated') ? $request->validated() : $request->all();

        return static::fromArray($data);
    }

    /**
     * Create a DTO instance from an associative array.
     */
    public static function fromArray(array $data): static
    {
        $reflection = new ReflectionClass(static::class);
        $constructor = $reflection->getConstructor();

        if ($constructor === null) {
            return new static;
        }

        $arguments = [];
        foreach ($constructor->getParameters() as $parameter) {
            $name = $parameter->getName();
            $snakeName = Str::snake($name);

            $hasValue = array_key_exists($name, $data) || array_key_exists($snakeName, $data);
            $rawValue = array_key_exists($name, $data)
                ? $data[$name]
                : (array_key_exists($snakeName, $data) ? $data[$snakeName] : null);

            if (! $hasValue) {
                if ($parameter->isDefaultValueAvailable()) {
                    $arguments[$name] = $parameter->getDefaultValue();
                } elseif ($parameter->allowsNull()) {
                    $arguments[$name] = null;
                } else {
                    $arguments[$name] = null;
                }

                continue;
            }

            $type = $parameter->getType();
            $arguments[$name] = static::castValue($rawValue, $type, $parameter);
        }

        return new static(...$arguments);
    }

    /**
     * Cast raw input value according to constructor parameter type metadata.
     */
    protected static function castValue(mixed $value, ?\ReflectionType $type, \ReflectionParameter $parameter): mixed
    {
        if ($type === null) {
            return $value;
        }

        $allowsNull = $type->allowsNull();

        if ($value === null || $value === '') {
            if ($allowsNull) {
                return null;
            }
            if ($parameter->isDefaultValueAvailable()) {
                return $parameter->getDefaultValue();
            }
        }

        $typeName = null;
        if ($type instanceof \ReflectionNamedType) {
            $typeName = $type->getName();
        } elseif ($type instanceof \ReflectionUnionType) {
            foreach ($type->getTypes() as $namedType) {
                if ($namedType instanceof \ReflectionNamedType && $namedType->getName() !== 'null') {
                    $typeName = $namedType->getName();
                    break;
                }
            }
        }

        if ($typeName === null) {
            return $value;
        }

        switch ($typeName) {
            case 'float':
            case 'double':
                if ($value === null || $value === '') {
                    return $allowsNull ? null : ($parameter->isDefaultValueAvailable() ? $parameter->getDefaultValue() : 0.0);
                }

                return is_numeric($value) ? (float) $value : $value;

            case 'int':
            case 'integer':
                if ($value === null || $value === '') {
                    return $allowsNull ? null : ($parameter->isDefaultValueAvailable() ? $parameter->getDefaultValue() : 0);
                }

                return is_numeric($value) ? (int) $value : $value;

            case 'bool':
            case 'boolean':
                if ($value === null || $value === '') {
                    return $allowsNull ? null : ($parameter->isDefaultValueAvailable() ? $parameter->getDefaultValue() : false);
                }
                if (is_bool($value)) {
                    return $value;
                }
                $boolVal = filter_var($value, FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE);

                return $boolVal !== null ? $boolVal : (bool) $value;

            case 'string':
                if ($value === null) {
                    return $allowsNull ? null : '';
                }
                if ($value === '' && $allowsNull) {
                    return null;
                }

                return (string) $value;

            case 'array':
                if ($value === null || $value === '') {
                    return $allowsNull ? null : [];
                }

                return is_array($value) ? $value : [$value];

            default:
                if (is_string($typeName) && class_exists($typeName) && is_subclass_of($typeName, Dto::class)) {
                    if (is_array($value)) {
                        return $typeName::fromArray($value);
                    }
                    if ($value instanceof $typeName) {
                        return $value;
                    }
                }

                return $value;
        }
    }

    /**
     * Convert the DTO to an associative array.
     */
    public function toArray(): array
    {
        $reflection = new ReflectionClass($this);
        $properties = $reflection->getProperties();
        $array = [];

        foreach ($properties as $property) {
            if (! $property->isInitialized($this)) {
                continue;
            }

            $name = $property->getName();
            $value = $property->getValue($this);

            if ($value instanceof Dto) {
                $array[$name] = $value->toArray();
            } elseif (is_array($value)) {
                $array[$name] = array_map(
                    fn ($item) => $item instanceof Dto ? $item->toArray() : $item,
                    $value
                );
            } else {
                $array[$name] = $value;
            }
        }

        return $array;
    }

    /**
     * Return a subset of the DTO array containing only specified keys.
     */
    public function only(array $keys): array
    {
        return array_intersect_key($this->toArray(), array_flip($keys));
    }

    /**
     * Return the DTO array excluding specified keys.
     */
    public function except(array $keys): array
    {
        return array_diff_key($this->toArray(), array_flip($keys));
    }
}
