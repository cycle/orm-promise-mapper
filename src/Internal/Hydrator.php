<?php

declare(strict_types=1);

namespace Cycle\ORM\PromiseMapper\Internal;

use Cycle\ORM\Heap\Node;

/**
 * Copies data between arrays and entity properties of any visibility, private properties of parent
 * classes included. Static properties are never touched.
 *
 * Writes go through {@see \ReflectionProperty::setValue()}, not an assignment in a scope-bound closure:
 * it coerces scalars the way a non-strict assignment does, so a `'1'` from the database still lands in
 * an `int` property, and it initializes a readonly property from outside the declaring class.
 *
 * @internal
 */
final class Hydrator
{
    /** @var array<class-string, array<non-empty-string, \ReflectionProperty>> */
    private array $properties = [];

    /** @var array<class-string, list<array{\Closure(object, list<non-empty-string>): void, list<non-empty-string>}>> */
    private array $unsetters = [];

    /**
     * @param list<non-empty-string> $relations Names of the properties {@see unsetRelations()} unsets.
     */
    public function __construct(
        private readonly array $relations = [],
    ) {}

    /**
     * Unsets the relation properties, private ones of parent classes included, so the entity no longer holds
     * the entities they referenced. Names without a matching property are skipped, and so are readonly and
     * virtual properties, which cannot be unset.
     */
    public function unsetRelations(object $entity): void
    {
        foreach ($this->unsetters($entity::class) as [$unsetter, $scoped]) {
            $unsetter($entity, $scoped);
        }
    }

    /**
     * Keys without a matching property are skipped, and so are readonly properties that already hold
     * an equal value: the ORM writes back the values it has just stored, a constructor-set one
     * included, and a value typecast from `RETURNING` comes back as a new instance. Equality is the
     * ORM's own change detection ({@see Node::compare()}), so what it would not store as a change is
     * not a conflict here. A different value throws, so the entity never drifts from the stored row
     * (e.g. a constructor-set `null` id after the database generated one).
     *
     * @template T of object
     * @param T $entity
     * @param array<array-key, mixed> $data
     * @return T
     * @throws \Error When a readonly property already holds a different value.
     */
    public function hydrate(object $entity, array $data): object
    {
        $properties = $this->properties($entity::class);
        /** @var mixed $value */
        foreach ($data as $name => $value) {
            $property = \is_string($name) ? $properties[$name] ?? null : null;
            if ($property === null || $property->isReadOnly() && $property->isInitialized($entity)
                && Node::compare($property->getValue($entity), $value) === 0) {
                continue;
            }

            $property->setValue($entity, $value);
        }

        return $entity;
    }

    /**
     * Uninitialized, virtual and dynamic properties are left out: none of them holds stored state.
     *
     * @return array<non-empty-string, mixed>
     */
    public function extract(object $entity): array
    {
        $result = [];
        foreach ($this->properties($entity::class) as $name => $property) {
            if ($property->isInitialized($entity) && !self::isVirtual($property)) {
                /** @var mixed */
                $result[$name] = $property->getValue($entity);
            }
        }

        return $result;
    }

    /**
     * Virtual properties exist since PHP 8.4, and so does the method telling them apart; the version
     * gate has no mutant a single PHP version could kill.
     *
     * @infection-ignore-all
     */
    private static function isVirtual(\ReflectionProperty $property): bool
    {
        return \PHP_VERSION_ID >= 80400 && $property->isVirtual();
    }

    /**
     * @param class-string $class
     * @return array<non-empty-string, \ReflectionProperty>
     */
    private static function collectProperties(string $class): array
    {
        $hierarchy = [];
        for ($reflection = new \ReflectionClass($class); $reflection !== false; $reflection = $reflection->getParentClass()) {
            $hierarchy[] = $reflection;
        }

        $properties = [];
        // From the root class down: a child's property replaces a parent's private one of the same name
        // and keeps its position, so the order is parent-first like the object's own layout.
        foreach (\array_reverse($hierarchy) as $reflection) {
            foreach ($reflection->getProperties() as $property) {
                if (!$property->isStatic() && $property->class === $reflection->name) {
                    $properties[$property->getName()] = $property;
                }
            }
        }

        return $properties;
    }

    /**
     * One unsetter per declaring class: a private property can only be unset in the scope of the class
     * that declares it.
     *
     * @param class-string $class
     * @return list<array{\Closure(object, list<non-empty-string>): void, list<non-empty-string>}>
     */
    private function collectUnsetters(string $class): array
    {
        $properties = $this->properties($class);
        $byScope = [];
        foreach ($this->relations as $name) {
            $property = $properties[$name] ?? null;
            if ($property !== null && !$property->isReadOnly() && !self::isVirtual($property)) {
                $byScope[$property->class][] = $name;
            }
        }

        $unsetters = [];
        foreach ($byScope as $scope => $scopedNames) {
            $unsetter = \Closure::bind(
                /** @param list<non-empty-string> $names */
                static function (object $entity, array $names): void {
                    foreach ($names as $name) {
                        unset($entity->{$name});
                    }
                },
                null,
                $scope,
            );
            \assert($unsetter !== null);
            $unsetters[] = [$unsetter, $scopedNames];
        }

        return $unsetters;
    }

    /**
     * Dropping the cache changes nothing a test can observe, only the cost.
     *
     * @infection-ignore-all
     * @param class-string $class
     * @return list<array{\Closure(object, list<non-empty-string>): void, list<non-empty-string>}>
     */
    private function unsetters(string $class): array
    {
        return $this->unsetters[$class] ??= $this->collectUnsetters($class);
    }

    /**
     * Dropping the cache changes nothing a test can observe, only the cost.
     *
     * @infection-ignore-all
     * @param class-string $class
     * @return array<non-empty-string, \ReflectionProperty>
     */
    private function properties(string $class): array
    {
        return $this->properties[$class] ??= self::collectProperties($class);
    }
}
