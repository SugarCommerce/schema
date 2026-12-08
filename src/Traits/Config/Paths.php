<?php
/**
 * Config's paths: where each generated file and class goes.
 *
 * @package     SugarCommerce\Schema
 * @copyright   Copyright (c) 2026, ArrayPress Limited
 * @license     GPL-2.0-or-later
 * @since       1.0.0
 */

declare( strict_types=1 );

namespace SugarCommerce\Schema\Traits\Config;

/**
 * Where the generated files go: a path under the root, and a table's
 * classes, namespace and row traits, moved into its group when it has one.
 *
 * @since 1.0.0
 */
trait Paths {

	/**
	 * A path under the project root.
	 *
	 * @param string $relative The path, relative to the root.
	 *
	 * @return string
	 * @since 1.0.0
	 */
	public function path( string $relative ): string {
		return $this->root . '/' . ltrim( $relative, '/' );
	}

	/**
	 * Where a table's classes go: the classes path, then its group.
	 *
	 * A table with a `group` has its Schema, Table, Query and Row in
	 * `{classes}/{group}/Schemas` and the rest; one without stays at
	 * `{classes}/Schemas`, the layout before groups.
	 *
	 * @param string $group The table's group, or '' for none.
	 *
	 * @return string Relative to the root.
	 * @since 1.0.0
	 */
	public function classes_dir( string $group = '' ): string {
		$dir = (string) $this->values['paths']['classes'];

		return '' === $group ? $dir : "{$dir}/{$group}";
	}

	/**
	 * The namespace a table's classes sit under: the namespace, then its group.
	 *
	 * @param string $group The table's group, or '' for none.
	 *
	 * @return string
	 * @since 1.0.0
	 */
	public function classes_namespace( string $group = '' ): string {
		$ns = (string) $this->values['namespace'];

		return '' === $group ? $ns : "{$ns}\\{$group}";
	}

	/**
	 * Where a table's hand-written row traits go.
	 *
	 * The `concerns` path, moved into the group when it is under the
	 * classes path -- `src/Database/Rows/Concerns` becomes
	 * `src/Database/Orders/Rows/Concerns` -- so a trait sits beside the
	 * row that uses it.
	 *
	 * @param string $group The table's group, or '' for none.
	 *
	 * @return string Relative to the root.
	 * @since 1.0.0
	 */
	public function concerns_dir( string $group = '' ): string {
		$concerns = (string) $this->values['paths']['concerns'];
		$classes  = (string) $this->values['paths']['classes'] . '/';

		if ( '' === $group || ! str_starts_with( $concerns, $classes ) ) {
			return $concerns;
		}

		return $classes . $group . '/' . substr( $concerns, strlen( $classes ) );
	}
}
