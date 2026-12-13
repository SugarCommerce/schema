<?php
/**
 * Refusing to overwrite what somebody wrote by hand.
 *
 * @package     SugarCommerce\Schema
 * @copyright   Copyright (c) 2026, ArrayPress Limited
 * @license     GPL-2.0-or-later
 * @since       1.0.0
 */

declare( strict_types=1 );

namespace SugarCommerce\Schema;

use SugarCommerce\Schema\Render\Functions;
use SugarCommerce\Schema\Render\Header;

/**
 * The checks that stop a run before it eats code.
 *
 * Generated files are written wholesale. A generator that quietly overwrites
 * whatever was there is worse than one that stops, because nothing fails at
 * the moment of the loss -- only months later, somewhere else.
 *
 * @since 1.0.0
 */
final class Guard {

	/**
	 * What each functions file declares, and whether this tool wrote it,
	 * by its path: kept for the run. A guard is made for one run, and
	 * asked before that run writes anything.
	 *
	 * @since 1.1.0
	 * @var array<string, array{0: array<int, string>, 1: bool}>
	 */
	private array $declared = [];

	/**
	 * A guard over one project's generated files.
	 *
	 * @param Config $config The settings.
	 *
	 * @since 1.0.0
	 */
	public function __construct( private readonly Config $config ) {
	}

	/**
	 * Refuse to overwrite a table class that carries an upgrade routine.
	 *
	 * A table class is the only place a schema migration can live --
	 * BerlinDB finds one by the __{version} method name and the $upgrades
	 * list beside it -- so hand-written ALTERs accumulate in a generated file
	 * by design.
	 *
	 * Regenerating would delete every one of them, and nothing would fail:
	 * the tables already have the columns on this machine, so the suite stays
	 * green and the loss only surfaces on somebody else's database, months
	 * later, as a column that never arrived.
	 *
	 * @param string $path Relative to the root.
	 * @param string $body What would be written.
	 *
	 * @return void
	 * @throws GeneratorException When routines would be lost.
	 * @since 1.0.0
	 */
	public function no_migrations( string $path, string $body ): void {
		$existing = $this->read( $path );

		if ( null === $existing || ! str_contains( '/' . $path, '/Tables/' ) ) {
			return;
		}

		$pattern = '/function\s+(__\d+)\s*\(/';

		preg_match_all( $pattern, $existing, $had );
		preg_match_all( $pattern, $body, $kept );

		$lost = array_values( array_diff( array_unique( $had[1] ), $kept[1] ) );
		sort( $lost );

		if ( [] === $lost ) {
			return;
		}

		throw new GeneratorException(
			"{$path} carries " . count( $lost ) . " schema migration(s) this tool does not generate:\n\n"
			. implode( '', array_map( static fn( string $name ): string => "      {$name}()\n", $lost ) )
			. "\n  Overwriting would delete them, and nothing would fail here --\n"
			. "  this database already has the columns. It would fail on a database\n"
			. "  that does not.\n\n"
			. '  Fold them into ' . $this->config->get( 'schema' ) . " so the generated table is already\n"
			. "  right, or leave this table out of the run with --only.\n"
		);
	}

	/**
	 * Refuse to overwrite a functions file somebody has added to.
	 *
	 * @param string $path Relative to the root.
	 * @param string $body What would be written.
	 *
	 * @return void
	 * @throws GeneratorException When functions would be lost.
	 * @since 1.0.0
	 */
	public function no_handwriting( string $path, string $body ): void {
		$existing = $this->read( $path );

		if ( null === $existing ) {
			return;
		}

		$lost = array_values( array_diff( Functions::defined_in( $existing ), Functions::defined_in( $body ) ) );
		sort( $lost );

		if ( [] === $lost ) {
			return;
		}

		throw new GeneratorException(
			"{$path} defines " . count( $lost ) . " function(s) this tool does not generate:\n\n"
			. implode( '', array_map( static fn( string $name ): string => "      {$name}()\n", $lost ) )
			. "\n  Overwriting would delete them. Move them to a hand-written file\n"
			. "  in the same folder -- anything not named after a table is never generated\n"
			. "  -- then run this again.\n"
		);
	}

