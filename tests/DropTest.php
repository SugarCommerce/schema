<?php
/**
 * A table whose upgrade drops what its schema removed.
 *
 * @package SugarCommerce\Schema
 */

declare( strict_types=1 );

namespace SugarCommerce\Schema\Tests;

use SugarCommerce\Schema\Config;
use SugarCommerce\Schema\Generator;

/**
 * `"drop": true` on a table writes BerlinDB's `$reconcile` with `drop` in
 * it, so a column or an index taken out of the schema leaves an existing
 * table at its next upgrade. Without it nothing is written, and BerlinDB
 * only adds.
 */
final class DropTest extends TestCase {

	/**
	 * One table that drops and one that does not.
	 *
	 * @return void
	 */
	public function test_only_a_table_that_asks_drops(): void {
		$dir = $this->plugin(
			[
				'orders' => [
					'singular' => 'order',
					'drop'     => true,
					'columns'  => [
						[
							'name'   => 'title',
							'type'   => 'varchar',
							'length' => 20,
						],
					],
				],
				'notes'  => [
					'singular' => 'note',
					'columns'  => [
						[
							'name'   => 'body',
							'type'   => 'varchar',
							'length' => 20,
						],
					],
				],
			]
		);

		( new Generator( Config::load( $dir ) ) )->generate();

		$orders = (string) file_get_contents( "{$dir}/src/Database/Tables/Orders.php" );
		$notes  = (string) file_get_contents( "{$dir}/src/Database/Tables/Notes.php" );

		$this->assertStringContainsString( "protected \$reconcile = array( 'add', 'drop' );", $orders );
		$this->assertStringContainsString( '("drop": true in bin/schema.json)', $orders );
		$this->assertStringNotContainsString( '$reconcile', $notes );
		$this->assertStringEndsWith( "protected \$upgrades = array();\n}\n", $notes );
	}
}
