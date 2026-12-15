<?php

declare(strict_types=1);

namespace Cycle\ORM\PromiseMapper\Tests\Feature\Common\PromiseMapper;

use Cycle\ORM\Options;
use Cycle\ORM\PromiseMapper\PromiseMapper;
use Cycle\ORM\PromiseMapper\Tests\Fixtures\Comment;
use Cycle\ORM\PromiseMapper\Tests\Fixtures\User;
use Cycle\ORM\PromiseMapper\Tests\Support\PromiseMapperTestCase;
use Cycle\ORM\Relation;
use Cycle\ORM\Schema;
use Cycle\ORM\Select;
use Testo\Assert;
use Testo\Lifecycle\BeforeTest;
use Testo\Test;

/**
 * A user loaded with its comments, each comment pointing back to the user: the entities link each other,
 * so only the garbage collector frees them once the heap forgets them, unless the clean unsets the links.
 */
final class RelationCleaningTest extends PromiseMapperTestCase
{
    #[Test]
    public function heapCleanUnsetsRelationsOfBothSides(): void
    {
        $this->withOptions(cleanHeapRelations: true);
        $user = $this->loadUserWithComments();
        $comment = $user->comments[0];
        Assert::same($comment->user, $user);

        $this->orm->getHeap()->clean();

        Assert::false((new \ReflectionProperty(User::class, 'comments'))->isInitialized($user));
        Assert::false((new \ReflectionProperty(Comment::class, 'user'))->isInitialized($comment));
        Assert::same($user->email, 'hello@world.com');
        Assert::same($comment->message, 'msg 1');
    }

    #[Test]
    public function heapCleanFreesLinkedEntitiesWithoutGarbageCollector(): void
    {
        $this->withOptions(cleanHeapRelations: true);

        Assert::null($this->userAfterHeapClean()->get());
    }

    #[Test]
    public function heapCleanKeepsRelationsWithoutOption(): void
    {
        $this->withOptions(cleanHeapRelations: false);

        Assert::notNull($this->userAfterHeapClean()->get());
    }

    #[BeforeTest]
    protected function setUp(): void
    {
        $this->makeTable('user', [
            'id' => 'primary',
            'email' => 'string',
            'balance' => 'float',
        ]);
        $this->getDatabase()->table('user')->insertOne(['email' => 'hello@world.com', 'balance' => 100]);

        $this->makeTable('comment', [
            'id' => 'primary',
            'user_id' => 'integer',
            'message' => 'string',
        ]);
        $this->getDatabase()->table('comment')->insertMultiple(
            ['user_id', 'message'],
            [[1, 'msg 1'], [1, 'msg 2']],
        );

        $this->withSchema(new Schema([
            User::class => [
                Schema::ROLE => 'user',
                Schema::MAPPER => PromiseMapper::class,
                Schema::DATABASE => 'default',
                Schema::TABLE => 'user',
                Schema::PRIMARY_KEY => 'id',
                Schema::COLUMNS => ['id', 'email', 'balance'],
                Schema::SCHEMA => [],
                Schema::RELATIONS => [
                    'comments' => [
                        Relation::TYPE => Relation::HAS_MANY,
                        Relation::TARGET => Comment::class,
                        Relation::LOAD => Relation::LOAD_PROMISE,
                        Relation::SCHEMA => [
                            Relation::CASCADE => true,
                            Relation::INNER_KEY => 'id',
                            Relation::OUTER_KEY => 'user_id',
                        ],
                    ],
                ],
            ],
            Comment::class => [
                Schema::ROLE => 'comment',
                Schema::MAPPER => PromiseMapper::class,
                Schema::DATABASE => 'default',
                Schema::TABLE => 'comment',
                Schema::PRIMARY_KEY => 'id',
                Schema::COLUMNS => ['id', 'user_id', 'message'],
                Schema::SCHEMA => [],
                Schema::RELATIONS => [
                    'user' => [
                        Relation::TYPE => Relation::BELONGS_TO,
                        Relation::TARGET => User::class,
                        Relation::LOAD => Relation::LOAD_PROMISE,
                        Relation::SCHEMA => [
                            Relation::CASCADE => true,
                            Relation::INNER_KEY => 'user_id',
                            Relation::OUTER_KEY => 'id',
                        ],
                    ],
                ],
            ],
        ]));
    }

    private function withOptions(bool $cleanHeapRelations): void
    {
        $this->orm = $this->orm->with(options: (new Options())->withCleanHeapRelations($cleanHeapRelations));
    }

    private function loadUserWithComments(): User
    {
        return (new Select($this->orm, User::class))->load('comments')->wherePK(1)->fetchOne();
    }

    /**
     * Loads the user with its comments, cleans the heap and drops every local reference, with the garbage
     * collector off: the user survives only if a reference cycle holds it.
     *
     * @return \WeakReference<User>
     */
    private function userAfterHeapClean(): \WeakReference
    {
        $enabled = \gc_enabled();
        \gc_disable();
        try {
            $user = $this->loadUserWithComments();
            $reference = \WeakReference::create($user);
            unset($user);
            $this->orm->getHeap()->clean();

            return $reference;
        } finally {
            $enabled and \gc_enable();
        }
    }
}
