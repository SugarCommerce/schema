<?php
/**
 * The public API for ticket replies.
 *
 * @package     Acme
 * @copyright   Copyright (c) 2026, ArrayPress Limited
 * @license     GPL-2.0-or-later
 * @since       1.0.0
 * @generated   bin/generate-components.py
 */

use Acme\Database\Queries\TicketReply;
use Acme\Database\Rows\TicketReply as TicketReplyRow;

defined( 'ABSPATH' ) || exit;

/**
 * Get a ticket reply by id.
 *
 * @param int $id The ticket reply id.
 *
 * @return TicketReplyRow|false The ticket reply, or false when there is not one.
 * @since 1.0.0
 */
function acme_get_ticket_reply( int $id = 0 ) {
	$item = $id > 0
		? ( new TicketReply() )->get_item( $id )
		: false;

	/**
	 * Filter a ticket reply as it is read.
	 *
	 * @param TicketReplyRow|false $item The ticket reply.
	 * @param int             $id   The id asked for.
	 *
	 * @since 1.0.0
	 */
	$item = apply_filters( 'acme_get_ticket_reply', $item, $id );

	return $item;
}

/**
 * Get a ticket reply by any unique column.
 *
 * @param string $field Column name.
 * @param mixed  $value Value to match.
 *
 * @return TicketReplyRow|false
 * @since 1.0.0
 */
function acme_get_ticket_reply_by( string $field = '', $value = '' ) {
	$item = ( '' !== $field && '' !== $value && null !== $value )
		? ( new TicketReply() )->get_item_by( $field, $value )
		: false;

	/**
	 * Filter a ticket reply looked up by column.
	 *
	 * @param TicketReplyRow|false $item  The ticket reply.
	 * @param string          $field Column name.
	 * @param mixed           $value Value matched.
	 *
	 * @since 1.0.0
	 */
	$item = apply_filters( 'acme_get_ticket_reply_by', $item, $field, $value );

	return $item;
}

/**
 * Get ticket replies by id, many at once.
 *
 * The ones not read yet this request are read in one query, and an id
 * with no row is remembered as having none. Each is filtered as
 * acme_get_ticket_reply() filters it.
 *
 * @param array<int, int> $ids The ids.
 *
 * @return array<int, TicketReplyRow> By id, in the order asked; an id with no
 *                               row left out.
 * @since 1.0.0
 */
function acme_get_ticket_replies_by_id( array $ids ): array {
	$ids   = array_values( array_unique( array_filter( array_map( 'intval', $ids ), static fn( int $id ): bool => $id > 0 ) ) );
	$found = array() === $ids ? array() : ( new TicketReply() )->get_items_by_id( $ids );
	$items = array();

	foreach ( $ids as $id ) {
		/** This filter is documented in this file, acme_get_ticket_reply(). */
		$item = apply_filters( 'acme_get_ticket_reply', $found[ $id ] ?? false, $id );

		if ( $item ) {
			$items[ $id ] = $item;
		}
	}

	return $items;
}

/**
 * Get one field from a ticket reply, without hydrating the whole row.
 *
 * @param int    $id    The ticket reply id.
 * @param string $field Column name.
 *
 * @return mixed|false
 * @since 1.0.0
 */
function acme_get_ticket_reply_field( int $id = 0, string $field = '' ) {
	$item = acme_get_ticket_reply( $id );

	return ( $item && isset( $item->{$field} ) )
		? $item->{$field}
		: false;
}

/**
 * Query ticket replies.
 *
 * @param array $args Query arguments, as understood by BerlinDB.
 *
 * @return array<int, TicketReplyRow>
 * @since 1.0.0
 */
function acme_get_ticket_replies( array $args = array() ): array {
	/**
	 * Filter the arguments before ticket replies are queried.
	 *
	 * @param array $args Query arguments.
	 *
	 * @since 1.0.0
	 */
	$args = apply_filters( 'acme_get_ticket_replies_args', $args );

	// 'number' is left alone when already set: a caller asking for all of
	// them has to say so, but a caller that said nothing gets a bounded
	// query rather than the whole table.
	$defaults = array( 'number' => ACME_DEFAULT_QUERY_NUMBER );
	$args     = wp_parse_args( $args, $defaults );

	$items = ( new TicketReply() )->query( $args );

	/**
	 * Filter the ticket replies returned.
	 *
	 * @param array $items The ticket replies.
	 * @param array $args  Query arguments.
	 *
	 * @since 1.0.0
	 */
	$items = (array) apply_filters( 'acme_get_ticket_replies', $items, $args );

	return $items;
}

