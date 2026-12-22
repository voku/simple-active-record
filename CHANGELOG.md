Changelog
=========

1.9.0 (2026-12-22)
------------------
This release fixes several security issues, please update. Some of the fixes change the behavior. They are in a minor
version, so that you get them with a normal update.

- fix conditions with the value `or`: `eq('name', 'or')`, `ne()`, `like()`, `gt()`, ... read the value also as the
  operator, so the condition was added with `OR` instead of `AND` (`... WHERE id = 1 OR name = 'or'`).
  Only the third argument is the operator now (`__call('eq', ['name', 'foo', 'or'])`)
- fix backticks in field names: they are escaped now (`eq()`, `in()`, ..., `insert()`, `update()`), so a field name
  can no longer add SQL to the query
- fix `insert()` and `update()` for fields that are changed via array access or `set()`: `$user['name'] = 'foo'` and
  `$user->set('name', 'foo')` were not written into the database, but `insert()` and `update()` returned `true`. Now they
  work like `$user->name = 'foo'`, so also a value that is not a column (`$user['foo'] = 'only for the template'`) is a
  part of the query, use `unset($user['foo'])` before you save the record. `unset($user['name'])`, `remove()` and
  `clear()` also discard the change now
- fix fields that are named like a part of the query (`select`, `from`, `join`, `where`, `limit`, `order`, `update`, ...):
  their value was used as SQL, now it is the value of the field. Use the methods to change the query:
  `$user->limit(5)` instead of `$user->limit = 'LIMIT 5'`, and `unset($user->where)` (only this part) or `reset()`
  (the complete query) instead of `$user->where = null`
- fix `update()` for records from `fetchAll()`, `fetchByIds()`, `fetchByQuery()`, ...: it wrote all fields, so it also
  overwrote changes that were made by somebody else in the meantime. Now only the changed fields are written, as after
  `fetch()`: `getDirty()` is empty and `update()` returns `true` if nothing was changed. `insert()` still writes all
  fields of these records, e.g. into another table
- fix `copy()`: only the changed fields were inserted, so e.g. `$user->fetch(1)->copy()` added an empty row. Now a copy
  has all fields, also with `copy(false)`
- fix default values that a model sets as property in `init()` (`$this->status = 'new'`): they replaced the value from
  the database after `fetch()`, and the next `update()` wrote them. Now they are only used for new records
- fix fetched columns that are named like a method (`count`, `sort`, `size`, `keys`, `table`, `where`, `delete`, `copy`,
  `execute`, ...): `fetch()`, `fetchAll()`, ... called this method with the value of the column, so the value was lost
  (e.g. `select('count(1) as count')`), or the record, the query or even the data in the database was changed.
  A column is only the value of a field now. Public properties and setters of your model (`setFirstName($value)` for the
  column `first_name`) are still used, but no longer a method that has the same name as the column. If your model has
  `@property` types, but none for such a column, you can read the value, but it is not written into the database
- fix `fetch()`, `fetchById()`, `fetchByIdIfExists()`, `fetchByHashId()` and `fetchByHashIdIfExists()` with an empty ID
  (`''`, `'0'`, `0`, `false`): they returned the first record of the table. Now it is an ID like any other, so there is
  usually no record. `fetch()` and `fetch(null)` still return the first record
- fix `fetchAll([])`, `yieldAll([])` and `fetchByIdsPrimaryKeyAsArrayIndex([])`: they returned all records, now an empty
  list as `fetchByIds([])`. `fetchByIds([])` kept the conditions for the next query, now they are reset as with other IDs
- fix the message of the `FetchOneButFoundMultiple` exception: it contained the complete records, and with them the
  login of the database. If you log exceptions, check your logs. Now it only has the number of results and the query
