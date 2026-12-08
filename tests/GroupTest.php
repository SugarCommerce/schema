<?php
/**
 * Tables kept under a subject's folder and namespace.
 *
 * @package SugarCommerce\Schema
 */

declare( strict_types=1 );

namespace SugarCommerce\Schema\Tests;

use SugarCommerce\Schema\Config;
use SugarCommerce\Schema\Generator;
use SugarCommerce\Schema\GeneratorException;
use SugarCommerce\Schema\Reconciler;
use PHPUnit\Framework\Attributes\DataProvider;

/**
 * A table's `group` puts its four classes in `{classes}/{group}/{kind}/`
 * and `{namespace}\{group}\{kind}`, its row trait in the group's
 * `Rows/Concerns`, and names them so from the registry and the functions
 * file. A table without one is written exactly as before (GoldenTest holds
 * that byte for byte), so a schema can be grouped a table at a time.
 */
final class GroupTest extends TestCase {

	/**
	 * The Acme fixture with both ticket tables in a `Tickets` group, the
	 * ticket's row trait moved with them, and the audit entries left flat.
	 *
	 * @return string The folder.
	 */
	private function grouped(): string {
		$dir    = $this->acme();
		$schema = json_decode( (string) file_get_contents( "{$dir}/bin/schema.json" ), true );

		$schema['tickets']['group']        = 'Tickets';
		$schema['ticket_replies']['group'] = 'Tickets';

		file_put_contents( "{$dir}/bin/schema.json", json_encode( $schema, JSON_PRETTY_PRINT ) );

		$trait = (string) file_get_contents( "{$dir}/src/Database/Rows/Concerns/Ticket.php" );

		unlink( "{$dir}/src/Database/Rows/Concerns/Ticket.php" );
		rmdir( "{$dir}/src/Database/Rows/Concerns" );
		rmdir( "{$dir}/src/Database/Rows" );
		self::put( "{$dir}/src/Database/Tickets/Rows/Concerns/Ticket.php", str_replace( 'Acme\\Database\\Rows', 'Acme\\Database\\Tickets\\Rows', $trait ) );

		return $dir;
	}

	/**
	 * Every class of a grouped table is in the group's folder; the flat
	 * table's are where they were, and nothing of the group is left flat.
	 *
	 * @return void
	 */
	public function test_a_grouped_tables_classes_go_in_its_folder(): void {
		$dir = $this->grouped();

		( new Generator( Config::load( $dir ) ) )->generate();

		$want = [
			'src/Database/Components/Core.php',
			'src/Database/Queries/AuditEntry.php',
			'src/Database/Rows/AuditEntry.php',
			'src/Database/Schemas/AuditEntries.php',
			'src/Database/Schemas/AuditEntryMeta.php',
			'src/Database/Tables/AuditEntries.php',
			'src/Database/Tables/AuditEntryMeta.php',
			'src/Database/Tickets/Queries/Ticket.php',
			'src/Database/Tickets/Queries/TicketReply.php',
			'src/Database/Tickets/Rows/Concerns/Ticket.php',
			'src/Database/Tickets/Rows/Ticket.php',
			'src/Database/Tickets/Rows/TicketReply.php',
			'src/Database/Tickets/Schemas/TicketMeta.php',
			'src/Database/Tickets/Schemas/TicketReplies.php',
			'src/Database/Tickets/Schemas/Tickets.php',
			'src/Database/Tickets/Tables/TicketMeta.php',
			'src/Database/Tickets/Tables/TicketReplies.php',
			'src/Database/Tickets/Tables/Tickets.php',
		];

		$this->assertSame( $want, array_values( array_filter( self::files( $dir ), static fn( string $f ): bool => str_starts_with( $f, 'src/' ) ) ) );
	}

	/**
	 * Each grouped class declares the group's namespace and names its
	 * siblings through it.
	 *
	 * @return array<string, array{0: string, 1: string}>
	 */
	public static function grouped_classes(): array {
		return [
			'schema'     => [ 'src/Database/Tickets/Schemas/Tickets.php', "namespace Acme\\Database\\Tickets\\Schemas;\n" ],
			'meta table' => [ 'src/Database/Tickets/Tables/TicketMeta.php', "protected \$schema = '\\\\Acme\\\\Database\\\\Tickets\\\\Schemas\\\\TicketMeta';" ],
			'table'      => [ 'src/Database/Tickets/Tables/Tickets.php', "protected \$schema = '\\\\Acme\\\\Database\\\\Tickets\\\\Schemas\\\\Tickets';" ],
			'query'      => [ 'src/Database/Tickets/Queries/Ticket.php', "protected \$item_shape = '\\\\Acme\\\\Database\\\\Tickets\\\\Rows\\\\Ticket';" ],
			'row'        => [ 'src/Database/Tickets/Rows/Ticket.php', "namespace Acme\\Database\\Tickets\\Rows;\n" ],
			'row trait'  => [ 'src/Database/Tickets/Rows/Ticket.php', "\tuse Concerns\\Ticket;\n" ],
			'functions'  => [ 'functions/tickets/tickets.php', "use Acme\\Database\\Tickets\\Queries\\Ticket;\nuse Acme\\Database\\Tickets\\Rows\\Ticket as TicketRow;\n" ],
			'flat'       => [ 'functions/general/audit_entries.php', "use Acme\\Database\\Queries\\AuditEntry;\n" ],
		];
	}

	/**
	 * One grouped file says what it should.
	 *
	 * @param string $file Relative path.
	 * @param string $text What it must contain.
	 *
	 * @return void
	 */
	#[DataProvider( 'grouped_classes' )]
	public function test_a_grouped_class_names_the_group( string $file, string $text ): void {
		$dir = $this->grouped();

		( new Generator( Config::load( $dir ) ) )->generate();

		$this->assertStringContainsString( $text, (string) file_get_contents( "{$dir}/{$file}" ) );
	}