/**
 * Count ticket replies.
 *
 * @param array $args Query arguments.
 *
 * @return int
 * @since 1.0.0
 */
function acme_count_ticket_replies( array $args = array() ): int {
	$args  = array_merge(
		$args,
		array(
			'count'  => true,
			'number' => 0,
		)
	);
	$count = (int) ( new TicketReply() )->query( $args );

	/**
	 * Filter the ticket reply count.
	 *
	 * @param int   $count The count.
	 * @param array $args  Query arguments.
	 *
	 * @since 1.0.0
	 */
	$count = (int) apply_filters( 'acme_count_ticket_replies', $count, $args );

	return $count;
}

/**
 * Count ticket replies, one figure for each value of a column.
 *
 * One query -- `COUNT(*)` grouped by the column -- over the rows
 * acme_get_ticket_replies() would match with the same arguments.
 *
 * @param array  $args   Query arguments.
 * @param string $column The column to count by.
 *
 * @return array<string, int> How many, by the column's value. Empty when
 *                            nothing matched or there is no such column.
 * @since 1.0.0
 */
function acme_get_ticket_reply_counts( array $args = array(), string $column = 'status' ): array {
	$rows = ( new TicketReply() )->query(
		array_merge(
			array_diff_key( $args, array_flip( array( 'count', 'fields', 'offset', 'orderby', 'order' ) ) ),
			array(
				'number'    => 0,
				'groupby'   => $column,
				'aggregate' => array( 'count' => array( 'count', '*' ) ),
			)
		)
	);

	$counts = array();

	// Not grouped -- a column the table does not have -- is one figure and
	// not a row per value, so nothing here.
	foreach ( (array) $rows as $row ) {
		if ( is_array( $row ) && array_key_exists( $column, $row ) ) {
			$counts[ (string) $row[ $column ] ] = (int) ( $row['count'] ?? 0 );
		}
	}

	/**
	 * Filter the ticket reply counts.
	 *
	 * @param array  $counts How many, by the column's value.
	 * @param array  $args   Query arguments.
	 * @param string $column The column counted by.
	 *
	 * @since 1.0.0
	 */
	$counts = (array) apply_filters( 'acme_get_ticket_reply_counts', $counts, $args, $column );

	return $counts;
}

/**
 * One figure over the ticket replies a query matches: a sum, an average, the
 * smallest or largest value, or how many values a column has.
 *
 * One query, over the rows acme_get_ticket_replies() would match with the same
 * arguments. With `groupby` among them, one figure for each value of that
 * column: money is summed by currency.
 *
 * @param string $function `sum`, `avg`, `min`, `max` or `count`.
 * @param string $column   The column (`*` to count rows); `sum` and `avg`
 *                         need a numeric one.
 * @param array  $args     Query arguments, and `groupby` for one figure a
 *                         value.
 *
 * @return int|float|string|array<string, int|float|string> Nought when
 *                                                          nothing matched,
 *                                                          or the function
 *                                                          or column is not
 *                                                          one there is.
 * @since 1.0.0
 */
function acme_get_ticket_reply_stats( string $function, string $column, array $args = array() ) {
	$function = strtolower( $function );
	$groupby  = (string) ( $args['groupby'] ?? '' );
	$query    = new TicketReply();
	$value    = '' === $groupby ? 0 : array();

	// Refused here and not left to the query: an aggregate it cannot build
	// is dropped, and what is left is an ordinary query for every row.
	$known = in_array( $function, array( 'sum', 'avg', 'min', 'max', 'count' ), true );

	if ( $known && ! ( 'count' === $function && '*' === $column ) ) {
		$found = $query->get_column_by( array( 'name' => $column ) );
		$known = $found && ( ! in_array( $function, array( 'sum', 'avg' ), true ) || $found->is_numeric() );
	}

	if ( $known ) {
		$result = $query->query(
			array_merge(
				array_diff_key( $args, array_flip( array( 'count', 'fields', 'offset', 'orderby', 'order' ) ) ),
				array(
					'number'    => 0,
					'aggregate' => array( 'value' => array( $function, $column ) ),
				)
			)
		);

		$figure = static function ( $raw ) {
			return is_numeric( $raw ) ? $raw + 0 : ( null === $raw ? 0 : (string) $raw );
		};

		if ( '' === $groupby ) {
			$value = is_array( $result ) && array_key_exists( 'value', $result ) ? $figure( $result['value'] ) : 0;
		} else {
			foreach ( (array) $result as $row ) {
				if ( is_array( $row ) && array_key_exists( $groupby, $row ) ) {
					$value[ (string) $row[ $groupby ] ] = $figure( $row['value'] ?? null );
				}
			}
		}
	}

	/**
	 * Filter a figure over ticket replies.
	 *
	 * @param int|float|string|array $value    The figure, or figures by `groupby`.
	 * @param string                 $function `sum`, `avg`, `min`, `max` or `count`.
	 * @param string                 $column   The column.
	 * @param array                  $args     Query arguments.
	 *
	 * @since 1.0.0
	 */
	$value = apply_filters( 'acme_get_ticket_reply_stats', $value, $function, $column, $args );

	return $value;
}

