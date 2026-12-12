<?php
/**
 * A table a multisite network keeps once.
 *
 * @package SugarCommerce\Schema
 */

declare( strict_types=1 );

namespace SugarCommerce\Schema\Tests;

use SugarCommerce\Schema\Config;
use SugarCommerce\Schema\Generator;

/**
 * `"global": true` on a table writes BerlinDB's `$global`, so a network has
 * one table under its own prefix rather than one a site -- for rows about
 * accounts, which are the network's. Its meta table goes with it. Without
 * it nothing is written, and each site has its own.
 */
final class GlobalTest extends TestCase {

	/**
	 * One table for the network, with its meta, and one a site.
	 *
	 * @return void
	 */
	public function test_only_a_table_that_asks_is_global(): void {
		$dir = $this->plugin(
			[
				'keys'  => [
					'singular' => 'key',
					'global'   => true,
					'meta'     => true,
					'columns'  => [
						[
							'name'   => 'title',
							'type'   => 'varchar',
							'length' => 20,
						],
					],
				],
				'notes' => [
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

		$keys  = (string) file_get_contents( "{$dir}/src/Database/Tables/Keys.php" );
		$meta  = (string) file_get_contents( "{$dir}/src/Database/Tables/KeyMeta.php" );
		$notes = (string) file_get_contents( "{$dir}/src/Database/Tables/Notes.php" );

		$this->assertStringContainsString( 'protected $global = true;', $keys );
		$this->assertStringContainsString( '("global": true in bin/schema.json)', $keys );
		$this->assertStringContainsString( 'protected $global = true;', $meta );
		$this->assertStringNotContainsString( '$global', $notes );
	}
}
