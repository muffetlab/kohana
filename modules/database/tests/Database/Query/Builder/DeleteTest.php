<?php

namespace Kohana\Tests\Database\Query\Builder;

use Kohana\Database\Exception;
use Kohana\Exception as KohanaException;
use Kohana\DB;
use Kohana\Unittest\Database\TestCase;

/**
 * @package    Kohana/Database
 * @group      kohana
 * @group      kohana.database
 * @group      kohana.database.query
 * @group      kohana.database.query.delete
 * @category   Test
 * @author     Loong <loong2460@gmail.com>
 * @copyright  (c) 2025 Kohana Group
 * @license    https://kohana.top/license
 */
class DeleteTest extends TestCase
{
    public function setUp(): void
    {
        parent::setUp();

        try {
            $this->getConnection();
        } catch (\Exception $e) {
            $this->markTestSkipped('Database connection failed: ' . $e->getMessage());
        }
    }

    /**
     * Provides test data for test_delete_where().
     *
     * @return array[]
     */
    public function provider_delete_where(): array
    {
        return [
            ['users', ['username', 'in', ['john', 'jane']], 'DELETE FROM users WHERE username IN (\'john\', \'jane\')'],
        ];
    }

    /**
     * Tests \Kohana\Database\Query\Builder\Delete::where().
     *
     * @test
     * @dataProvider provider_delete_where
     * @param string $table
     * @param array $whereConditions
     * @param string $expected
     * @throws Exception
     * @throws KohanaException
     */
    public function test_delete_where(string $table, array $whereConditions, string $expected)
    {
        $query = DB::delete($table)->where(...$whereConditions);

        $this->assertEquals($expected, $query->compile());
    }
}