/**
 * Add a ticket reply.
 *
 * @param array $data Column values.
 *
 * @return int|false The new id, or false when it could not be written.
 * @since 1.0.0
 */
function acme_add_ticket_reply( array $data = array() ) {
	/**
	 * Filter the data before a ticket reply is created.
	 *
	 * @param array $data Column values.
	 *
	 * @since 1.0.0
	 */
	$data = apply_filters( 'acme_add_ticket_reply_data', $data );

	if ( empty( $data ) ) {
		return false;
	}

	/**
	 * Fires before a ticket reply is created.
	 *
	 * @param array $data Column values.
	 *
	 * @since 1.0.0
	 */
	do_action( 'acme_before_add_ticket_reply', $data );

	$id = ( new TicketReply() )->add_item( $data );

	if ( empty( $id ) ) {
		return false;
	}

	/**
	 * Fires once a ticket reply has been created.
	 *
	 * @param int   $id   The new id.
	 * @param array $data Column values.
	 *
	 * @since 1.0.0
	 */
	do_action( 'acme_add_ticket_reply', $id, $data );

	return (int) $id;
}

/**
 * Update a ticket reply.
 *
 * @param int   $id   The ticket reply id.
 * @param array $data Column values to change.
 *
 * @return bool
 * @since 1.0.0
 */
function acme_update_ticket_reply( int $id = 0, array $data = array() ): bool {
	if ( $id <= 0 ) {
		return false;
	}

	/**
	 * Filter the data before a ticket reply is updated.
	 *
	 * @param array $data Column values.
	 * @param int   $id   The ticket reply id.
	 *
	 * @since 1.0.0
	 */
	$data = apply_filters( 'acme_update_ticket_reply_data', $data, $id );

	if ( empty( $data ) ) {
		return false;
	}

	/**
	 * Fires before a ticket reply is updated.
	 *
	 * @param int   $id   The ticket reply id.
	 * @param array $data Column values.
	 *
	 * @since 1.0.0
	 */
	do_action( 'acme_before_update_ticket_reply', $id, $data );

	$updated = (bool) ( new TicketReply() )->update_item( $id, $data );

	if ( $updated ) {
		/**
		 * Fires once a ticket reply has been updated.
		 *
		 * @param int   $id   The ticket reply id.
		 * @param array $data Column values.
		 *
		 * @since 1.0.0
		 */
		do_action( 'acme_update_ticket_reply', $id, $data );
	}

	return $updated;
}

/**
 * Delete a ticket reply.
 *
 * @param int $id The ticket reply id.
 *
 * @return bool False for no ticket reply, one a filter refused, or a failed delete.
 * @since 1.0.0
 */
function acme_delete_ticket_reply( int $id = 0 ): bool {
	if ( $id <= 0 ) {
		return false;
	}

	/**
	 * Filters whether a ticket reply may be deleted. Return false to refuse,
	 * whoever asks, so a rule about what can go holds for every caller.
	 *
	 * @param bool $allowed Whether it may be deleted.
	 * @param int  $id      The ticket reply id.
	 *
	 * @since 1.0.0
	 */
	if ( ! apply_filters( 'acme_pre_delete_ticket_reply', true, $id ) ) {
		return false;
	}

	/**
	 * Fires before a ticket reply is deleted, while it can still be read.
	 *
	 * @param int $id The ticket reply id.
	 *
	 * @since 1.0.0
	 */
	do_action( 'acme_before_delete_ticket_reply', $id );

	$deleted = (bool) ( new TicketReply() )->delete_item( $id );

	if ( $deleted ) {
		/**
		 * Fires once a ticket reply has been deleted.
		 *
		 * @param int $id The id it had.
		 *
		 * @since 1.0.0
		 */
		do_action( 'acme_delete_ticket_reply', $id );
	}

	return $deleted;
}