	/**
	 * The registry imports each group once, beside the kind namespaces the
	 * flat table still needs, and registers through them.
	 *
	 * @return void
	 */
	public function test_the_registry_imports_the_group(): void {
		$dir = $this->grouped();

		( new Generator( Config::load( $dir ) ) )->generate();

		$core = (string) file_get_contents( "{$dir}/src/Database/Components/Core.php" );

		$this->assertStringContainsString( "use Acme\\Database\\Queries;\nuse Acme\\Database\\Rows;\nuse Acme\\Database\\Schemas;\nuse Acme\\Database\\Tables;\nuse Acme\\Database\\Tickets;\n", $core );
		$this->assertStringContainsString( "'schema' => Tickets\\Schemas\\Tickets::class,", $core );
		$this->assertStringContainsString( "'meta'   => Tickets\\Tables\\TicketMeta::class,", $core );
		$this->assertStringContainsString( "'row'    => Tickets\\Rows\\TicketReply::class,", $core );
		$this->assertStringContainsString( "'schema' => Schemas\\AuditEntries::class,", $core );
	}

	/**
	 * With every table grouped, the kind namespaces are not imported.
	 *
	 * @return void
	 */
	public function test_an_all_grouped_registry_imports_only_groups(): void {
		$dir    = $this->grouped();
		$schema = json_decode( (string) file_get_contents( "{$dir}/bin/schema.json" ), true );

		$schema['audit_entries']['group'] = 'Audit';

		file_put_contents( "{$dir}/bin/schema.json", json_encode( $schema, JSON_PRETTY_PRINT ) );

		( new Generator( Config::load( $dir ) ) )->generate();

		$core = (string) file_get_contents( "{$dir}/src/Database/Components/Core.php" );

		$this->assertStringContainsString( "namespace Acme\\Database\\Components;\n\nuse Acme\\Database\\Audit;\nuse Acme\\Database\\Tickets;\n\ndefined", $core );
	}

	/**
	 * A grouped schema is stable: a second run changes nothing and check()
	 * finds nothing.
	 *
	 * @return void
	 */
	public function test_regenerating_a_grouped_schema_changes_nothing(): void {
		$dir = $this->grouped();
		$gen = static fn() => new Generator( Config::load( $dir ) );

		$gen()->generate();

		$first = array_map( static fn( string $f ): string => (string) file_get_contents( "{$dir}/{$f}" ), self::files( $dir ) );

		$gen()->generate();

		$this->assertSame( $first, array_map( static fn( string $f ): string => (string) file_get_contents( "{$dir}/{$f}" ), self::files( $dir ) ) );
		$this->assertSame( [], $gen()->check() );
	}

	/**
	 * Reconcile reads a grouped table's Schema class from its group.
	 *
	 * @return void
	 */
	public function test_reconcile_finds_a_grouped_schema(): void {
		$dir   = $this->grouped();
		$files = ( new Reconciler( Config::load( $dir ), new \stdClass() ) )->schema_files();

		$this->assertSame( "{$dir}/src/Database/Tickets/Schemas/Tickets.php", $files['tickets'] );
		$this->assertSame( "{$dir}/src/Database/Tickets/Schemas/TicketMeta.php", $files['ticketmeta'] );
		$this->assertSame( "{$dir}/src/Database/Schemas/AuditEntries.php", $files['audit_entries'] );
	}

	/**
	 * A configured concerns path under the classes path moves into the
	 * group; one outside it stays put.
	 *
	 * @return void
	 */
	public function test_the_concerns_path_follows_the_group(): void {
		$under   = self::config( '/x', [ 'paths' => [ 'classes' => 'src/Database' ] ] );
		$outside = self::config(
			'/x',
			[
				'paths' => [
					'classes'  => 'src/Database',
					'concerns' => 'src/Traits',
				],
			]
		);

		$this->assertSame( 'src/Database/Rows/Concerns', $under->concerns_dir() );
		$this->assertSame( 'src/Database/Orders/Rows/Concerns', $under->concerns_dir( 'Orders' ) );
		$this->assertSame( 'src/Traits', $outside->concerns_dir( 'Orders' ) );
	}

	/**
	 * A group that is not one namespace segment, or that names a kind
	 * folder, is refused before anything is written.
	 *
	 * @return array<string, array{0: mixed, 1: string}>
	 */
	public static function bad_groups(): array {
		return [
			'lowercase'   => [ 'orders', 'is not allowed' ],
			'a path'      => [ 'Orders/../X', 'is not allowed' ],
			'a namespace' => [ 'Orders\\X', 'is not allowed' ],
			'empty'       => [ '', 'is not allowed' ],
			'not a word'  => [ [ 'Orders' ], 'is not allowed' ],
			'a kind'      => [ 'Rows', 'cannot be "Rows"' ],
			'registry'    => [ 'Components', 'cannot be "Components"' ],
		];
	}

	/**
	 * One bad group.
	 *
	 * @param mixed  $group   The group.
	 * @param string $message Part of the refusal.
	 *
	 * @return void
	 */
	#[DataProvider( 'bad_groups' )]
	public function test_a_bad_group_is_refused( mixed $group, string $message ): void {
		$dir = $this->plugin(
			[
				'things' => [
					'singular' => 'thing',
					'group'    => $group,
					'columns'  => [
						[
							'name'   => 'id',
							'type'   => 'bigint',
							'length' => 20,
						],
					],
				],
			]
		);

		$this->expectException( GeneratorException::class );
		$this->expectExceptionMessage( $message );

		new Generator( Config::load( $dir ) );
	}
}