	/**
	 * Old copies of a table's functions file, elsewhere under functions/.
	 *
	 * A table moved to another folder -- or left over from when the folder
	 * was flat -- would otherwise be declared twice, and PHP stops at the
	 * second declaration with a fatal. Only a file this tool would have
	 * written is returned for removal: same name, and nothing in it that is
	 * not generated.
	 *
	 * So is a copy under another name: the one this tool gave the file
	 * before (`ticket_replies.php`, now `ticket-replies.php`). That one must
	 * say it was generated and hold nothing but these functions; a
	 * hand-written file is never taken for its name not matching.
	 *
	 * @param string $path Relative to the root: where the file now goes.
	 * @param string $body What will be written there.
	 *
	 * @return array<int, string> Paths, relative to the root, to remove.
	 * @throws GeneratorException When an old copy has functions of its own.
	 * @since 1.0.0
	 */
	public function stale_copies( string $path, string $body ): array {
		$root = $this->config->get( 'paths' )['functions'];
		$dir  = $this->config->path( $root );

		if ( ! is_dir( $dir ) ) {
			return [];
		}

		$name  = basename( $path );
		$ours  = Functions::defined_in( $body );
		$stale = [];
		$files = new \RecursiveIteratorIterator( new \RecursiveDirectoryIterator( $dir, \FilesystemIterator::SKIP_DOTS ) );

		foreach ( $files as $file ) {
			$relative = $root . substr( $file->getPathname(), strlen( $dir ) );

			if ( $relative === $path || 'php' !== $file->getExtension() ) {
				continue;
			}

			[ $theirs, $generated ] = $this->declared( $relative );

			if ( $file->getFilename() !== $name ) {
				if ( $generated && [] !== $theirs && [] === array_diff( $theirs, $ours ) ) {
					$stale[] = $relative;
				}

				continue;
			}

			if ( [] !== array_diff( $theirs, $ours ) ) {
				throw new GeneratorException(
					"{$relative} is an old copy of {$path} with functions of its own in it.\n"
					. "  Move them to a hand-written file, delete it, and run this again.\n"
				);
			}

			$stale[] = $relative;
		}

		sort( $stale );

		return $stale;
	}

	/**
	 * Old copies of a table's classes, elsewhere under the classes path.
	 *
	 * A table that gains a `group` -- or moves to another, or loses one --
	 * has its classes written somewhere new, and the copies at the old
	 * place would otherwise stay: a second class of the same short name in
	 * another namespace, which nothing fails on and everything can find.
	 * A copy is the same `{Kind}/{Name}.php` at another place, and only one
	 * whose header carries the generated marker is returned. A hand-written
	 * file of that name is left where it is.
	 *
	 * @param array<int, string> $paths Every class path the schema writes,
	 *                                  relative to the root: never stale.
	 * @param array<int, string> $mine  The class paths this run writes,
	 *                                  whose old copies are looked for.
	 *
	 * @return array<int, string> Paths, relative to the root, to remove.
	 * @since 1.0.0
	 */
	public function stale_classes( array $paths, array $mine ): array {
		$root = (string) $this->config->get( 'paths' )['classes'];
		$dir  = $this->config->path( $root );

		if ( ! is_dir( $dir ) ) {
			return [];
		}

		$tails = [];

		foreach ( $mine as $path ) {
			$tails[ implode( '/', array_slice( explode( '/', $path ), -2 ) ) ] = true;
		}

		$stale = [];
		$files = new \RecursiveIteratorIterator( new \RecursiveDirectoryIterator( $dir, \FilesystemIterator::SKIP_DOTS ) );

		foreach ( $files as $file ) {
			$relative = $root . substr( $file->getPathname(), strlen( $dir ) );
			$tail     = basename( dirname( $relative ) ) . '/' . $file->getFilename();

			if ( ! isset( $tails[ $tail ] ) || in_array( $relative, $paths, true ) ) {
				continue;
			}

			if ( Header::generated( (string) $this->read( $relative ) ) ) {
				$stale[] = $relative;
			}
		}

		sort( $stale );

		return $stale;
	}

	/**
	 * The functions a file declares and whether this tool wrote it, read
	 * once a run: every table's file is looked for among all the others.
	 *
	 * @param string $path Relative to the root.
	 *
	 * @return array{0: array<int, string>, 1: bool}
	 * @since 1.1.0
	 */
	private function declared( string $path ): array {
		if ( ! isset( $this->declared[ $path ] ) ) {
			$text = (string) $this->read( $path );

			$this->declared[ $path ] = [ Functions::defined_in( $text ), str_contains( $text, Header::MARKER ) ];
		}

		return $this->declared[ $path ];
	}

	/**
	 * A file's contents, or null when there is no file.
	 *
	 * @param string $path Relative to the root.
	 *
	 * @return string|null
	 * @since 1.0.0
	 */
	private function read( string $path ): ?string {
		$file = $this->config->path( $path );

		if ( ! is_file( $file ) ) {
			return null;
		}

		$text = file_get_contents( $file ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- A local file, read by a command-line tool.

		return false === $text ? null : $text;
	}
}
