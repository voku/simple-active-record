<?php

declare(strict_types=1);

require_once __DIR__ . '/FoobarUser.php';
require_once __DIR__ . '/FoobarContact.php';
require_once __DIR__ . '/FoobarUserContactJoin.php';

use tests\FoobarContact;
use tests\FoobarUser;
use tests\FoobarUserContactJoin;
use voku\db\DB;

/**
 * Class ActiveRecordTest
 *
 * @internal
 */
final class ActiveRecordTest extends \PHPUnit\Framework\TestCase
{
    /**
     * @var DB
     */
    private $db;

    protected function setUp(): void
    {
        parent::setUp();

        $this->db = DB::getInstance(
            'localhost',
            'root',
            '',
            'mysql_test',
            3306,
            'utf8',
            false,
            true
        );
    }

    public function testInit()
    {
        $result = [];

        $result[] = $this->db->query(
            'CREATE TABLE IF NOT EXISTS user (
                id INTEGER NOT NULL AUTO_INCREMENT,
                name TEXT,
                password TEXT,
                PRIMARY KEY (id)
            );'
        );

        $result[] = $this->db->query(
            'CREATE TABLE IF NOT EXISTS contact (
                id INTEGER NOT NULL AUTO_INCREMENT,
                user_id INTEGER,
                email TEXT,
                address TEXT,
                PRIMARY KEY (id)
            );'
        );

        static::assertNotContains(false, $result);
    }

    /**
     * @depends testInit
     */
    public function testInsertUser(): FoobarUser
    {
        $user = new FoobarUser();
        $user->name = 'demo';
        $user->password = \md5('demo');

        static::assertSame('demo', $user->get('name'));
        static::assertSame('demo', $user->name);

        $id = $user->insert();

        static::assertGreaterThan(0, $user->id);
        static::assertGreaterThan(0, $id);
        static::assertSame($id, $user->getPrimaryKey());

        static::assertSame('demo', $user->get('name'));
        static::assertSame('demo', $user->name);

        return $user;
    }

    /**
     * @depends testInit
     */
    public function testInsertUserV2(): FoobarUser
    {
        $user = FoobarUser::fetchEmpty();
        $user->name = 'demo';
        $user->password = \md5('demo');

        static::assertSame('demo', $user->get('name'));
        static::assertSame('demo', $user->name);

        $id = $user->insert();

        static::assertGreaterThan(0, $user->id);
        static::assertGreaterThan(0, $id);
        static::assertSame($id, $user->getPrimaryKey());

        static::assertSame('demo', $user->get('name'));
        static::assertSame('demo', $user->name);

        return $user;
    }

    /**
     * @depends testInit
     */
    public function testInsertUserTypeFail()
    {
        $this->expectException(\TypeError::class);
        $this->expectExceptionMessage('Invalid type: expected "password" to be of type {string}, instead got value "0" (0) with type {integer}.');

        $user = FoobarUser::fetchEmpty();
        $user->name = 'demo';
        $user->password = 0;

        static::assertSame('demo', $user->get('name'));
        static::assertSame('demo', $user->name);

        $user->insert();
    }

    /**
     * @depends testInsertUser
     *
     * @param FoobarUser $user
     *
     * @return FoobarUser
     */
    public function testEditUser($user): FoobarUser
    {
        $user->name = 'demo1';
        $user->password = \md5('demo1');
        $user->update();
        static::assertGreaterThan(0, $user->id);

        return $user;
    }

    /**
     * @depends testInsertUser
     *
     * @param FoobarUser $user
     *
     * @return FoobarContact
     */
    public function testInsertContact($user): FoobarContact
    {
        $contact = new FoobarContact();
        $contact->address = 'test';
        $contact->email = 'test@demo.com';
        $contact->user_id = $user->id;
        $contact->insert();
        static::assertGreaterThan(0, $contact->id);

        return $contact;
    }

    /**
     * @depends testInsertContact
     *
     * @param FoobarContact $contact
     *
     * @return FoobarContact
     */
    public function testEditContact($contact): FoobarContact
    {
        $contact->address = 'test1';
        $contact->email = 'test1@demo.com';
        $contact->update();
        static::assertGreaterThan(0, $contact->id);

        return $contact;
    }

    /**
     * @depends testInsertContact
     *
     * @param FoobarContact $contact
     *
     * @return mixed
     */
    public function testRelations($contact)
    {
        static::assertSame($contact->user->id, $contact->user_id);
        static::assertSame($contact->user->contact->id, $contact->id);
        static::assertSame($contact->user->contacts[0]->id, $contact->id);
        static::assertGreaterThan(0, \count($contact->user->contacts));

        return $contact;
    }

    /**
     * @depends testRelations
     *
     * @param FoobarContact $contact
     *
     * @return mixed
     */
    public function testRelationsBackRef($contact)
    {
        static::assertNotSame($contact->user->contact, $contact);
        static::assertSame($contact->user_with_backref->contact, $contact);
        $user = $contact->user;
        static::assertNotSame($user->contacts[0]->user, $user);
        /** @noinspection PhpNonStrictObjectEqualityInspection */
        static::assertEquals($user->contacts_with_backref[0]->user, $user);

        return $contact;
    }

    /**
     * @depends testInsertContact
     *
     * @param FoobarContact $contact
     */
    public function testJoin($contact)
    {
        $user = new FoobarUserContactJoin();
        $user->select('*, c.email, c.address')->join('contact as c', 'c.user_id = ' . $contact->user_id)->fetch();

        // email and address will stored in user data array.
        static::assertSame($contact->user_id, $user->id);
        static::assertSame($contact->email, $user->email);
        static::assertSame($contact->address, $user->address);
    }

    /**
     * @depends testInsertContact
     *
     * @param FoobarContact $contact
     */
    public function testFetch($contact)
    {
        $user = new FoobarUser();
        /** @noinspection UnusedFunctionResultInspection */
        $user->fetch($contact->user_id);
        static::assertInstanceOf(FoobarUser::class, $user);

        // name etc. will stored in user data array.
        static::assertSame($contact->user_id, $user->id);
        static::assertSame($contact->user_id, $user->getPrimaryKey());
        static::assertSame('demo1', $user->name);
    }

    /**
     * @depends testInsertContact
     *
     * @param FoobarContact $contact
     */
    public function testFetchAll($contact)
    {
        $users = (new FoobarUser())->fetchAll();

        $found = false;
        $userForTesting = null;

        foreach ($users as $userTmp) {
            if ($userTmp->getPrimaryKey() === $contact->user_id) {
                $found = true;
                $userForTesting = clone $userTmp;
            }
        }

        // repeat the loop (test the generator re-usage)
        foreach ($users as $userTmp) {
            if ($userTmp->getPrimaryKey() === $contact->user_id) {
                $found = true;
                $userForTesting = clone $userTmp;
            }
        }

        $names = $users->getColumn('name')->getArray();
        static::assertSame(['demo1', 'demo'], $names);

        // name etc. will stored in user data array.
        static::assertTrue($found);
        static::assertSame($contact->user_id, $userForTesting->id);
        static::assertSame($contact->user_id, $userForTesting->getPrimaryKey());
        static::assertSame('demo1', $userForTesting->name);
    }

    /**
     * @depends testInsertContact
     *
     * @param FoobarContact $contact
     */
    public function testFetchOneByQuery($contact)
    {
        $user = new FoobarUser();
        $sql = 'SELECT * FROM user WHERE id = ' . (int) $contact->user_id;
        /** @noinspection UnusedFunctionResultInspection */
        $user->fetchOneByQuery($sql);
        static::assertInstanceOf(FoobarUser::class, $user);

        // name etc. will stored in user data array.
        static::assertSame($contact->user_id, $user->id);
        static::assertSame($contact->user_id, $user->getPrimaryKey());
        static::assertSame('demo1', $user->name);

        // ---

        $user = new FoobarUser();
        $sql = 'SELECT * FROM user WHERE id = ' . -1;
        $newUser = $user->fetchOneByQuery($sql);
        static::assertInstanceOf(FoobarUser::class, $user);
        static::assertNull($newUser);
    }

    /**
     * @depends testInsertContact
     *
     * @param FoobarContact $contact
     */
    public function testFetchOneByQueryOrThrowException($contact)
    {
        $user = new FoobarUser();
        $sql = 'SELECT * FROM user WHERE id = ' . (int) $contact->user_id;
        /** @noinspection UnusedFunctionResultInspection */
        $user->fetchOneByQueryOrThrowException($sql);
        static::assertInstanceOf(FoobarUser::class, $user);

        // name etc. will stored in user data array.
        static::assertSame($contact->user_id, $user->id);
        static::assertSame($contact->user_id, $user->getPrimaryKey());
        static::assertSame('demo1', $user->name);
    }

    /**
     * @depends testInsertContact
     *
     * @param FoobarContact $contact
     */
    public function testFetchOneByQueryOrThrowExceptionFail($contact)
    {
        $this->expectException(\voku\db\exceptions\FetchOneButFoundNone::class);

        $user = new FoobarUser();
        $sql = 'SELECT * FROM user WHERE id = ' . -1;
        $newUser = $user->fetchOneByQueryOrThrowException($sql);
        static::assertInstanceOf(FoobarUser::class, $user);
        static::assertNull($newUser);
    }

    /**
     * @depends testInsertContact
     *
     * @param FoobarContact $contact
     */
    public function testFetchManyByQuery($contact)
    {
        $user = new FoobarUser();
        $sql = 'SELECT * FROM user WHERE id >= ' . (int) $contact->user_id;
        $users = $user->fetchManyByQuery($sql);

        $found = false;
        $userForTesting = null;
        foreach ($users->getGenerator() as $userTmp) {
            if ($userTmp->getPrimaryKey() === $contact->user_id) {
                $found = true;
                $userForTesting = clone $userTmp;
            }
        }

        // name etc. will stored in user data array.
        static::assertTrue($found);
        static::assertSame($contact->user_id, $userForTesting->id);
        static::assertSame($contact->user_id, $userForTesting->getPrimaryKey());
        static::assertSame('demo1', $userForTesting->name);
    }

    /**
     * @depends testInsertContact
     *
     * @param FoobarContact $contact
     */
    public function testFetchById($contact)
    {
        $user = new FoobarUser();
        /** @noinspection UnusedFunctionResultInspection */
        $user->fetchById($contact->user_id);

        // name etc. will stored in user data array.
        static::assertSame($contact->user_id, $user->id);
        static::assertSame($contact->user_id, $user->getPrimaryKey());
        static::assertSame('demo1', $user->name);
        static::assertSame('demo1', $user->get('name'));
    }

    /**
     * @depends testInsertUser
     *
     * @param FoobarUser $user
     */
    public function testCopy($user)
    {
        $userCopy = $user->copy(true);

        // name etc. will stored in user data array.
        static::assertNotSame($userCopy, $user);
        static::assertNotSame($user->id, $userCopy->id);
        static::assertNotSame($user->getPrimaryKey(), $userCopy->getPrimaryKey());
        // the copy is inserted with a new auto-increment id
        static::assertGreaterThan($user->id, $userCopy->id);
        static::assertSame($user->name, $userCopy->name);
    }

    public function testFetchByIdFail()
    {
        $this->expectException(\voku\db\exceptions\FetchingException::class);

        $userNon = new FoobarUser();
        /** @noinspection UnusedFunctionResultInspection */
        $userNon->fetchById(-1);
    }

    /**
     * @depends testInsertContact
     *
     * @param FoobarContact $contact
     */
    public function testFetchByIds($contact)
    {
        $users = (new FoobarUser())->fetchByIds([$contact->user_id, $contact->user_id - 1]);

        $found = false;
        $userForTesting = null;
        foreach ($users as $userTmp) {
            if ($userTmp->getPrimaryKey() === $contact->user_id) {
                $found = true;
                $userForTesting = clone $userTmp;
            }
        }

        // name etc. will stored in user data array.
        static::assertTrue($found);
        static::assertSame($contact->user_id, $userForTesting->id);
        static::assertSame($contact->user_id, $userForTesting->getPrimaryKey());
        static::assertSame('demo1', $userForTesting->name);
    }

    /**
     * @depends testInsertContact
     *
     * @param FoobarContact $contact
     */
    public function testFetchByIdsFail($contact)
    {
        $users = (new FoobarUser())->fetchByIds([-1, -2]);

        $found = false;
        $userForTesting = null;
        foreach ($users as $userTmp) {
            if ($userTmp->getPrimaryKey() === $contact->user_id) {
                $found = true;
            }
        }

        static::assertFalse($found);
    }

    /**
     * @depends testInsertContact
     *
     * @param FoobarContact $contact
     */
    public function testFetchByIdsPrimaryKeyAsArrayIndex($contact)
    {
        $users = (new FoobarUser())->fetchByIdsPrimaryKeyAsArrayIndex([$contact->user_id, $contact->user_id - 1]);

        $found = false;
        $userForTesting = null;
        foreach ($users as $userId => $userTmp) {
            if (
                $userId === $contact->user_id
                &&
                $userTmp->getPrimaryKey() === $contact->user_id
            ) {
                $found = true;
                $userForTesting = clone $userTmp;
            }
        }

        // name etc. will stored in user data array.
        static::assertTrue($found);
        static::assertSame($contact->user_id, $userForTesting->id);
        static::assertSame($contact->user_id, $userForTesting->getPrimaryKey());
        static::assertSame('demo1', $userForTesting->name);

        // again, so we can test "Cannot traverse an already closed generator"

        $found = false;
        $userForTesting = null;
        foreach ($users as $userId => $userTmp) {
            if (
                $userId === $contact->user_id
                &&
                $userTmp->getPrimaryKey() === $contact->user_id
            ) {
                $found = true;
                $userForTesting = clone $userTmp;
            }
        }

        // name etc. will stored in user data array.
        static::assertTrue($found);
        static::assertSame($contact->user_id, $userForTesting->id);
        static::assertSame($contact->user_id, $userForTesting->getPrimaryKey());
        static::assertSame('demo1', $userForTesting->name);
    }

    /**
     * @depends testInsertContact
     *
     * @param FoobarContact $contact
     */
    public function testFetchByIdIfExists($contact)
    {
        $user = new FoobarUser();
        $result = $user->fetchByIdIfExists($contact->user_id);

        // name etc. will stored in user data array.
        static::assertSame($user, $result);
        static::assertSame($contact->user_id, $user->id);
        static::assertSame($contact->user_id, $user->getPrimaryKey());
        static::assertSame('demo1', $user->name);
    }

    public function testFetchByIdIfExistsFail()
    {
        $userNon = new FoobarUser();
        $result = $userNon->fetchByIdIfExists(-1);

        // name etc. will not stored in user data array.
        static::assertNull($result);
        static::assertNull($userNon->id);
        static::assertNull($userNon->id);
        static::assertNull($userNon->getPrimaryKey());
        static::assertNull($userNon->name);
    }

    /**
     * @depends testInsertContact
     *
     * @param FoobarContact $contact
     */
    public function testFetchByHashIdIfExists($contact)
    {
        $user = new FoobarUser();
        $result = $user->fetchByHashIdIfExists($contact->convertIdIntoHashId($contact->user_id));

        // name etc. will stored in user data array.
        static::assertSame($user, $result);
        static::assertSame($contact->user_id, $user->id);
        static::assertSame($contact->user_id, $user->getPrimaryKey());
        static::assertSame('demo1', $user->name);
    }

    public function testFetchByHashIdIfExistsFail()
    {
        $userNon = new FoobarUser();
        $result = $userNon->fetchByHashIdIfExists(-1);

        // name etc. will not stored in user data array.
        static::assertNull($result);
        static::assertNull($userNon->id);
        static::assertNull($userNon->id);
        static::assertNull($userNon->getPrimaryKey());
        static::assertNull($userNon->name);
    }

    /**
     * @depends testInsertContact
     *
     * @param FoobarContact $contact
     */
    public function testOrder($contact)
    {
        $user = new FoobarUser();
        $user->where('id = ' . $contact->user_id)->orderBy('id DESC', 'name ASC')->limit(2, 1)->fetch();

        // email and address will stored in user data array.
        static::assertSame($contact->user_id, $user->id);
        static::assertSame($contact->user_id, $user->getPrimaryKey());
        static::assertSame('demo1', $user->name);

        // ---

        $user = new FoobarUser();
        $user->whereEscape(['id' => $contact->user_id])->orderBy('id DESC', 'name ASC')->limit(2, 1)->fetch();

        // email and address will stored in user data array.
        static::assertSame($contact->user_id, $user->id);
        static::assertSame($contact->user_id, $user->getPrimaryKey());
        static::assertSame('demo1', $user->name);

        // ---

        $user = new FoobarUser();
        $where = [
            'id ='           => $contact->user_id,
            'id >='          => $contact->user_id,
            'name NOT LIKE'  => '%öäü123',
        ];
        $user->whereEscape($where)->orderBy('id DESC', 'name ASC')->limit(2, 1)->fetch();

        // email and address will stored in user data array.
        static::assertSame($contact->user_id, $user->id);
        static::assertSame($contact->user_id, $user->getPrimaryKey());
        static::assertSame('demo1', $user->name);

    }

    /**
     * @depends testInsertContact
     *
     * @param FoobarContact $contact
     */
    public function testGroup($contact)
    {
        $users = (new FoobarUser())->select('count(1) as count')->groupBy('name')->fetchAll();

        foreach ($users as $userTmp) {
            static::assertInstanceOf(FoobarUser::class, $userTmp);
        }
    }

    /**
     * @depends testInsertContact
     */
    public function testQuery()
    {
        $user = new FoobarUser();
        $user->isNotNull('id')->eq('id', 1)->lt('id', 2)->gt('id', 0)->fetch();
        static::assertGreaterThan(0, $user->id);
        static::assertSame([], $user->getDirty());
        $user->name = 'testname';
        static::assertSame(['name' => 'testname'], $user->getDirty());
        $name = $user->name;
        static::assertSame('testname', $name);
        static::assertSame(['name' => 'testname'], $user->getDirty());
        $user->reset()->isNotNull('id')->eq('id', 'aaa"')->wrap()->lt('id', 2)->gt('id', 0)->wrap('OR')->fetch();
        static::assertGreaterThan(0, $user->id);
        $user->reset()->isNotNull('id')->between('id', [0, 2])->fetch();
        static::assertGreaterThan(0, $user->id);
    }

    /**
     * @depends testInit
     */
    public function testQuotesAndBackslashesRoundTrip()
    {
        $name = 'O\'Reilly "quote" back\\slash';

        $user = new FoobarUser();
        $user->name = $name;
        $user->password = 'x"y';

        // the dirty data are not escaped
        static::assertSame($name, $user->name);
        static::assertSame(['name' => $name, 'password' => 'x"y'], $user->getDirty());

        $id = $user->insert();
        static::assertGreaterThan(0, $id);

        // insert: stored as it was set
        $row = $this->db->select('user', ['id' => $id])->fetchArray();
        static::assertSame($name, $row['name']);
        static::assertSame('x"y', $row['password']);

        $userFetched = (new FoobarUser())->fetch($id);
        static::assertSame($name, $userFetched->name);

        // where: "eq" and "in" find the stored value
        static::assertSame($id, (new FoobarUser())->eq('name', $name)->fetch()->id);
        static::assertSame($id, (new FoobarUser())->in('name', [$name, 'foo"bar'])->fetch()->id);

        // update: stored as it was set
        $nameUpdated = 'updated "quote" \\\\ back\\slash';
        $userFetched->name = $nameUpdated;
        static::assertSame(1, $userFetched->update());
        static::assertSame($nameUpdated, (new FoobarUser())->fetch($id)->name);

        // primary key: set via "setPrimaryKey()"
        $user = new FoobarUser();
        $user->setPrimaryKey($id + 1000);
        $user->name = $name;
        $user->password = 'x"y';
        static::assertSame($id + 1000, $user->insert());
        static::assertSame($name, (new FoobarUser())->fetch($id + 1000)->name);
    }

    /**
     * The value "or" must not change how the condition is concatenated.
     *
     * @depends testInit
     */
    public function testOrAsConditionValue()
    {
        $ids = [];
        foreach (['or', 'OR', 'and', 'foo'] as $name) {
            $user = new FoobarUser();
            $user->name = $name;
            $user->password = 'or-as-value';
            $ids[$name] = $user->insert();
        }

        $fetchIds = static function (FoobarUser $user): array {
            $idsTmp = [];
            foreach ($user->orderBy('id ASC')->fetchAll() as $userTmp) {
                $idsTmp[] = $userTmp->id;
            }

            return $idsTmp;
        };
        $newUser = static function () use ($ids): FoobarUser {
            return (new FoobarUser())->eq('id', $ids['foo']);
        };

        // the first condition only matches "foo"
        foreach (['or', 'OR', 'oR'] as $value) {
            foreach (['equal', 'eq', 'like', 'greaterThan', 'gt', 'greaterThanOrEqual', 'ge', 'gte'] as $method) {
                static::assertSame([], $fetchIds($newUser()->{$method}('name', $value)), $method . ': ' . $value);
            }
            foreach (['notEqual', 'ne', 'lessThan', 'lt', 'lessThanOrEqual', 'le', 'lte'] as $method) {
                static::assertSame([$ids['foo']], $fetchIds($newUser()->{$method}('name', $value)), $method . ': ' . $value);
            }
        }

        // the value itself is still found
        static::assertSame($ids['or'], (new FoobarUser())->eq('id', $ids['or'])->eq('name', 'or')->fetch()->id);

        // also inside of "wrap()"
        static::assertSame([], $fetchIds($newUser()->wrap()->eq('password', 'or-as-value')->eq('name', 'or')->wrap('AND')));

        // the operator is the third argument
        $user = $newUser();
        $user->__call('eq', ['name', 'and', 'or']);
        static::assertSame([$ids['and'], $ids['foo']], $fetchIds($user));

        $user = $newUser();
        $user->__call('eq', ['name', 'or', 'AND']);
        static::assertSame([], $fetchIds($user));

        $user = $newUser();
        $user->__call('in', ['name', ['and'], 'OR']);
        static::assertSame([$ids['and'], $ids['foo']], $fetchIds($user));

        foreach ($ids as $id) {
            static::assertTrue((new FoobarUser())->delete($id));
        }
    }

    /**
     * An empty ID, e.g. from a form, is not the same as no ID.
     */
    public function testEmptyIdIsNotTheFirstRecord()
    {
        $id = (new FoobarUser())->fetch()->id;
        static::assertSame($id, (new FoobarUser())->fetch(null)->id);

        foreach (['', '0', 0, 0.0, false] as $emptyId) {
            static::assertFalse((new FoobarUser())->fetch($emptyId));
            static::assertNull((new FoobarUser())->fetchByIdIfExists($emptyId));

            try {
                (new FoobarUser())->fetchById($emptyId);
                static::fail('A record was found for the ID: ' . \var_export($emptyId, true));
            } catch (\voku\db\exceptions\FetchingException $e) {
                static::assertSame("No row with primary key '{$emptyId}' in table 'user'.", $e->getMessage());
            }
        }

        // "convertIdIntoHashId()" does not create a hash for the ID 0, but it can be decoded
        $user = new class() extends \voku\db\ActiveRecord {
            public $table = 'user';

            public function getHashIdOfZero(): string
            {
                return $this->prepareHashids()->encode(0);
            }
        };
        static::assertNull($user->fetchByHashIdIfExists($user->getHashIdOfZero()));
    }

    /**
     * An empty list of IDs is not the same as no list.
     */
    public function testEmptyIdListIsNotAllRecords()
    {
        $id = (new FoobarUser())->fetch()->id;
        $count = \count((new FoobarUser())->fetchAll());
        static::assertGreaterThan(1, $count);

        foreach (['fetchAll', 'yieldAll', 'fetchByIds', 'fetchByIdsPrimaryKeyAsArrayIndex'] as $method) {
            $user = new FoobarUser();
            $user->eq('id', $id);

            $users = $user->{$method}([]);
            static::assertInstanceOf(\voku\db\CollectionActiveRecord::class, $users, $method);
            static::assertCount(0, $users, $method);

            // the conditions are gone, as with other IDs
            static::assertCount($count, $user->fetchAll(), $method);
        }

        static::assertCount($count, (new FoobarUser())->fetchAll(null));
        static::assertCount($count, (new FoobarUser())->yieldAll());
    }

    /**
     * MySQL compares a text with an unquoted number as numbers, so 0 and false would match almost every text.
     */
    public function testNumbersAndBooleansAreComparedAsText()
    {
        $newToken = static function () {
            return new class() extends \voku\db\ActiveRecord {
                public $table = 'test_token';

                public $primaryKeyName = 'token';
            };
        };
        $tokens = static function (\voku\db\ActiveRecord $query): array {
            $return = [];
            foreach ($query->orderBy('id')->fetchAll() as $row) {
                $return[] = (int) $row->id;
            }

            return $return;
        };

        static::assertNotFalse($this->db->query('CREATE TEMPORARY TABLE test_token (
            token VARCHAR(40) NOT NULL PRIMARY KEY,
            id INT NOT NULL,
            price DECIMAL(10,2) NOT NULL,
            size DOUBLE NOT NULL,
            is_active BIT(1) NOT NULL
        )'));

        try {
            static::assertNotFalse($this->db->query("INSERT INTO test_token VALUES
                ('abc', 1, 1.50, 0.25, b'1'),
                ('5xyz', 2, 2, -3, b'0'),
                ('7', 3, 0, 0, b'0')
            "));

            foreach ([0, false, 5, 5.0] as $value) {
                $message = \var_export($value, true);
                static::assertFalse($newToken()->fetch($value), $message);
                static::assertNull($newToken()->fetchByIdIfExists($value), $message);
                static::assertCount(0, $newToken()->fetchByIds([$value]), $message);
                static::assertSame([], $tokens($newToken()->eq('token', $value)), $message);
                static::assertSame([], $tokens($newToken()->eq('token', [$value])), $message);
                static::assertSame([], $tokens($newToken()->in('token', [$value, [$value]])), $message);
                static::assertSame([1, 2, 3], $tokens($newToken()->ne('token', $value)), $message);
                static::assertSame([1, 2, 3], $tokens($newToken()->notIn('token', [$value])), $message);
                static::assertSame([3], $tokens($newToken()->eq('id', 3)->eq('token', 7)), $message);
                static::assertSame([3], $tokens($newToken()->eq('token', $value)->__call('eq', ['id', 3, 'or'])), $message);
            }

            // "update()" and "delete()" only use the row with the same text
            $token = $newToken();
            $token->token = 'new';
            $token->resetDirty();
            $token->token = 0;
            $token->resetDirty();
            $token->id = 99;
            $token->update();
            $token->delete();
            static::assertSame([1, 2, 3], $tokens($newToken()));

            // conditions before the new values: also in "simple-mysqli" 8.4, that replaces parameters in the order of the SQL
            $token = $newToken()->fetch('7');
            $token->eq('id', 3)->ne('price', 9)->eq('is_active', false);
            $token->size = '1.5';
            static::assertSame(1, $token->update());
            static::assertSame([3], $tokens($newToken()->eq('size', 1.5)));

            // the same text
            static::assertSame(3, (int) $newToken()->fetch(7)->id);

            // number columns
            static::assertSame([2], $tokens($newToken()->eq('id', 2)));
            static::assertSame([2], $tokens($newToken()->eq('id', 2.0)));
            static::assertSame([1], $tokens($newToken()->eq('id', true)));
            static::assertSame([1, 3], $tokens($newToken()->in('id', [1, 3])));
            static::assertSame([2], $tokens($newToken()->notIn('id', [1, 3])));
            static::assertSame([1], $tokens($newToken()->eq('price', 1.5)));
            static::assertSame([2], $tokens($newToken()->eq('price', 2)));
            static::assertSame([1], $tokens($newToken()->eq('size', 0.25)));
            static::assertSame([2], $tokens($newToken()->eq('size', -3)));
            static::assertSame([1], $tokens($newToken()->eq('is_active', 1)));
            static::assertSame([1], $tokens($newToken()->eq('is_active', true)));
            static::assertSame([2, 3], $tokens($newToken()->eq('is_active', false)));
            static::assertSame([2, 3], $tokens($newToken()->gt('id', 1)));
            static::assertSame([1, 2], $tokens($newToken()->between('id', [1, 2])));

            // the array of the caller is not changed, also if it contains a reference
            $ids = [1, 2];
            foreach ($ids as &$id) {
                ++$id;
            }
            static::assertSame([2, 3], $tokens($newToken()->in('id', $ids)));
            static::assertSame([2, 3], $ids);
            unset($id);

            // new values are still numbers, e.g. "'1'" is too long for a "BIT(1)"-column
            $token = $newToken()->fetch('5xyz');
            $token->is_active = 1;
            static::assertSame(1, $token->update());
            $token = $newToken()->fetch('7');
            $token->is_active = true;
            static::assertSame(1, $token->update());
            static::assertSame([1, 2, 3], $tokens($newToken()->eq('is_active', true)));
        } finally {
            $this->db->query('DROP TEMPORARY TABLE test_token');
        }
    }

    /**
     * As text, these numbers would match other rows: MySQL compares them as DOUBLE or uses 0.
     */
    public function testLargeAndInfiniteNumbersDoNotMatchOtherRows()
    {
        $newRow = static function () {
            return new class() extends \voku\db\ActiveRecord {
                public $table = 'test_large';
            };
        };
        $ids = static function (\voku\db\ActiveRecord $query): array {
            $return = [];
            foreach ($query->orderBy('id')->fetchAll() as $row) {
                $return[] = (int) $row->id;
            }

            return $return;
        };
        // the same number as DOUBLE
        $first = 9007199254740992;
        $second = 9007199254740993;

        foreach (['DECIMAL(30,0) NOT NULL', 'BIGINT NOT NULL', 'BIGINT NOT NULL, KEY (number)'] as $type) {
            static::assertNotFalse($this->db->query('CREATE TEMPORARY TABLE test_large (id INT NOT NULL, number ' . $type . ')'));

            try {
                static::assertNotFalse($this->db->query("INSERT INTO test_large VALUES (1, {$first}), (2, {$second}), (3, 5), (4, -{$first}), (5, -{$second}), (6, 0)"));

                static::assertSame([1], $ids($newRow()->eq('number', $first)), $type);
                static::assertSame([2, 3, 4, 5, 6], $ids($newRow()->ne('number', $first)), $type);
                static::assertSame([1, 3], $ids($newRow()->in('number', [$first, 5])), $type);
                static::assertSame([1, 3], $ids($newRow()->in('number', [[$first], 5])), $type);
                static::assertSame([1], $ids($newRow()->in('number', [$first, null])), $type);
                static::assertSame([4], $ids($newRow()->in('number', [-$first, 7])), $type);
                static::assertSame([2, 4, 5, 6], $ids($newRow()->notIn('number', [$first, 5])), $type);

                foreach ([\INF, -\INF, \NAN] as $notFinite) {
                    foreach ([$notFinite, [$notFinite]] as $value) {
                        try {
                            $newRow()->eq('number', $value);
                            static::fail('This number can not be compared.');
                        } catch (\voku\db\exceptions\ActiveRecordException $e) {
                            static::assertSame('An infinite number or "NAN" can not be compared.', $e->getMessage());
                        }
                    }
                }
            } finally {
                $this->db->query('DROP TEMPORARY TABLE test_large');
            }
        }
    }

    /**
     * The message can end up in a log, so it must not contain the records: they know the login of the database.
     */
    public function testFoundMultipleMessageWithoutRecords()
    {
        $count = \count((new FoobarUser())->fetchAll());

        try {
            (new FoobarUser())->fetchOneByQuery('SELECT * FROM user');
            static::fail('There is more than one record.');
        } catch (\voku\db\exceptions\FetchOneButFoundMultiple $e) {
            static::assertSame(
                'Found ' . $count . ' results, but expected only one. | Query: SELECT * FROM user',
                $e->getMessage()
            );
        }
    }

    /**
     * A backtick in a field name must not end the quoted name.
     */
    public function testBacktickInFieldName()
    {
        $this->db->query(
            'CREATE TEMPORARY TABLE field_name (
                id INTEGER NOT NULL AUTO_INCREMENT,
                name TEXT,
                `na``me` TEXT,
                PRIMARY KEY (id)
            );'
        );

        $newRecord = static function () {
            return new class() extends \voku\db\ActiveRecord {
                public $table = 'field_name';

                public $primaryKeyName = 'id';
            };
        };

        $record = $newRecord();
        $record->name = 'foo';
        $record->{'na`me'} = 'bar';
        $id = $record->insert();
        static::assertSame(1, $id);

        $record = $newRecord()->eq('na`me', 'bar')->fetch();
        static::assertSame($id, $record->id);
        static::assertSame('foo', $record->name);
        static::assertSame('bar', $record->{'na`me'});

        static::assertCount(1, $newRecord()->in('na`me', ['bar', 'lall'])->fetchAll());
        static::assertCount(0, $newRecord()->isNull('na`me')->fetchAll());

        $record->{'na`me'} = 'new';
        static::assertSame(1, $record->update());

        $record = $newRecord()->fetch($id);
        static::assertSame('foo', $record->name);
        static::assertSame('new', $record->{'na`me'});

        $this->db->query('DROP TEMPORARY TABLE field_name');
    }

    /**
     * The value of a field must not be used as a part of the query, also if the field is named like it.
     */
    public function testSqlPartNameAsFieldName()
    {
        $this->db->query(
            'CREATE TEMPORARY TABLE sql_part_name (
                id INTEGER NOT NULL AUTO_INCREMENT,
                name TEXT,
                `order` TEXT,
                `update` TEXT,
                PRIMARY KEY (id)
            );'
        );

        $newRecord = static function (array $data = []) {
            return new class($data) extends \voku\db\ActiveRecord {
                protected $table = 'sql_part_name';
            };
        };
        $sql = "UPDATE sql_part_name SET name = 'lall' -- ";

        foreach (['one', 'two'] as $name) {
            $record = $newRecord();
            $record->name = $name;
            $record->order = 'foo';
            $record->update = $sql;
            static::assertTrue(\is_int($record->insert()));
        }

        $record = $newRecord()->orderBy('id ASC')->fetch();
        static::assertSame('one', $record->name);
        static::assertSame('foo', $record->order);
        static::assertSame($sql, $record->update);

        // only the changed fields of this record are updated
        $record->name = 'new';
        $record->order = 'bar';
        $record->update = $sql . 'new';
        static::assertSame(1, $record->update());

        $record = $newRecord()->fetch(1);
        static::assertSame('new', $record->name);
        static::assertSame('bar', $record->order);
        static::assertSame($sql . 'new', $record->update);
        static::assertSame('two', $newRecord()->fetch(2)->name);

        // the same via array access and constructor
        $record['update'] = $sql;
        $record->name = 'array';
        static::assertSame(1, $record->update());
        static::assertSame('two', $newRecord()->fetch(2)->name);

        $record = $newRecord(['id' => 1, 'update' => $sql]);
        $record->name = 'constructor';
        static::assertSame(1, $record->update());
        static::assertSame('constructor', $newRecord()->fetch(1)->name);
        static::assertSame('two', $newRecord()->fetch(2)->name);

        // all parts of a query
        foreach (['select', 'insert', 'update', 'set', 'delete', 'join', 'from', 'values', 'where', 'having', 'limit', 'order', 'group'] as $sqlPart) {
            foreach (['foo', null] as $value) {
                $record = $newRecord()->eq('name', 'two');
                $record->{$sqlPart} = $value;
                $records = $record->fetchAll();
                static::assertCount(1, $records, $sqlPart);
                static::assertSame(2, $records[0]->id, $sqlPart);
            }
        }

        // the field comes first, also if the query has this part
        $record = $newRecord()->eq('name', 'two');
        foreach ([null, 'foo'] as $value) {
            $record->where = $value;
            static::assertSame($value, $record->where);
            unset($record->where);
            static::assertInstanceOf(\voku\db\ActiveRecordExpressions::class, $record->where);
        }
        static::assertCount(1, $record->fetchAll());

        // without such a field, only this part of the query is removed
        $record = $newRecord()->eq('name', 'two')->orderBy('id DESC')->limit(5);
        unset($record->where);
        static::assertSame([2, 1], \array_column($record->fetchAll()->getArray(), 'id'));

        $this->db->query('DROP TEMPORARY TABLE sql_part_name');
    }

    /**
     * A fetched column is only the value of a field, also if it is named like a method or a property of the class.
     */
    public function testMethodNameAsColumnName()
    {
        $newRecord = static function () {
            return new class() extends \voku\db\ActiveRecord {
                protected $table = 'method_name';
            };
        };
        $newRecordWithPublicTable = static function () {
            return new class() extends \voku\db\ActiveRecord {
                public $table = 'method_name';

                public $primaryKeyName = 'id';
            };
        };

        $columns = [
            'table', 'primaryKeyName', 'primary_key', 'db', 'params', 'relations', 'new_data_are_dirty',
            'select', 'from', 'where', 'having', 'limit', 'orderBy', 'group_by', 'eq', 'wrap', 'reset',
            'insert', 'update', 'delete', 'copy', 'fetch', 'fetchByQuery', 'execute',
            'count', 'size', 'keys', 'sort', 'filter', 'clear', 'append', 'get', 'set', 'flags', 'unserialize',
        ];
        foreach ($columns as $column) {
            $this->db->query(
                'CREATE TEMPORARY TABLE method_name (
                    id INTEGER NOT NULL AUTO_INCREMENT,
                    name TEXT,
                    `' . $column . '` TEXT,
                    PRIMARY KEY (id)
                );'
            );
            $this->db->query('INSERT INTO method_name (name, `' . $column . "`) VALUES ('one', '1'), ('two', '2')");

            foreach ([$newRecord, $newRecordWithPublicTable] as $new) {
                $record = $new()->fetch(1);
                static::assertSame(['id' => 1, 'name' => 'one', $column => '1'], $record->getArray(), $column);
                static::assertSame('1', $record[$column], $column);
                static::assertSame([], $record->getDirty(), $column);
                static::assertSame('method_name', $record->getTable(), $column);
                static::assertSame('id', $record->getPrimaryKeyName(), $column);

                $records = $new()->fetchAll();
                static::assertCount(2, $records, $column);
                static::assertSame(['id' => 2, 'name' => 'two', $column => '2'], $records[1]->getArray(), $column);
            }

            // only the changed field of this record is updated
            $record = $newRecord()->fetch(1);
            static::assertSame('1', $record->{$column}, $column);
            $record->name = 'new';
            static::assertSame(1, $record->update(), $column);
            static::assertSame(
                [
                    ['id' => 1, 'name' => 'new', $column => '1'],
                    ['id' => 2, 'name' => 'two', $column => '2'],
                ],
                $this->db->query('SELECT * FROM method_name ORDER BY id')->fetchAllArray(),
                $column
            );

            // ... and a copy has all fields
            $copy = $newRecord()->fetchAll()[1]->copy();
            static::assertSame(3, $copy->id, $column);
            static::assertSame(['id' => 3, 'name' => 'two', $column => '2'], $newRecord()->fetch(3)->getArray(), $column);

            $this->db->query('DROP TEMPORARY TABLE method_name');
        }
    }

    /**
     * @depends testInit
     */
    public function testAliasAsColumnName()
    {
        // with and without "@property" types
        $user = new class() extends \voku\db\ActiveRecord {
            protected $table = 'user';
        };
        foreach ([new FoobarUser(), $user] as $user) {
            $count = (clone $user)->select('count(1) as count')->fetch()->count;
            static::assertGreaterThan(0, $count);
            static::assertSame($count, (clone $user)->select('count(1) as count')->fetchAll()[0]->count);
        }

        // a column without a "@property" type is not written into the database
        $user = new FoobarUser();
        $user->name = 'alias';
        $user->password = 'foo';
        $user = (new FoobarUser())->select('user.*, 1 as count')->eq('id', $user->insert())->fetchAll()[0];
        static::assertSame(1, $user->count);
        $user->name = 'alias new';
        static::assertSame(1, $user->update());
        $copy = $user->copy();
        static::assertTrue(\is_int($copy->id));
        static::assertSame('alias new', (new FoobarUser())->fetch($copy->id)->name);

        $id = $user->id;
        $user = (new FoobarUser())->select('user.*, 1 as `table`')->eq('id', $id)->fetch();
        static::assertSame(1, $user['table']);
        static::assertSame('user', $user->getTable());

        // ... but it is a normal field if the model has the type
        $user = new
        /**
         * @property int $id
         * @property int $count
         */
        class() extends \voku\db\ActiveRecord {
            protected $table = 'user';
        };
        static::assertSame(1, (clone $user)->select('id, 1 as count')->eq('id', $id)->fetch()->count);
        try {
            (clone $user)->select("id, 'foo' as count")->eq('id', $id)->fetch();
            static::fail('"count" is an int');
        } catch (\TypeError $e) {
            static::assertStringContainsString('count', $e->getMessage());
        }

        // ... and all other columns still need the type
        try {
            (new FoobarUser())->select('user.*, 1 as total')->eq('id', $id)->fetch();
            static::fail('"total" has no type');
        } catch (\TypeError $e) {
            static::assertStringContainsString('total', $e->getMessage());
        }

        // a number and a dot
        $user = new class() extends \voku\db\ActiveRecord {
            protected $table = 'user';
        };
        $user = $user->select("'foo' as `0`, 'bar' as `foo.bar`")->fetch();
        static::assertSame('foo', $user[0]);
        static::assertSame('bar', $user['foo.bar']);
    }

    /**
     * The model itself can add setters and public properties for the columns.
     */
    public function testSetterAndPublicPropertyFromModel()
    {
        $this->db->query(
            'CREATE TEMPORARY TABLE setter (
                id INTEGER NOT NULL AUTO_INCREMENT,
                first_name TEXT,
                price DECIMAL(10,2),
                amount DECIMAL(10,2),
                params TEXT,
                archive TEXT,
                secret TEXT,
                hidden TEXT,
                shared TEXT,
                nothing TEXT,
                two TEXT,
                PRIMARY KEY (id)
            );'
        );
        $this->db->query("INSERT INTO setter (first_name, price, amount, params, archive, secret, hidden, shared, nothing, two) VALUES ('foo', 1.5, 2.5, 'a', 'b', 'c', 'd', 'e', 'f', 'g')");

        $newRecord = static function () {
            return new class() extends \voku\db\ActiveRecord {
                public $amount;

                public $params;

                public $calls = [];

                public static $shared;

                protected $hidden;

                protected $table = 'setter';

                public function setFirstName(string $firstName)
                {
                    $this->first_name = \strtoupper($firstName);
                }

                public function setPrice(float $price)
                {
                    $this->calls[] = $price;
                }

                public function archive($value = null)
                {
                    $this->calls[] = $value;
                }

                public function setNothing()
                {
                    $this->calls[] = 'nothing';
                }

                public function setTwo($one, $two)
                {
                    $this->calls[] = 'two';
                }

                protected function setSecret($value)
                {
                    $this->calls[] = $value;
                }
            };
        };

        foreach ([$newRecord()->fetch(1), $newRecord()->fetchAll()[0]] as $record) {
            static::assertSame('FOO', $record->first_name);
            static::assertSame([1.5], $record->calls);
            static::assertSame(2.5, (float) $record->amount);
            static::assertSame('a', $record->params);
            static::assertSame(
                ['id' => 1, 'first_name' => 'FOO', 'archive' => 'b', 'secret' => 'c', 'hidden' => 'd', 'shared' => 'e', 'nothing' => 'f', 'two' => 'g'],
                $record->getArray()
            );
        }

        $this->db->query('DROP TEMPORARY TABLE setter');
    }

    /**
     * @depends testInit
     */
    public function testNullBoolAndDateTimeValues()
    {
        // a model without "@property" types
        $newUser = static function () {
            return new class() extends \voku\db\ActiveRecord {
                public $table = 'user';

                public $primaryKeyName = 'id';
            };
        };

        $user = $newUser();
        $user->name = new \DateTime('2020-01-02 03:04:05');
        $user->password = null;
        $id = $user->insert();
        static::assertGreaterThan(0, $id);

        $row = $this->db->select('user', ['id' => $id])->fetchArray();
        static::assertSame('2020-01-02 03:04:05', $row['name']);
        static::assertNull($row['password']);

        $user = $newUser()->fetch($id);
        $user->name = null;
        $user->password = true;
        static::assertSame(1, $user->update());

        $row = $this->db->select('user', ['id' => $id])->fetchArray();
        static::assertNull($row['name']);
        static::assertSame('1', $row['password']);

        $user = $newUser()->fetch($id);
        $user->password = false;
        static::assertSame(1, $user->update());

        $row = $this->db->select('user', ['id' => $id])->fetchArray();
        static::assertSame('0', $row['password']);

        // a dirty "null" is returned and can be unset
        $user = $newUser()->fetch($id);
        $user->password = null;
        static::assertNull($user->password);
        unset($user->password);
        static::assertSame([], $user->getDirty());

        $user->setPrimaryKey(null);
        static::assertNull($user->id);
        static::assertNull($user->getPrimaryKey());
        static::assertSame(['id' => null], $user->getDirty());
        unset($user->id);
        static::assertSame([], $user->getDirty());
    }

    /**
     * "$record['field']" and "set()" must be written into the database like "$record->field".
     */
    public function testArrayAccessAndSetAreDirty()
    {
        $this->db->query(
            'CREATE TEMPORARY TABLE array_access (
                id INTEGER NOT NULL AUTO_INCREMENT,
                name TEXT,
                status TEXT,
                PRIMARY KEY (id)
            );'
        );

        $newRecord = static function (array $data = []) {
            return new class($data) extends \voku\db\ActiveRecord {
                protected $table = 'array_access';

                protected function init()
                {
                    $this->addRelation('contact', self::HAS_ONE, FoobarContact::class, 'user_id');

                    // default values
                    $this['status'] = 'default';
                    $this->set('name', 'default');
                }
            };
        };
        $rows = function (): array {
            return $this->db->query('SELECT name, status FROM array_access ORDER BY id')->fetchAllArray();
        };

        $ways = [
            'property'     => static function ($record, $field, $value) {
                $record->{$field} = $value;
            },
            'array access' => static function ($record, $field, $value) {
                $record[$field] = $value;
            },
            'set()'        => static function ($record, $field, $value) {
                static::assertSame($record, $record->set($field, $value));
            },
        ];
        $expected = [];
        foreach ($ways as $way => $set) {
            // insert
            $record = $newRecord();
            $set($record, 'name', 'foo');
            static::assertSame('foo', $record->name, $way);
            static::assertSame(['name' => 'foo'], $record->getDirty(), $way);
            $id = $record->insert();
            static::assertTrue(\is_int($id), $way);
            static::assertSame([], $record->getDirty(), $way);
            $expected[] = ['name' => 'foo', 'status' => null];
            static::assertSame($expected, $rows(), $way);

            // update, also with "null"
            foreach (['bar', null] as $value) {
                $record = $newRecord()->fetch($id);
                static::assertSame([], $record->getDirty(), $way);
                $set($record, 'name', $value);
                $set($record, 'status', 'new');
                static::assertSame($value, $record->name, $way);
                static::assertSame(1, $record->update(), $way);
                static::assertTrue($record->update(), $way);
                $expected[$id - 1] = ['name' => $value, 'status' => 'new'];
                static::assertSame($expected, $rows(), $way);
                $this->db->query("UPDATE array_access SET status = 'old' WHERE id = " . (int) $id);
                $expected[$id - 1]['status'] = 'old';
            }

            // the last value counts
            foreach ($ways as $set2) {
                $record = $newRecord();
                $set($record, 'name', 'one');
                $set2($record, 'name', 'two');
                static::assertSame('two', $record->name, $way);
                static::assertSame(['name' => 'two'], $record->getDirty(), $way);
            }

            // a removed field is not written anymore
            $removes = [
                'unset()'      => static function ($record) {
                    unset($record['name']);
                },
                'remove()'     => static function ($record) {
                    $record->remove('name');
                },
                'clear(field)' => static function ($record) {
                    static::assertSame($record, $record->clear('name'));
                },
                'clear()'      => static function ($record) {
                    static::assertSame($record, $record->clear());
                    static::assertSame([], $record->getArray());
                },
            ];
            foreach ($removes as $remove => $unset) {
                $record = $newRecord();
                $set($record, 'name', 'foo');
                $unset($record);
                static::assertSame([], $record->getDirty(), $way . ' + ' . $remove);
                static::assertNull($record->name, $way . ' + ' . $remove);
            }
            $record = $newRecord();
            $set($record, 'name', 'foo');
            $set($record, 'status', 'bar');
            $record->clear('name');
            static::assertSame(['status' => 'bar'], $record->getDirty(), $way);
        }

        // the default values from "init()" do not replace the values from the database
        $record = $newRecord();
        static::assertSame(['status' => 'default', 'name' => 'default'], $record->getArray());
        static::assertSame([], $record->getDirty());
        static::assertSame('old', $record->fetch(1)->status);
        static::assertSame([], $record->getDirty());

        // ... but a property from "init()" is written by "insert()"
        $record = new class() extends \voku\db\ActiveRecord {
            protected $table = 'array_access';

            protected function init()
            {
                $this->status = 'default';
            }
        };
        static::assertSame(['status' => 'default'], $record->getDirty());

        // values from the constructor are not dirty
        static::assertSame([], $newRecord(['name' => 'foo'])->getDirty());

        // no fields: a relation, a part of the query and a value without a key
        $record = $newRecord()->fetch(1);
        $record['contact'] = new FoobarContact();
        $record->set('where', new \voku\db\ActiveRecordExpressions());
        $record[] = 'foo';
        static::assertSame([], $record->getDirty());

        $this->db->query('DROP TEMPORARY TABLE array_access');
    }

    /**
     * A fetched record has no changes: neither via "fetchAll()" nor because of the default values from "init()".
     */
    public function testFetchedRecordIsNotDirty()
    {
        foreach (['not_dirty', 'not_dirty_archive'] as $table) {
            $this->db->query(
                'CREATE TEMPORARY TABLE ' . $table . ' (
                    id INTEGER NOT NULL AUTO_INCREMENT,
                    name TEXT,
                    status TEXT,
                    `sort` INTEGER,
                    PRIMARY KEY (id)
                );'
            );
        }
        $rows = function (string $table = 'not_dirty'): array {
            return \array_map('array_values', $this->db->query('SELECT * FROM ' . $table . ' ORDER BY id')->fetchAllArray());
        };

        $newRecord = static function (array $data = []) {
            return new class($data) extends \voku\db\ActiveRecord {
                protected $table = 'not_dirty';
            };
        };
        $newRecordWithDefault = static function () {
            return new class() extends \voku\db\ActiveRecord {
                protected $table = 'not_dirty';

                protected function init()
                {
                    $this->addRelation('contact', self::HAS_ONE, FoobarContact::class, 'user_id');
                    $this->status = 'default';
                }
            };
        };
        $newRecordWithSomeTypes = static function () {
            return new
            /**
             * @property int $id
             */
            class() extends \voku\db\ActiveRecord {
                protected $checkPropertiesMismatch = false;

                protected $table = 'not_dirty';
            };
        };
        $ways = [
            'fetch'                    => static function ($record) {
                return $record->fetch(1);
            },
            'fetchById'                => static function ($record) {
                return $record->fetchById(1);
            },
            'fetchOneByQuery'          => static function ($record) {
                return $record->fetchOneByQuery('SELECT * FROM not_dirty WHERE id = 1');
            },
            'fetchAll'                 => static function ($record) {
                return $record->fetchAll()[0];
            },
            'fetchByIdsPrimaryKeyAs..' => static function ($record) {
                return $record->fetchByIdsPrimaryKeyAsArrayIndex([1])[1];
            },
            'fetchManyByQuery'         => static function ($record) {
                return $record->fetchManyByQuery('SELECT * FROM not_dirty')[0];
            },
            // another record was loaded into the object before
            'fetchAll + fetch'         => static function ($record) {
                return $record->fetchAll()[1]->fetch(1);
            },
        ];

        foreach ([$newRecord, $newRecordWithDefault, $newRecordWithSomeTypes] as $new) {
            foreach ($ways as $way => $fetch) {
                foreach (['not_dirty', 'not_dirty_archive'] as $table) {
                    $this->db->query('TRUNCATE TABLE ' . $table);
                }
                $this->db->query("INSERT INTO not_dirty (name, status, `sort`) VALUES ('one', 'active', 5), ('two', 'old', 6)");

                $record = $fetch($new());
                static::assertSame('active', $record->status, $way);
                static::assertSame([], $record->getDirty(), $way);

                // only the changed field is written, not e.g. a field that was changed by somebody else in the meantime
                $this->db->query("UPDATE not_dirty SET status = 'locked' WHERE id = 1");
                static::assertTrue($record->update(), $way);
                $record->name = 'new';
                static::assertSame(['name' => 'new'], $record->getDirty(), $way);
                static::assertSame(1, $record->update(), $way);
                static::assertSame([[1, 'new', 'locked', 5], [2, 'two', 'old', 6]], $rows(), $way);

                // a copy has all fields, but the original is not changed
                $record = $fetch($new());
                static::assertSame(3, $record->copy()->id, $way);
                $record->name = 'copy';
                $copy = $record->copy();
                static::assertSame([4, 'copy'], [$copy->id, $copy->name], $way);
                static::assertSame(['name' => 'copy'], $record->getDirty(), $way);
                $record->setPrimaryKey(9);
                $copy = $record->copy(false);
                static::assertSame(9, $copy->id, $way);
                $copy->status = 'changed';
                static::assertSame(5, $copy->setPrimaryKey(null)->insert(), $way);
                static::assertSame(
                    [[1, 'new', 'locked', 5], [2, 'two', 'old', 6], [3, 'new', 'locked', 5], [4, 'copy', 'locked', 5], [5, 'copy', 'changed', 5]],
                    $rows(),
                    $way
                );
            }

            // the records from "fetchAll()" can still be inserted into another table
            foreach ($new()->fetchAll([1, 2, 3]) as $record) {
                if ($record->id === 2) {
                    $record->name = 'archived';
                }
                if ($record->id === 3) {
                    unset($record->name);
                }
                static::assertSame($record->id, $record->setTable('not_dirty_archive')->insert());
                static::assertTrue($record->insert());
            }
            static::assertSame([[1, 'new', 'locked', 5], [2, 'archived', 'old', 6], [3, null, 'locked', 5]], $rows('not_dirty_archive'));
        }

        // a default value is still written for a new record, also if there was nothing to fetch
        $this->db->query('TRUNCATE TABLE not_dirty');
        $record = $newRecordWithDefault();
        static::assertFalse($record->fetch(1));
        static::assertNull($record->fetchOneByQuery('SELECT * FROM not_dirty'));
        static::assertSame(1, $record->insert());
        static::assertSame([[1, null, 'default', null]], $rows());

        // ... but not if only some fields are fetched
        $this->db->query("UPDATE not_dirty SET status = 'active'");
        $record = $newRecordWithDefault()->select('id')->fetch(1);
        static::assertSame([], $record->getDirty());
        static::assertSame([], $newRecordWithDefault()->select('id')->fetchAll()[0]->getDirty());

        // a value that was changed before "fetch()" is not a default value, also if it is the same
        foreach (['default', 'foo'] as $value) {
            $this->db->query("UPDATE not_dirty SET status = 'active'");
            $record = $newRecordWithDefault();
            $record->status = $value;
            $record->fetch(1);
            static::assertSame(['status' => $value], $record->getDirty());
            static::assertSame(1, $record->update());
            static::assertSame([[1, null, $value, null]], $rows());
        }

        // a copy of a record that was not fetched, and without a relation
        static::assertSame(2, $newRecord(['name' => 'constructor'])->copy()->id);
        $record = $newRecordWithDefault();
        $record->name = 'insert';
        static::assertSame(3, $record->insert());
        $record['contact'] = new FoobarContact();
        $record->set('where', new \voku\db\ActiveRecordExpressions());
        static::assertSame(4, $record->copy()->id);
        static::assertSame(
            [[1, null, 'foo', null], [2, 'constructor', null, null], [3, 'insert', 'default', null], [4, 'insert', 'default', null]],
            $rows()
        );

        foreach (['not_dirty', 'not_dirty_archive'] as $table) {
            $this->db->query('DROP TEMPORARY TABLE ' . $table);
        }
    }

    /**
     * @depends testRelations
     *
     * @param FoobarContact $contact
     */
    public function testDelete($contact)
    {
        $cid = $contact->id;
        $uid = $contact->user_id;
        $new_contact = new FoobarContact();
        $new_user = new FoobarUser();
        static::assertSame($cid, $new_contact->fetch($cid)->id);
        static::assertSame($uid, $new_user->eq('id', $uid)->fetch()->id);
        static::assertTrue($contact->user->delete());
        static::assertTrue($contact->delete());
        $new_contact = new FoobarContact();
        $new_user = new FoobarUser();
        static::assertFalse($new_contact->eq('id', $cid)->fetch());
        static::assertFalse($new_user->fetch($uid));

        /** @noinspection UnusedFunctionResultInspection */
        $this->db->query('DROP TABLE IF EXISTS user;');
        /** @noinspection UnusedFunctionResultInspection */
        $this->db->query('DROP TABLE IF EXISTS contact;');
    }
}
