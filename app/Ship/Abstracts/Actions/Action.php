<?php

declare(strict_types=1);

namespace App\Ship\Abstracts\Actions;

use App\Ship\Abstracts\Dtos\Dto;
use Illuminate\Container\Container;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator as ValidatorFacade;
use Illuminate\Validation\ValidationException;
use ReflectionMethod;
use ReflectionNamedType;
use Throwable;

abstract class Action
{
    /**
     * Invoke the action as a Laravel single-action controller.
     */
    public function __invoke(Request $request)
    {
        return $this->asController($request);
    }

    /**
     * Create a new instance of the Action via Laravel Service Container.
     */
    public static function make(): static
    {
        return Container::getInstance()->make(static::class);
    }

    /**
     * Execute the Action as an HTTP Controller.
     */
    public function asController(Request $request): mixed
    {
        if (method_exists($this, 'authorize') && ! $this->authorize()) {
            abort(403, 'This action is unauthorized.');
        }

        $args = $this->resolveRunArgs($request);

        if (method_exists($this, 'run')) {
            $result = $this->run(...$args);
        } elseif (method_exists($this, 'handle')) {
            $result = $this->handle(...$args);
        } else {
            return null;
        }

        if ($request->wantsJson() || $request->is('api/*')) {
            if (method_exists($this, 'jsonResponse')) {
                return $this->jsonResponse($result);
            }
        } else {
            if (method_exists($this, 'htmlResponse')) {
                return $this->htmlResponse($result);
            }
        }

        return $result;
    }

    /**
     * Return a standardized HTML / Redirect response.
     */
    public function htmlResponse($data = null)
    {
        return back();
    }

    /**
     * Return a standardized JSON response.
     */
    public function jsonResponse($data = null, $status = 200)
    {
        return response()->json($data, $status);
    }

