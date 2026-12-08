<?php
/**
 * A table that gains a group leaves no generated copy behind.
 *
 * @package SugarCommerce\Schema
 */

declare( strict_types=1 );

namespace SugarCommerce\Schema\Tests;

use SugarCommerce\Schema\Config;
use SugarCommerce\Schema\Generator;
use SugarCommerce\Schema\Render\Header;

/**
 * Generated flat first, then grouped: the run that writes a table's
 * classes under its group deletes the ones it wrote before at the flat
 * place -- every file whose header carries the generated marker -- and
 * the folders that leaves empty. A hand-written file of the same name is
 * never touched, and check() names a generated copy left behind.
 */
final class RegroupTest extends TestCase {

	/**
	 * The ticket tables' classes, flat, as a first run writes them.
	 *
	 * @var array<int, string>
	 */
	private const array FLAT_TICKETS = [
		'src/Database/Queries/Ticket.php',
		'src/Database/Queries/TicketReply.php',
		'src/Database/Rows/Ticket.php',
		'src/Database/Rows/TicketReply.php',
		'src/Database/Schemas/TicketMeta.php',
		'src/Database/Schemas/TicketReplies.php',
		'src/Database/Schemas/Tickets.php',
		'src/Database/Tables/TicketMeta.php',
		'src/Database/Tables/TicketReplies.php',
		'src/Database/Tables/Tickets.php',
	];

	/**
	 * The Acme fixture generated flat, then given groups in its schema --
	 * not yet generated again -- with the ticket's row trait moved into the
	 * group, as an owner would.
	 *
	 * @param array<string, string> $groups Plural => group.
	 *
	 * @return string The folder.
	 */
	private function regrouped( array $groups = [
		'tickets'        => 'Tickets',
		'ticket_replies' => 'Tickets',
	] ): string {
		$dir = $this->acme();

		( new Generator( Config::load( $dir ) ) )->generate();

		$schema = json_decode( (string) file_get_contents( "{$dir}/bin/schema.json" ), true );

		foreach ( $groups as $plural => $group ) {
			$schema[ $plural ]['group'] = $group;
		}

		file_put_contents( "{$dir}/bin/schema.json", json_encode( $schema, JSON_PRETTY_PRINT ) );

		$trait = (string) file_get_contents( "{$dir}/src/Database/Rows/Concerns/Ticket.php" );

		unlink( "{$dir}/src/Database/Rows/Concerns/Ticket.php" );
		rmdir( "{$dir}/src/Database/Rows/Concerns" );
		self::put( "{$dir}/src/Database/Tickets/Rows/Concerns/Ticket.php", str_replace( 'Acme\\Database\\Rows', 'Acme\\Database\\Tickets\\Rows', $trait ) );

		return $dir;
	}

	/**
	 * Every file of the first run carries the marker in its header.
	 *
	 * @return void
	 */
	public function test_every_generated_class_carries_the_marker(): void {
		$dir = $this->acme();

		( new Generator( Config::load( $dir ) ) )->generate();

		foreach ( self::FLAT_TICKETS as $file ) {
			$this->assertTrue( Header::generated( (string) file_get_contents( "{$dir}/{$file}" ) ), $file );
		}

		$this->assertTrue( Header::generated( (string) file_get_contents( "{$dir}/functions/tickets/tickets.php" ) ) );
		$this->assertFalse( Header::generated( (string) file_get_contents( "{$dir}/src/Database/Rows/Concerns/Ticket.php" ) ), 'a hand-written row trait' );
	}

	/**
	 * The marker counts only in the opening docblock.
	 *
	 * @return void
	 */
	public function test_the_marker_is_read_from_the_header_only(): void {
		$this->assertTrue( Header::generated( "<?php\n/**\n * A thing.\n *\n * @since       1.0.0\n * @generated   vendor/bin/schema generate\n */\n" ) );
		$this->assertFalse( Header::generated( "<?php\n/**\n * A thing, by hand.\n */\n\n/**\n * @generated   copied from a generated file\n */\nclass Ticket {}\n" ) );
		$this->assertFalse( Header::generated( "<?php\n// @generated\nclass Ticket {}\n" ) );
		$this->assertFalse( Header::generated( '' ) );
	}

