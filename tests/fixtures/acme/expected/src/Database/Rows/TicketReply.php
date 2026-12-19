<?php
/**
 * A single ticket_reply.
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
 * One ticket_reply.
 *
 * Properties are declared rather than left dynamic: PHP 8.2 deprecates
 * dynamic properties, and an undeclared column would be a notice on every
 * read rather than anything obvious.
 *
 * @since 1.0.0
 */
class TicketReply extends Row {

	/**
	 * The `id` column, as the database returns it.
	 *
	 * @var mixed
	 * @since 1.0.0
	 */
	public $id;

	/**
	 * The `ticket_id` column, as the database returns it.
	 *
	 * @var mixed
	 * @since 1.0.0
	 */
	public $ticket_id;

	/**
	 * The `content` column, as the database returns it.
	 *
	 * @var mixed
	 * @since 1.0.0
	 */
	public $content;

	/**
	 * The `status` column, as the database returns it.
	 *
	 * @var mixed
	 * @since 1.0.0
	 */
	public $status;

	/**
	 * The `token` column, as the database returns it.
	 *
	 * @var mixed
	 * @since 1.0.0
	 */
	public $token;

	/**
	 * The `user_id` column, as the database returns it.
	 *
	 * @var mixed
	 * @since 1.0.0
	 */
	public $user_id;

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
