<?php
/**
 * A table that names its storage engine.
 *
 * @package SugarCommerce\Schema
 */

declare( strict_types=1 );

namespace SugarCommerce\Schema\Tests;

use SugarCommerce\Schema\Config;
use SugarCommerce\Schema\Generator;
use SugarCommerce\Schema\GeneratorException;

/**
 * `"engine": "InnoDB"` on a table writes BerlinDB's `$engine`, spelled as
 * the engine is, on the table and its meta table: for a table with an index
 * MyISAM would refuse. Without it nothing is written and the server's
 * default is used; a name that is no engine stops the generator.
 */
final class EngineTest extends TestCase {

	/**
	 * A plugin with one table.
	 *
	 * @param array<string, mixed> $more What else the table says.
	 *
	 * @return string Its directory.
	 */
	private function with( array $more ): string {
		return $this->plugin(
			[
				'keys' => [
					'singular' => 'key',
					'meta'     => true,
					'columns'  => [
						[
							'name'   => 'title',
							'type'   => 'varchar',
							'length' => 20,
						],
					],
				] + $more,
			]
		);
	}

	/**
	 * Named in any case, written as spelled, and on the meta table too.
	 *
	 * @return void
	 */
	public function test_a_table_that_names_an_engine_is_made_with_it(): void {
		$dir = $this->with( [ 'engine' => 'innodb' ] );

		( new Generator( Config::load( $dir ) ) )->generate();

		$keys = (string) file_get_contents( "{$dir}/src/Database/Tables/Keys.php" );
		$meta = (string) file_get_contents( "{$dir}/src/Database/Tables/KeyMeta.php" );

		$this->assertStringContainsString( "protected \$engine = 'InnoDB';", $keys );
		$this->assertStringContainsString( '("engine": "InnoDB" in bin/schema.json)', $keys );
		$this->assertStringContainsString( "protected \$engine = 'InnoDB';", $meta );
	}

	/**
	 * Left out, the server decides, as it does for WordPress's own.
	 *
	 * @return void
	 */
	public function test_a_table_that_names_none_is_left_to_the_server(): void {
		$dir = $this->with( [] );

		( new Generator( Config::load( $dir ) ) )->generate();

		$this->assertStringNotContainsString( '$engine', (string) file_get_contents( "{$dir}/src/Database/Tables/Keys.php" ) );
		$this->assertStringNotContainsString( '$engine', (string) file_get_contents( "{$dir}/src/Database/Tables/KeyMeta.php" ) );
	}

	/**
	 * A typing mistake is said, not written into a CREATE TABLE.
	 *
	 * @return void
	 */
	public function test_a_name_that_is_no_engine_stops_the_generator(): void {
		$dir = $this->with( [ 'engine' => 'InnoDB; DROP TABLE wp_users' ] );

		$this->expectException( GeneratorException::class );
		$this->expectExceptionMessage( 'Table "keys": "InnoDB; DROP TABLE wp_users" is not a storage engine.' );

		( new Generator( Config::load( $dir ) ) )->generate();
	}
}
