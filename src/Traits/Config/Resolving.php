<?php
/**
 * Config's resolving: the merged settings made complete.
 *
 * @package     SugarCommerce\Schema
 * @copyright   Copyright (c) 2026, ArrayPress Limited
 * @license     GPL-2.0-or-later
 * @since       1.0.0
 */

declare( strict_types=1 );

namespace SugarCommerce\Schema\Traits\Config;

use SugarCommerce\Schema\GeneratorException;

/**
 * Settings filled in and checked: what is derived from something else,
 * what is required, and the kinds in one shape.
 *
 * @since 1.0.0
 */
trait Resolving {

	/**
	 * Fill in what is derived from something else, and check what is required.
	 *
	 * @param array<string, mixed> $v The merged settings.
	 *
	 * @return array<string, mixed>
	 * @throws GeneratorException When a required setting is missing or a kind is malformed.
	 * @since 1.0.0
	 */
	private static function resolve( array $v ): array {
		foreach ( [ 'namespace', 'prefix' ] as $required ) {
			if ( ! is_string( $v[ $required ] ) || '' === $v[ $required ] ) {
				throw new GeneratorException( "No \"{$required}\" is set. Add it to extra.schema in composer.json, or to \"\$config\" in the schema file." );
			}
		}

		$v['namespace'] = trim( $v['namespace'], '\\' );
		$v['kern']      = trim( (string) $v['kern'], '\\' );

		if ( '' === $v['package'] ) {
			$v['package'] = explode( '\\', $v['namespace'] )[0];
		}

		foreach ( [ 'function_prefix', 'hook_prefix' ] as $key ) {
			if ( '' === $v[ $key ] ) {
				$v[ $key ] = $v['prefix'];
			}
		}

		if ( '' === $v['register_function'] ) {
			$v['register_function'] = $v['function_prefix'] . '_register_component';
		}

		if ( '' === $v['register_action'] ) {
			$v['register_action'] = $v['hook_prefix'] . '_register_components';
		}

		foreach ( [
			'schema' => 'Schema',
			'table'  => 'Table',
			'row'    => 'Row',
		] as $key => $class ) {
			if ( '' === $v['bases'][ $key ] ) {
				$v['bases'][ $key ] = $v['kern'] . '\\' . $class;
			}
		}

		// sugarcommerce/custom-tables's Query, beside this package: named from the
		// package's own vendor namespace (Config's, not this trait's)
		// rather than written out, so a build that renames one renames the
		// other.
		if ( '' === $v['bases']['query'] ) {
			$v['bases']['query'] = strstr( self::class, '\\', true ) . '\\CustomTables\\Query';
		}

		foreach ( $v['bases'] as $key => $class ) {
			$v['bases'][ $key ] = trim( (string) $class, '\\' );
		}

		$v['paths']['classes']   = trim( (string) $v['paths']['classes'], '/' );
		$v['paths']['functions'] = trim( (string) $v['paths']['functions'], '/' );

		if ( '' === $v['paths']['concerns'] ) {
			$v['paths']['concerns'] = $v['paths']['classes'] . '/Rows/Concerns';
		}

		if ( '' === $v['lock'] ) {
			$v['lock'] = preg_replace( '/\.json$/', '', (string) $v['schema'] ) . '.lock.json';
		}

		$v['kinds'] = self::kinds( (array) $v['kinds'] );

		// Where a column's length-taking callback lives: a static method on
		// its Schema class, or a function in its table's functions file.
		if ( ! in_array( $v['shapes'], [ 'methods', 'functions' ], true ) ) {
			throw new GeneratorException( 'shapes must be "methods" or "functions", not ' . var_export( $v['shapes'], true ) . '.' );
		}

		if ( null === $v['rules'] ) {
			$v['rules'] = self::default_rules();
		}

		return $v;
	}

	/**
	 * Kinds, each as [ function, wants the length ].
	 *
	 * A kind may be given as the function's name alone, as `[ name, true ]`,
	 * or as `{ "function": name, "length": true }`.
	 *
	 * @param array<string, mixed> $kinds The kinds as configured.
	 *
	 * @return array<string, array{0: string, 1: bool}>
	 * @throws GeneratorException When a kind names no function.
	 * @since 1.0.0
	 */
	private static function kinds( array $kinds ): array {
		$out = [];

		foreach ( $kinds as $kind => $spec ) {
			if ( is_string( $spec ) ) {
				$spec = [ $spec, false ];
			} elseif ( is_array( $spec ) && isset( $spec['function'] ) ) {
				$spec = [ $spec['function'], ! empty( $spec['length'] ) ];
			}

			if ( ! is_array( $spec ) || ! isset( $spec[0] ) || ! is_string( $spec[0] ) || '' === $spec[0] ) {
				throw new GeneratorException( "The kind \"{$kind}\" names no function." );
			}

			$out[ (string) $kind ] = [ self::from_root( $spec[0] ), ! empty( $spec[1] ) ];
		}

		return $out;
	}

	/**
	 * A function or static method named from the root namespace.
	 *
	 * The adapters are written inside the Schema class's namespace, where
	 * `Acme\Shape::id` would mean `<that namespace>\Acme\Shape::id` and
	 * BerlinDB would be handed a callback that does not exist. A plain
	 * function name is left alone: PHP falls back to the global one.
	 *
	 * @param string $name The name as configured.
	 *
	 * @return string
	 * @since 1.0.0
	 */
	private static function from_root( string $name ): string {
		return str_contains( $name, '\\' ) ? '\\' . ltrim( $name, '\\' ) : $name;
	}
}
