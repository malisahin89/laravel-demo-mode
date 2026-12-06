<?php

namespace MaliSahin89\DemoMode\Tests\Unit;

use MaliSahin89\DemoMode\Support\DatabaseProtection;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class SqlParserTest extends TestCase
{
    public static function cases(): array
    {
        return [
            ['select * from "posts"', null],
            ['  SELECT 1', null],
            ['insert into "posts" ("title") values (?)', ['insert', 'posts', []]],
            ['insert into `db`.`posts` (`title`) values (?)', ['insert', 'posts', []]],
            ['insert ignore into `posts` values (?)', ['insert', 'posts', []]],
            ['insert or ignore into "posts" values (?)', ['insert', 'posts', []]],
            ['update "users" set "remember_token" = ? where "id" = ?', ['update', 'users', ['remember_token']]],
            ['update `users` set `name` = ?, `remember_token` = ? where `id` = ?', ['update', 'users', ['name', 'remember_token']]],
            ['update [users] set [users].[name] = ?', ['update', 'users', ['name']]],
            ['delete from "posts" where "id" = ?', ['delete', 'posts', []]],
            ['truncate table "posts"', ['truncate', 'posts', []]],
            ['drop table "posts"', ['drop', null, []]],
            ['/* gizli */ delete from "posts"', ['delete', 'posts', []]],
            ["-- yorum\ndelete from posts", ['delete', 'posts', []]],
            ['with x as (select id from posts) delete from "posts" where id in (select id from x)', ['delete', 'posts', []]],
            ['with x as (select 1) select * from x', null],
            ['select 1; delete from "posts"', ['delete', 'posts', []]],
            ['select * from posts for update', null],
            ['select * from "posts" where "title" = ?', null],
            ["select * from \"posts\" where \"title\" = 'x'", null],
        ];
    }

    #[DataProvider('cases')]
    public function test_parse(string $sql, ?array $expected): void
    {
        $this->assertSame($expected, DatabaseProtection::parse($sql));
    }
}