- fix numbers and booleans in `eq()`, `ne()`, `in()`, `notIn()`, `fetch()`, `fetchById()`, `fetchByIds()`, `update()`,
  `delete()` and relations: they are quoted in the SQL now. Before, MySQL compared a text column with them as numbers,
  so e.g. `eq('token', 0)` or `eq('token', false)` (possible with JSON input) matched every text that does not start
  with a number, and `eq('token', 5)` matched `5xyz`. Number columns work as before. What is different: a date column
  can not be compared with `0` (use `'0000-00-00'`), a `YEAR` column with `0` needs `'0000'`, an `ENUM` / `SET` column
  is compared with its text and not with its index, a number in a `JSON` column does not match in MySQL, and `INF` /
  `NAN` throw an `ActiveRecordException` instead of a SQL error. `whereEscape()` uses the "WHERE"-array of
  "voku/simple-mysqli", so it needs version 8.5.0 of it for this fix
- fix the usage with "voku/arrayy" >= 7.11: reading or setting a column of a model without `@property` in its phpdoc
  ended in the `TypeError` "The key ... does not exist as a property definition", because "voku/arrayy" also uses the
  PHP properties of the classes (e.g. `$table`) as definition of the columns
- README: how to use form data, and `$table` should not be `public`

1.8.2 (2026-12-18)
------------------
- allow "hashids/hashids" `~5.0` (PHP >= 8.1)
- fix `fetchByHashIdIfExists()` with an int: hashids/hashids 5 only decodes a string, so it threw a `TypeError`
  instead of returning `null`
- CI: run the tests on GitHub Actions with PHP 8.0 - 8.5 and MySQL, instead of Travis CI; allow PHPUnit 9

1.8.1 (2026-12-17)
------------------
- fix double escaping (since 1.8.0): values set on a record (`$record->field = ...`, `setPrimaryKey()`)
  and condition values (`eq()`, `in()`, `like()`, ...) were escaped with `DB::escape()` and then escaped
  again as bound parameters, so e.g. `"` was stored as `\"` and conditions did not match
- fix `null` values: they are written as SQL `NULL` instead of the string `'NULL'` (this also fixes `copy()`)
- bool and `DateTime` values are still converted by `DB::secure()`, now only once, when the query runs
- fix PHP 8.2+ deprecation notices: replace `"${var}"` string interpolation with `"{$var}"`

1.8.0 (2020-04-11)
------------------
- add new "whereEscape()" method
- use db->escape()

1.7.1 (2020-01-27)
------------------
- fix bugs reported by phpstan

1.7.0 (2020-01-27)
------------------
- update vendor libs
- do less magic

1.6.0 (2019-11-29)
------------------
- update vendor libs
- throw "TypeError" on type errors, defined via phpdoc comments

1.5.0 (2019-11-21)
------------------
- update vendor libs
- CollectionActiveRecord::createFromGeneratorFunction()

1.4.0 (2019-08-24)
------------------
- add "fetchOneByQueryOrThrowException()"
- check if "fetchOneByQuery()" fetched only one entry, otherwise throw a exception

1.3.0 (2019-08-15)
------------------
- add "yield" support for all non-single fetch methods

1.2.0 (2019-06-25)
------------------
- add "Collection" for collection of ActiveRecord results + type check
- replace strings in Expressions with class constants

1.1.0 (2019-04-21)
------------------
- add "ActiveRecord" class const for SQL building
- add a "ActiveRecord->addRelation()" method + examples in the README
- add support for "Hashids" - generate YouTube-like ids from numbers. Use it when you don't want to expose your database numeric ids to users
  -> add "ActiveRecord->getHashId()": convert primary-key into hashid
  -> add "ActiveRecord->convertIdIntoHashId()": convert any id into hashid
  -> add "ActiveRecord->fetchByHashId()": same as fetchBy() but with a hashid parameter
  -> add "ActiveRecord->fetchByHashIdIfExists()": same as fetchByIfExists() with a hashid parameter
- fix bugs reported by phpstan (level 7)

1.0.0 (2018-12-21)
------------------

INFO: There was no breaking API changes, so you can easily upgrade from "Simple MySQLi" to "Simple Active Record"

- init
