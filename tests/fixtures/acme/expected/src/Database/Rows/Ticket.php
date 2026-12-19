<?php
/**
 * A single ticket.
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
 * One ticket.
 *
 * Properties are declared rather than left dynamic: PHP 8.2 deprecates
 * dynamic properties, and an undeclared column would be a notice on every
 * read rather than anything obvious.
 *
 * @since 1.0.0
 */
class Ticket extends Row {

	use Concerns\Ticket;

	/**
	 * The `id` column, as the database returns it.
	 *
	 * @var mixed
	 * @since 1.0.0
	 */
	public $id;

	/**
	 * The `title` column, as the database returns it.
	 *
	 * @var mixed
	 * @since 1.0.0
	 */
	public $title;

	/**
	 * The `status` column, as the database returns it.
	 *
	 * @var mixed
	 * @since 1.0.0
	 */
	public $status;

	/**
	 * The `urgent` column, as the database returns it.
	 *
	 * @var mixed
	 * @since 1.0.0
	 */
	public $urgent;

	/**
	 * The `customer_id` column, as the database returns it.
	 *
	 * @var mixed
	 * @since 1.0.0
	 */
	public $customer_id;

	/**
	 * The `reply_count` column, as the database returns it.
	 *
	 * @var mixed
	 * @since 1.0.0
	 */
	public $reply_count;

	/**
	 * The `amount_paid` column, as the database returns it.
	 *
	 * @var mixed
	 * @since 1.0.0
	 */
	public $amount_paid;

	/**
	 * The `refund_value` column, as the database returns it.
	 *
	 * @var mixed
	 * @since 1.0.0
	 */
	public $refund_value;

	/**
	 * The `currency` column, as the database returns it.
	 *
	 * @var mixed
	 * @since 1.0.0
	 */
	public $currency;

	/**
	 * The `country` column, as the database returns it.
	 *
	 * @var mixed
	 * @since 1.0.0
	 */
	public $country;

	/**
	 * The `email` column, as the database returns it.
	 *
	 * @var mixed
	 * @since 1.0.0
	 */
	public $email;

	/**
	 * The `ip` column, as the database returns it.
	 *
	 * @var mixed
	 * @since 1.0.0
	 */
	public $ip;

	/**
	 * The `stripe_charge_id` column, as the database returns it.
	 *
	 * @var mixed
	 * @since 1.0.0
	 */
	public $stripe_charge_id;

	/**
	 * The `body` column, as the database returns it.
	 *
	 * @var mixed
	 * @since 1.0.0
	 */
	public $body;

	/**
	 * The `payload` column, as the database returns it.
	 *
	 * @var mixed
	 * @since 1.0.0
	 */
	public $payload;

	/**
	 * The `tax_rate` column, as the database returns it.
	 *
	 * @var mixed
	 * @since 1.0.0
	 */
	public $tax_rate;

	/**
	 * The `weight` column, as the database returns it.
	 *
	 * @var mixed
	 * @since 1.0.0
	 */
	public $weight;

	/**
	 * The `label_color` column, as the database returns it.
	 *
	 * @var mixed
	 * @since 1.0.0
	 */
	public $label_color;

	/**
	 * The `icon` column, as the database returns it.
	 *
	 * @var mixed
	 * @since 1.0.0
	 */
	public $icon;

	/**
	 * The `path` column, as the database returns it.
	 *
	 * @var mixed
	 * @since 1.0.0
	 */
	public $path;

	/**
	 * The `sku` column, as the database returns it.
	 *
	 * @var mixed
	 * @since 1.0.0
	 */
	public $sku;

	/**
	 * The `notes` column, as the database returns it.
	 *
	 * @var mixed
	 * @since 1.0.0
	 */
	public $notes;

	/**
	 * The `card_last4` column, as the database returns it.
	 *
	 * @var mixed
	 * @since 1.0.0
	 */
	public $card_last4;

	/**
	 * The `channel_type` column, as the database returns it.
	 *
	 * @var mixed
	 * @since 1.0.0
	 */
	public $channel_type;

	/**
	 * The `stage` column, as the database returns it.
	 *
	 * @var mixed
	 * @since 1.0.0
	 */
	public $stage;

	/**
	 * The `date_closed` column, as the database returns it.
	 *
	 * @var mixed
	 * @since 1.0.0
	 */
	public $date_closed;

	/**
	 * The `uuid` column, as the database returns it.
	 *
	 * @var mixed
	 * @since 1.0.0
	 */
	public $uuid;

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
