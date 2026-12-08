<?php
/**
 * Config's reading: JSON files, merged.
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
 * Settings read from JSON files and laid over one another.
 *
 * @since 1.0.0
 */
trait Reading {

	/**
	 * Settings over settings: objects merge, anything else replaces.
	 *
	 * @param array<mixed> $base The settings underneath.
	 * @param array<mixed> $over The settings on top.
	 *
	 * @return array<mixed>
	 * @since 1.0.0
	 */
	private static function merge( array $base, array $over ): array {
		foreach ( $over as $key => $value ) {
			$under = $base[ $key ] ?? null;

			$base[ $key ] = is_array( $value ) && is_array( $under ) && ! array_is_list( $value ) && ! array_is_list( $under )
				? self::merge( $under, $value )
				: $value;
		}

		return $base;
	}

	/**
	 * A JSON file, as arrays.
	 *
	 * @param string $file The file.
	 *
	 * @return array<mixed>
	 * @throws GeneratorException When it cannot be read or is not JSON.
	 * @since 1.0.0
	 */
	private static function read_json( string $file ): array {
		$raw = is_readable( $file ) ? file_get_contents( $file ) : false; // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- A local file, read by a command-line tool.

		if ( false === $raw ) {
			throw new GeneratorException( "Could not read {$file}." );
		}

		$data = json_decode( $raw, true );

		if ( ! is_array( $data ) ) {
			throw new GeneratorException( "{$file} is not a JSON object: " . json_last_error_msg() );
		}

		return $data;
	}
}
