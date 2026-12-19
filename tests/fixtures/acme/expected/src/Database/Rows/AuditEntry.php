<?php
/**
 * A single audit_entry.
 *
 * @package     Acme\Database\Rows
 * @copyright   Copyright (c) 2026, ArrayPress Limited
 * @license     GPL-2.0-or-later
 * @since       1.0.0
 * @generated   bin/generate-components.py
 */

namespace Acme\Database\Rows;

use Acme\Vendor\BerlinDB\Database\Kern\Row;

defined( 'ABSPATH' ) || exit;

/**
 * One audit_entry.
 *
 * Properties are declared rather than left dynamic: PHP 8.2 deprecates
 * dynamic properties, and an undeclared column would be a notice on every
 * read rather than anything obvious.
 *
 * @since 1.0.0
 */
class AuditEntry extends Row {

	/**
	 * The `id` column, as the database returns it.
	 *
	 * @var mixed
	 * @since 1.0.0
	 */
	public $id;

	/**
	 * The `object_type` column, as the database returns it.
	 *
	 * @var mixed
	 * @since 1.0.0
	 */
	public $object_type;

	/**
	 * The `object_id` column, as the database returns it.
	 *
	 * @var mixed
	 * @since 1.0.0
	 */
	public $object_id;

	/**
	 * The `total` column, as the database returns it.
	 *
	 * @var mixed
	 * @since 1.0.0
	 */
	public $total;

	/**
	 * The `date_seen` column, as the database returns it.
	 *
	 * @var mixed
	 * @since 1.0.0
	 */
	public $date_seen;

	/**
	 * The `date_created` column, as the database returns it.
	 *
	 * @var mixed
	 * @since 1.0.0
	 */
	public $date_created;

	/**
	 * The `date_modified` column, as the database returns it.
	 *
	 * @var mixed
	 * @since 1.0.0
	 */
	public $date_modified;

	/**
	 * Finish a row made from what the database returned: its id an
	 * integer. In init(), not a constructor, so a query can make the row
	 * without configuring it (sugarcommerce/custom-tables's Hydrate).
	 *
	 * @return void
	 * @since 1.0.0
	 */
	protected function init(): void {
		parent::init();

		$this->id = (int) $this->id;
	}
}