	/**
	 * Regenerating after the group is added deletes the flat copies of the
	 * grouped tables, and only those.
	 *
	 * @return void
	 */
	public function test_gaining_a_group_deletes_the_flat_copies(): void {
		$dir  = $this->regrouped();
		$done = ( new Generator( Config::load( $dir ) ) )->generate();

		$this->assertSame( self::FLAT_TICKETS, $done['removed'] );

		foreach ( self::FLAT_TICKETS as $file ) {
			$this->assertFileDoesNotExist( "{$dir}/{$file}" );
			$this->assertFileExists( $dir . '/' . str_replace( 'src/Database/', 'src/Database/Tickets/', $file ) );
		}

		$this->assertFileExists( "{$dir}/src/Database/Schemas/AuditEntries.php" );
		$this->assertFileExists( "{$dir}/src/Database/Rows/AuditEntry.php" );
	}

	/**
	 * A file at an old place without the marker -- written by hand -- is
	 * kept, and neither generate nor check counts it.
	 *
	 * @return void
	 */
	public function test_a_hand_written_file_at_the_old_place_is_kept(): void {
		$dir  = $this->regrouped();
		$mine = "<?php\n/**\n * A ticket, by hand.\n *\n * @package Acme\n */\n\nnamespace Acme\\Database\\Rows;\n\nclass Ticket {}\n";

		file_put_contents( "{$dir}/src/Database/Rows/Ticket.php", $mine );

		$done = ( new Generator( Config::load( $dir ) ) )->generate();

		$this->assertNotContains( 'src/Database/Rows/Ticket.php', $done['removed'] );
		$this->assertSame( $mine, file_get_contents( "{$dir}/src/Database/Rows/Ticket.php" ) );
		$this->assertSame( [], ( new Generator( Config::load( $dir ) ) )->check() );
	}

	/**
	 * Before the run, check() names each generated copy left at the old
	 * place as stale; after it, nothing.
	 *
	 * @return void
	 */
	public function test_check_names_a_stale_copy(): void {
		$dir   = $this->regrouped();
		$drift = ( new Generator( Config::load( $dir ) ) )->check();

		foreach ( self::FLAT_TICKETS as $file ) {
			$this->assertSame( 'stale', $drift[ $file ] ?? null, $file );
		}

		( new Generator( Config::load( $dir ) ) )->generate();

		$this->assertSame( [], ( new Generator( Config::load( $dir ) ) )->check() );
	}

	/**
	 * A run for one table removes that table's old copies, not another's.
	 *
	 * @return void
	 */
	public function test_only_the_tables_run_are_cleaned(): void {
		$dir  = $this->regrouped();
		$done = ( new Generator( Config::load( $dir ) ) )->generate( [ 'ticket_replies' ] );

		$this->assertSame( [ 'src/Database/Queries/TicketReply.php', 'src/Database/Rows/TicketReply.php', 'src/Database/Schemas/TicketReplies.php', 'src/Database/Tables/TicketReplies.php' ], $done['removed'] );
		$this->assertFileExists( "{$dir}/src/Database/Schemas/Tickets.php" );
	}

	/**
	 * With every table grouped, the kind folders the flat tables used are
	 * gone; a second run writes nothing new and removes nothing.
	 *
	 * @return void
	 */
	public function test_emptied_folders_go_and_a_second_run_changes_nothing(): void {
		$dir = $this->regrouped(
			[
				'tickets'        => 'Tickets',
				'ticket_replies' => 'Tickets',
				'audit_entries'  => 'Audit',
			]
		);

		( new Generator( Config::load( $dir ) ) )->generate();

		foreach ( [ 'Queries', 'Rows', 'Schemas', 'Tables' ] as $kind ) {
			$this->assertDirectoryDoesNotExist( "{$dir}/src/Database/{$kind}" );
		}

		$first = array_map( static fn( string $f ): string => (string) file_get_contents( "{$dir}/{$f}" ), self::files( $dir ) );
		$done  = ( new Generator( Config::load( $dir ) ) )->generate();

		$this->assertSame( [], $done['removed'] );
		$this->assertSame( $first, array_map( static fn( string $f ): string => (string) file_get_contents( "{$dir}/{$f}" ), self::files( $dir ) ) );
	}
}
