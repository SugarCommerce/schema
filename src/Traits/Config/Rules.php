<?php
/**
 * Config's default kind rules.
 *
 * @package     SugarCommerce\Schema
 * @copyright   Copyright (c) 2026, ArrayPress Limited
 * @license     GPL-2.0-or-later
 * @since       1.0.0
 */

declare( strict_types=1 );

namespace SugarCommerce\Schema\Traits\Config;

/**
 * The rules that work out a column's kind when its schema does not say.
 *
 * @since 1.0.0
 */
trait Rules {

	/**
	 * The rules that work out a column's kind when it does not say.
	 *
	 * In order; the first that matches decides. A rule matches when the
	 * column's type is among its `types` (if it names any), its length is
	 * its `length` (if it names one), and its name is one of its `names`,
	 * starts with one of its `prefixes`, ends with one of its `suffixes` or
	 * matches one of its `patterns` (if it names any of those). A `kind` of
	 * null means "no callback".
	 *
	 * @return array<int, array<string, mixed>>
	 * @since 1.0.0
	 */
	public static function default_rules(): array {
		return [
			[
				'kind'  => 'datetime',
				'types' => [ 'datetime' ],
			],
			[
				'kind'   => 'flag',
				'types'  => [ 'tinyint' ],
				'length' => 1,
			],
			[
				'kind'     => 'id',
				'types'    => self::INTEGERS,
				'suffixes' => [ '_id' ],
			],
			[
				'kind'     => 'amount',
				'types'    => self::INTEGERS,
				'names'    => [ 'amount', 'total' ],
				'prefixes' => [ 'amount_' ],
				'suffixes' => [ '_amount', '_fee', '_net' ],
			],
			[
				'kind'  => 'count',
				'types' => self::INTEGERS,
			],
			[
				'kind'     => 'rate',
				'types'    => [ 'decimal' ],
				'suffixes' => [ '_rate' ],
			],
			[
				'kind'  => null,
				'types' => [ 'decimal', 'float', 'double' ],
			],
			[
				'kind'  => 'textarea',
				'types' => self::TEXTS,
			],
			[
				'kind'     => 'currency',
				'names'    => [ 'currency' ],
				'suffixes' => [ '_currency' ],
			],
			[
				'kind'  => 'country',
				'names' => [ 'country' ],
			],
			[
				'kind'  => 'email',
				'names' => [ 'email' ],
			],
			[
				'kind'  => 'ip',
				'names' => [ 'ip' ],
			],
			[
				'kind'     => 'key',
				'names'    => [ 'status', 'type' ],
				'suffixes' => [ '_status', '_type' ],
			],
			[
				'kind' => 'text',
			],
		];
	}
}
