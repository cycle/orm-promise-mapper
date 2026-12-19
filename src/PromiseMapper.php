<?php

declare(strict_types=1);

namespace Cycle\ORM\PromiseMapper;

use Cycle\ORM\Mapper\DatabaseMapper;
use Cycle\ORM\Mapper\DisposingMapperInterface;
use Cycle\ORM\Mapper\Traits\SingleTableTrait;
use Cycle\ORM\ORMInterface;
use Cycle\ORM\PromiseMapper\Internal\Hydrator;
use Cycle\ORM\Reference\Promise;
use Cycle\ORM\Reference\ReferenceInterface;
use Cycle\ORM\SchemaInterface;
use Doctrine\Instantiator;

/**
 * Provide the ability to carry data over the specific class instances. Supports table inheritance using
 * hidden entity field.
 */
class PromiseMapper extends DatabaseMapper implements DisposingMapperInterface
{
    use SingleTableTrait;

    /** @var class-string */
    protected string $entity;

    /** @var array<array-key, class-string> Child entity classes by discriminator value. */
    protected array $children = [];

    protected Instantiator\Instantiator $instantiator;
    private readonly Hydrator $hydrator;

    public function __construct(ORMInterface $orm, string $role)
    {
        parent::__construct($orm, $role);

        $this->schema = $orm->getSchema();
        /** @var class-string $entity */
        $entity = $this->schema->define($role, SchemaInterface::ENTITY);
        /** @var array<array-key, class-string>|null $children */
        $children = $this->schema->define($role, SchemaInterface::CHILDREN);
        /** @var string|null $discriminator */
        $discriminator = $this->schema->define($role, SchemaInterface::DISCRIMINATOR);
        $this->entity = $entity;
        $this->children = $children ?? [];
        $this->discriminator = $discriminator ?? $this->discriminator;
        $this->hydrator = new Hydrator(\array_keys($this->relationMap->getRelations()));

        $this->instantiator = new Instantiator\Instantiator();
    }

    #[\Override]
    public function init(array $data, ?string $role = null): object
    {
        /** @psalm-var class-string $class */
        $class = $this->resolveClass($data, $role);

        return $this->instantiator->instantiate($class);
    }

    /**
     * @template T of object
     * @param T $entity
     * @return T
     */
    #[\Override]
    public function hydrate(object $entity, array $data): object
    {
        // Force searching related entities in the Heap
        $relations = $this->relationMap->getRelations();
        foreach ($data as $k => $v) {
            if (!$v instanceof ReferenceInterface || !\array_key_exists($k, $relations)) {
                continue;
            }
            $relation = $relations[$k];
            $relation->resolve($v, false);

            if ($v->hasValue()) {
                /** @var iterable|object|null $value A resolved reference holds the loaded data or entities. */
                $value = $v->getValue();
                $data[$k] = $relation->collect($value);
            } else {
                $data[$k] = new Promise($relation, $v);
            }
        }

        return $this->hydrator->hydrate($entity, $data);
    }

    #[\Override]
    public function extract(object $entity): array
    {
        return $this->hydrator->extract($entity);
    }

    /**
     * Get entity columns.
     */
    #[\Override]
    public function fetchFields(object $entity): array
    {
        $values = \array_intersect_key($this->extract($entity), $this->columns + $this->parentColumns);

        return $values + $this->getDiscriminatorValues($entity);
    }

    #[\Override]
    public function fetchRelations(object $entity): array
    {
        return \array_intersect_key(
            $this->extract($entity),
            $this->relationMap->getRelations(),
        );
    }

    /**
     * Unsets the relations; column values stay. Readonly relation properties keep their value: they cannot be unset.
     */
    #[\Override]
    public function dispose(object $entity): void
    {
        $this->hydrator->unsetRelations($entity);
    }
}
