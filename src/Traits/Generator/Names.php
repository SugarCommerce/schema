<?php
/**
 * Generator's name checks: what a schema may call things.
 *
 * @package     SugarCommerce\Schema
 * @copyright   Copyright (c) 2026, ArrayPress Limited
 * @license     GPL-2.0-or-later
 * @since       1.0.0
 */

declare( strict_types=1 );

namespace SugarCommerce\Schema\Traits\Generator;

use SugarCommerce\Schema\GeneratorException;
use SugarCommerce\Schema\Support\Json;

/**
 * Every name a schema gives -- a table, a column, an index, a group, a
 * function -- checked before it is written into PHP, SQL or a path.
 *
 * Its array constants are untyped: PHPCompatibility reads `const array` in
 * a trait as a constant named `array`.
 *
 * @since 1.0.0
 */
trait Names {

	/**
	 * What a table, column, index or alias may be called.
	 *
	 * Each is written into PHP and SQL as it stands -- between quotes, after
	 * a function prefix, as a file name -- so anything but a lowercase
	 * identifier would end the string around it or name a file elsewhere.
	 *
	 * @var string
	 * @since 1.0.0
	 */
	public const string IDENTIFIER = '/^[a-z][a-z0-9_]*$/';

	/**
	 * What a column in an index list may be: a name, or a name with the
	 * length of its prefix, `path(191)`, for a long text column.
	 *
	 * @since 1.0.0
	 */
	public const string INDEX_COLUMN = '/^[a-z][a-z0-9_]*(\([1-9][0-9]{0,3}\))?$/';

	/**
	 * What a column's type, length and scale may be.
	 *
	 * @var array<string, string>
	 * @since 1.0.0
	 */
	private const SHAPES = [
		'type'   => '/^[a-z]+$/',
		'length' => '/^[0-9]+$/',
		'scale'  => '/^[0-9]+$/',
	];

	/**
	 * A function a column names: `myshop_get_currency`, `\\MyShop\\currency`.
	 *
	 * @var string
	 * @since 1.0.0
	 */
	private const string FUNCTION_NAME = '/^\\\\?[A-Za-z_][A-Za-z0-9_]*(?:\\\\[A-Za-z_][A-Za-z0-9_]*)*$/';

	/**
	 * A folder of functions under the functions path: `orders`, `shop/orders`.
	 *
	 * @var string
	 * @since 1.0.0
	 */
	private const string FOLDER = '#^[a-z0-9_-]+(?:/[a-z0-9_-]+)*/?$#';

	/**
	 * What a table's group may be called: one StudlyCaps namespace segment,
	 * `Orders`, which is also its folder.
	 *
	 * @var string
	 * @since 1.0.0
	 */
	private const string GROUP = '/^[A-Z][A-Za-z0-9]*$/';

	/**
	 * Names a group cannot take: the kind folders and the registry's, which
	 * an ungrouped table's classes and the components class already use.
	 *
	 * @var array<int, string>
	 * @since 1.0.0
	 */
	private const RESERVED_GROUPS = [ 'Components', 'Queries', 'Rows', 'Schemas', 'Tables' ];

	/**
	 * Refuse a name that would not stay a name in the code written from it.
	 *
	 * The schema file is the plugin's own, but what is in it is written
	 * into PHP strings, SQL and file paths without further quoting, so a
	 * stray quote, a type with a statement after it or a folder of `..`
	 * is stopped here, before anything is written.
	 *
	 * @param string               $plural The table's key.
	 * @param array<string, mixed> $table  Its entry.
	 *
	 * @return void
	 * @throws GeneratorException When a name is not one.
	 * @since 1.0.0
	 */
	private static function check_names( string $plural, array $table ): void {
		self::refuse_unless( $plural, 'the table', $plural, self::IDENTIFIER );
		self::refuse_unless( $plural, '"singular"', $table['singular'], self::IDENTIFIER );
		self::refuse_unless( $plural, '"alias"', $table['alias'] ?? null, self::IDENTIFIER );
		self::refuse_unless( $plural, '"functions_dir"', $table['functions_dir'] ?? null, self::FOLDER );

		if ( array_key_exists( 'group', $table ) ) {
			$group = $table['group'];

			if ( ! is_string( $group ) || 1 !== preg_match( self::GROUP, $group ) ) {
				throw new GeneratorException( sprintf( '%s: "group" %s is not allowed -- it is a namespace segment and a folder. Use one StudlyCaps word or more run together: "Orders", "TaxRates".', $plural, Json::encode( is_scalar( $group ) ? $group : get_debug_type( $group ) ) ) );
			}

			if ( in_array( $group, self::RESERVED_GROUPS, true ) ) {
				throw new GeneratorException( "{$plural}: \"group\" cannot be \"{$group}\" -- that folder already holds the ungrouped tables' classes or the components class." );
			}
		}

		foreach ( (array) $table['columns'] as $column ) {
			$column = (array) $column;

			self::refuse_unless( $plural, 'a column name', $column['name'] ?? null, self::IDENTIFIER );

			foreach ( self::SHAPES as $key => $pattern ) {
				self::refuse_unless( $plural, "\"{$key}\"", $column[ $key ] ?? null, $pattern );
			}

			foreach ( [ 'default_function', 'sanitize' ] as $key ) {
				if ( is_string( $column[ $key ] ?? null ) ) {
					self::refuse_unless( $plural, "\"{$key}\"", $column[ $key ], self::FUNCTION_NAME );
				}
			}
		}

		foreach ( [ 'indexes', 'unique' ] as $key ) {
			foreach ( (array) ( $table[ $key ] ?? [] ) as $columns ) {
				foreach ( (array) $columns as $name ) {
					self::refuse_unless( $plural, "a column in \"{$key}\"", $name, self::INDEX_COLUMN );
				}
			}
		}
	}

	/**
	 * One value against its pattern. Not given, or empty, passes.
	 *
	 * @param string $plural  The table's key.
	 * @param string $what    What it is, for the message.
	 * @param mixed  $value   The value.
	 * @param string $pattern What it must match.
	 *
	 * @return void
	 * @throws GeneratorException When it does not match.
	 * @since 1.0.0
	 */
	private static function refuse_unless( string $plural, string $what, mixed $value, string $pattern ): void {
		if ( null === $value || '' === $value ) {
			return;
		}

		if ( ! is_scalar( $value ) || 1 !== preg_match( $pattern, (string) $value ) ) {
			throw new GeneratorException( sprintf( '%s: %s %s is not allowed -- it is written into the generated PHP and SQL as it stands. Use lowercase letters, digits and underscores.', $plural, $what, Json::encode( is_scalar( $value ) ? $value : get_debug_type( $value ) ) ) );
		}
	}
}