    /**
     * Resolve action arguments dynamically from the HTTP Request (DTOs + Model Route Binding + Primitive types + Form Requests).
     */
    protected function resolveRunArgs(Request $request): array
    {
        $targetMethod = method_exists($this, 'run') ? 'run' : (method_exists($this, 'handle') ? 'handle' : null);

        if ($targetMethod === null) {
            return [$this->validateRequest($request)];
        }

        $method = new ReflectionMethod($this, $targetMethod);

        if ($method->getNumberOfParameters() === 0) {
            return [];
        }

        $args = [];

        foreach ($method->getParameters() as $param) {
            $paramName = $param->getName();
            $type = $param->getType();

            // Extract all candidate ReflectionNamedType instances (handling named types, union types, intersection types)
            /** @var ReflectionNamedType[] $namedTypes */
            $namedTypes = [];
            if ($type instanceof ReflectionNamedType) {
                $namedTypes = [$type];
            } elseif ($type instanceof \ReflectionUnionType || $type instanceof \ReflectionIntersectionType) {
                foreach ($type->getTypes() as $subType) {
                    if ($subType instanceof ReflectionNamedType) {
                        $namedTypes[] = $subType;
                    }
                }
            }

            // If no types specified, resolve by route parameter or input or default
            if (empty($namedTypes)) {
                $routeVal = $request->route($paramName) ?? $request->input($paramName);
                if ($routeVal !== null) {
                    $args[] = $routeVal;
                } elseif ($param->isDefaultValueAvailable()) {
                    $args[] = $param->getDefaultValue();
                } elseif ($param->allowsNull()) {
                    $args[] = null;
                } else {
                    $args[] = $this->validateRequest($request);
                }

                continue;
            }

            $resolved = false;

            // 1. Model Route Binding (check if any candidate type is an Eloquent Model)
            foreach ($namedTypes as $namedType) {
                $typeName = $namedType->getName();
                if (is_subclass_of($typeName, Model::class)) {
                    $routeValue = $request->route($paramName);

                    if ($routeValue === null) {
                        $baseName = class_basename($typeName);
                        $routeValue = $request->route('id')
                            ?? $request->route(strtolower($baseName))
                            ?? $request->route(str()->snake($baseName))
                            ?? ($baseName === 'PurchaseOrder' ? $request->route('po') : null)
                            ?? $request->input($paramName)
                            ?? $request->input('id');

                        if ($routeValue === null && $request->route()) {
                            $routeParams = $request->route()->parameters();
                            if (count($routeParams) === 1) {
                                $routeValue = reset($routeParams);
                            }
                        }
                    }

                    if ($routeValue instanceof $typeName) {
                        $args[] = $routeValue;
                        $resolved = true;
                        break;
                    } elseif ($routeValue !== null && $routeValue !== '') {
                        $args[] = $typeName::findOrFail($routeValue);
                        $resolved = true;
                        break;
                    }
                }
            }

            if ($resolved) {
                continue;
            }

            // 2. DTO auto-construction
            foreach ($namedTypes as $namedType) {
                $typeName = $namedType->getName();
                if (is_subclass_of($typeName, Dto::class)) {
                    $validatedData = $this->validateRequest($request);
                    $args[] = $typeName::fromArray($validatedData);
                    $resolved = true;
                    break;
                }
            }

            if ($resolved) {
                continue;
            }

            // 3. Request / FormRequest injection
            foreach ($namedTypes as $namedType) {
                $typeName = $namedType->getName();
                if (is_a($typeName, Request::class, true)) {
                    if ($typeName === Request::class || $typeName === get_class($request)) {
                        $args[] = $request;
                    } else {
                        $args[] = Container::getInstance()->make($typeName);
                    }
                    $resolved = true;
                    break;
                }
            }

            if ($resolved) {
                continue;
            }

            // 4. Primitive types (int, string, float, bool)
            foreach ($namedTypes as $namedType) {
                $typeName = $namedType->getName();
                if (in_array($typeName, ['int', 'string', 'float', 'bool'], true)) {
                    $routeVal = $request->route($paramName)
                        ?? $request->route('id')
                        ?? $request->route(strtolower($paramName))
                        ?? $request->input($paramName);

                    if ($routeVal !== null && $routeVal !== '') {
                        if ($typeName === 'int') {
                            $args[] = (int) $routeVal;
                        } elseif ($typeName === 'float') {
                            $args[] = (float) $routeVal;
                        } elseif ($typeName === 'bool') {
                            $args[] = filter_var($routeVal, FILTER_VALIDATE_BOOLEAN);
                        } else {
                            $args[] = (string) $routeVal;
                        }
                        $resolved = true;
                        break;
                    }
                }
            }

            if ($resolved) {
                continue;
            }

            // 5. Raw Array of validated data
            foreach ($namedTypes as $namedType) {
                $typeName = $namedType->getName();
                if ($typeName === 'array') {
                    $inputVal = $request->input($paramName);
                    if (is_array($inputVal)) {
                        $args[] = $inputVal;
                    } else {
                        $args[] = $this->validateRequest($request);
                    }
                    $resolved = true;
                    break;
                }
            }

            if ($resolved) {
                continue;
            }

            // 6. Default value or null fallback
            if ($param->isDefaultValueAvailable()) {
                $args[] = $param->getDefaultValue();
            } elseif ($param->allowsNull()) {
                $args[] = null;
            } else {
                $args[] = $this->validateRequest($request);
            }
        }

        return $args;
    }

    /**
     * Define HTTP validation rules for this action.
     */
    public function rules(): array
    {
        return [];
    }

    /**
     * Prepare or mutate incoming request data before validation runs.
     */
    protected function prepareForValidation(Request $request): void {}

    /**
     * Validate the incoming HTTP Request against rules().
     *
     * @throws ValidationException
     */
    protected function validateRequest(Request $request): array
    {
        $this->prepareForValidation($request);

        $rules = $this->rules();

        if (empty($rules)) {
            return $request->all();
        }

        $messages = method_exists($this, 'messages') ? $this->messages() : [];
        $attributes = method_exists($this, 'attributes') ? $this->attributes() : [];

        $validator = ValidatorFacade::make($request->all(), $rules, $messages, $attributes);

        if ($validator->fails()) {
            throw new ValidationException($validator);
        }

        return $validator->validated();
    }

    /**
     * Execute the Action wrapped inside a Database Transaction automatically.
     *
     * @throws Throwable
     */
    protected function transaction(callable $callback, int $attempts = 1): mixed
    {
        return DB::transaction($callback, $attempts);
    }

    /**
     * Determine if the user is authorized to perform this action.
     */
    public function authorize(): bool
    {
        return true;
    }
}
