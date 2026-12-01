
/**
 * Shape a {table}'s `{name}` before it is written: {function}(), told how
 * much the column holds. The column's `validate` callback.
 *
 * @param mixed $value What is about to be written.
 *
 * @return mixed
 * @since 1.0.0
 */
function {adapter}( $value ) {
	return {function}( $value, {length} );
}
