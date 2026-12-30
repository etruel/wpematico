<?php
/**
 * Schedules of the campaigns: cron expressions, the simple schedule of the editor
 * and the plain-language text shown to the user.
 *
 * Cron fields are wall-clock times in the site time zone. Timestamps are real
 * (UTC) Unix timestamps, compared with time().
 *
 * @package WPeMatico
 * @since   2.9.5
 */

defined( 'ABSPATH' ) || exit;

/**
 * Cron expressions and simple schedules.
 */
class WPeMatico_Schedule {

	/** Default schedule: every day at 03:00. */
	const DEFAULT_PERIOD = '0 3 * * *';

	/** WP-Cron checks the campaigns every 5 minutes: shorter steps are raised to this. */
	const MIN_MINUTES = 5;

	/** Days searched ahead for the next run (covers 29 February). */
	const LOOKAHEAD_DAYS = 1500;

	/** Times of day allowed in the simple schedule. */
	const MAX_TIMES = 4;

	/**
	 * Intervals of the simple schedule: key => array( amount, unit ).
	 * Hours only divide 24, so the runs stay evenly spaced across midnight.
	 *
	 * @return array
	 */
	public static function intervals() {
		return array(
			'm5'  => array( 5, 'm' ),
			'm10' => array( 10, 'm' ),
			'm15' => array( 15, 'm' ),
			'm20' => array( 20, 'm' ),
			'm30' => array( 30, 'm' ),
			'h1'  => array( 1, 'h' ),
			'h2'  => array( 2, 'h' ),
			'h3'  => array( 3, 'h' ),
			'h4'  => array( 4, 'h' ),
			'h6'  => array( 6, 'h' ),
			'h8'  => array( 8, 'h' ),
			'h12' => array( 12, 'h' ),
		);
	}

	/**
	 * Label of one interval.
	 *
	 * @param string $key Interval key.
	 * @return string
	 */
	public static function interval_label( $key ) {
		$all = self::intervals();
		if ( ! isset( $all[ $key ] ) ) {
			return '';
		}
		list( $n, $unit ) = $all[ $key ];
		if ( 'm' === $unit ) {
			/* translators: %s: number of minutes. */
			return sprintf( _n( 'Every %s minute', 'Every %s minutes', $n, 'wpematico' ), $n );
		}
		if ( 1 === $n ) {
			return __( 'Every hour', 'wpematico' );
		}
		/* translators: %s: number of hours. */
		return sprintf( _n( 'Every %s hour', 'Every %s hours', $n, 'wpematico' ), $n );
	}

	/**
	 * The five fields: key => array( min, max, label ).
	 *
	 * @return array
	 */
	private static function fields() {
		return array(
			'minutes' => array( 0, 59, __( 'minute', 'wpematico' ) ),
			'hours'   => array( 0, 23, __( 'hour', 'wpematico' ) ),
			'mday'    => array( 1, 31, __( 'day of the month', 'wpematico' ) ),
			'mon'     => array( 1, 12, __( 'month', 'wpematico' ) ),
			'wday'    => array( 0, 7, __( 'day of the week', 'wpematico' ) ),
		);
	}

	/**
	 * Month and weekday names accepted in cron fields.
	 *
	 * @param string $field Field key.
	 * @return array name => number
	 */
	private static function names( $field ) {
		if ( 'mon' === $field ) {
			return array_flip( array( 1 => 'jan', 'feb', 'mar', 'apr', 'may', 'jun', 'jul', 'aug', 'sep', 'oct', 'nov', 'dec' ) );
		}
		if ( 'wday' === $field ) {
			return array_flip( array( 'sun', 'mon', 'tue', 'wed', 'thu', 'fri', 'sat' ) );
		}
		return array();
	}

	/**
	 * Parses a cron expression.
	 *
	 * @param string $expr Cron expression (minute hour day month weekday).
	 * @return array|WP_Error {
	 *     @type string $expr   Normalized expression.
	 *     @type array  $sets   Allowed values per field, sorted.
	 *     @type array  $star   Whether each field was a plain '*'.
	 *     @type bool   $raised Whether a minute step was raised to MIN_MINUTES.
	 * }
	 */
	public static function parse( $expr ) {
		$parts = preg_split( '/\s+/', strtolower( trim( (string) $expr ) ) );
		if ( 5 !== count( $parts ) || '' === $parts[0] ) {
			return new WP_Error( 'wpematico_cron_count', __( 'A cron expression has 5 parts separated by spaces: minute, hour, day of the month, month and day of the week.', 'wpematico' ) );
		}
		$out    = array( 'sets' => array(), 'star' => array(), 'raised' => false );
		$i      = 0;
		$tokens = array();
		foreach ( self::fields() as $key => $spec ) {
			list( $min, $max, $label ) = $spec;
			$raw   = $parts[ $i++ ];
			$names = self::names( $key );
			$set   = array();
			$clean = array();
			foreach ( explode( ',', $raw ) as $part ) {
				$bad = new WP_Error(
					'wpematico_cron_field',
					/* translators: 1: field name, e.g. "hour"; 2: what was typed. */
					sprintf( __( 'The %1$s part (“%2$s”) is not valid.', 'wpematico' ), $label, $raw )
				);
				if ( ! preg_match( '/^(\*|([0-9]{1,2}|[a-z]{3})(?:-([0-9]{1,2}|[a-z]{3}))?)(?:\/([0-9]{1,2}))?$/', $part, $m ) ) {
					return $bad;
				}
				$step = isset( $m[4] ) && '' !== $m[4] ? (int) $m[4] : 0;
				if ( isset( $m[4] ) && '' !== $m[4] && $step < 1 ) {
					return $bad;
				}
				if ( '*' === $m[1] ) {
					$from = $min;
					$to   = 'wday' === $key ? 6 : $max;
				} else {
					$from = self::value( $m[2], $names );
					$to   = ( isset( $m[3] ) && '' !== $m[3] ) ? self::value( $m[3], $names ) : ( $step ? $max : $from );
					if ( false === $from || false === $to ) {
						return $bad;
					}
					if ( $from < $min || $to > $max || $from > $to ) {
						return new WP_Error(
							'wpematico_cron_range',
							/* translators: 1: field name, e.g. "hour"; 2: lowest value; 3: highest value. */
							sprintf( __( 'The %1$s must be between %2$d and %3$d.', 'wpematico' ), $label, $min, $max )
						);
					}
				}
				$range = $to > $from;
				if ( 'minutes' === $key && $range && max( 1, $step ) < self::MIN_MINUTES ) {
					$step          = self::MIN_MINUTES;
					$out['raised'] = true;
				}
				for ( $v = $from; $v <= $to; $v += max( 1, $step ) ) {
					$set[] = ( 'wday' === $key && 7 === $v ) ? 0 : $v;
				}
				$clean[] = strtr( $part, $names );
			}
			$set = array_values( array_unique( $set ) );
			sort( $set );
			$out['sets'][ $key ] = $set;
			$out['star'][ $key ] = ( '*' === $raw );
			$tokens[]            = implode( ',', array_unique( $clean ) );
		}
		$out['expr'] = implode( ' ', $tokens );
		return $out;
	}

	/**
	 * Number of a field value (digits or a name).
	 *
	 * @param string $v     Value.
	 * @param array  $names Accepted names.
	 * @return int|false
	 */
	private static function value( $v, $names ) {
		if ( ctype_digit( $v ) ) {
			return (int) $v;
		}
		return isset( $names[ $v ] ) ? $names[ $v ] : false;
	}

	/**
	 * Checks an expression completely: syntax, ranges and that it ever runs.
	 *
	 * @param string $expr Cron expression.
	 * @return string|WP_Error Normalized expression.
	 */
	public static function validate( $expr ) {
		$p = self::parse( $expr );
		if ( is_wp_error( $p ) ) {
			return $p;
		}
		if ( ! self::runs_from( $p, time(), 1 ) ) {
			return new WP_Error( 'wpematico_cron_never', __( 'This schedule never runs (for example, 31 February).', 'wpematico' ) );
		}
		return $p['expr'];
	}

	/**
	 * Next run after a moment.
	 *
	 * @param string   $expr  Cron expression.
	 * @param int|null $after Unix timestamp; now when null.
	 * @return int|false
	 */
	public static function next( $expr, $after = null ) {
		$runs = self::next_runs( $expr, 1, $after );
		if ( ! $runs ) {
			$runs = self::next_runs( self::DEFAULT_PERIOD, 1, $after );
		}
		return $runs ? $runs[0] : false;
	}

	/**
	 * Next runs after a moment.
	 *
	 * @param string   $expr  Cron expression.
	 * @param int      $count How many.
	 * @param int|null $after Unix timestamp; now when null.
	 * @return int[]
	 */
	public static function next_runs( $expr, $count = 3, $after = null ) {
		$p = self::parse( $expr );
		if ( is_wp_error( $p ) ) {
			return array();
		}
		return self::runs_from( $p, null === $after ? time() : (int) $after, max( 1, (int) $count ) );
	}

	/**
	 * Runs of a parsed expression after a moment.
	 *
	 * A day has to match both the day of the month and the day of the week, as
	 * campaigns have always read it.
	 *
	 * @param array $p     parse() result.
	 * @param int   $after Unix timestamp.
	 * @param int   $count How many.
	 * @return int[]
	 */
	private static function runs_from( $p, $after, $count ) {
		$s     = $p['sets'];
				$tz    = wp_timezone();
		$day   = ( new DateTimeImmutable( '@' . $after ) )->setTimezone( $tz )->setTime( 0, 0, 0 );
		$runs  = array();
		$last  = $after;
		for ( $d = 0; $d < self::LOOKAHEAD_DAYS; $d++, $day = $day->modify( '+1 day' ) ) {
			if ( ! in_array( (int) $day->format( 'n' ), $s['mon'], true ) ) {
				continue;
			}
			$by_mday = in_array( (int) $day->format( 'j' ), $s['mday'], true );
			$by_wday = in_array( (int) $day->format( 'w' ), $s['wday'], true );
			if ( ! ( $by_mday && $by_wday ) ) {
				continue;
			}
			foreach ( $s['hours'] as $h ) {
				foreach ( $s['minutes'] as $m ) {
					$ts = $day->setTime( $h, $m, 0 )->getTimestamp();
					// "> $last" also drops the repeated hour when the clock goes back (DST).
					if ( $ts > $last ) {
						$runs[] = $ts;
						$last   = $ts;
						if ( count( $runs ) >= $count ) {
							return $runs;
						}
					}
				}
			}
		}
		return $runs;
	}

	/**
	 * Plain-language text of a cron expression, e.g. "Monday and Friday at 03:00".
	 *
	 * @param string $expr Cron expression.
	 * @return string Empty when the expression is not valid.
	 */
	public static function describe( $expr ) {
		global $wp_locale;
		$p = self::parse( $expr );
		if ( is_wp_error( $p ) ) {
			return '';
		}
		$s = $p['sets'];

		// Time of day.
		$every = '';
		$times = '';
		$step  = self::even_step( $s['minutes'], 60 );
		if ( 24 === count( $s['hours'] ) && count( $s['minutes'] ) > 1 && $step ) {
			/* translators: %s: number of minutes. */
			$every = sprintf( _n( 'Every %s minute', 'Every %s minutes', $step, 'wpematico' ), $step );
		} elseif ( 1 === count( $s['minutes'] ) && ( $hstep = self::even_step( $s['hours'], 24 ) ) ) {
			$minute = $s['minutes'][0];
			if ( 1 === $hstep ) {
				$every = __( 'Every hour', 'wpematico' );
			} else {
				/* translators: %s: number of hours. */
				$every = sprintf( _n( 'Every %s hour', 'Every %s hours', $hstep, 'wpematico' ), $hstep );
			}
			if ( $minute ) {
				/* translators: 1: "Every 6 hours"; 2: minute, e.g. 15. */
				$every = sprintf( __( '%1$s, at minute %2$d', 'wpematico' ), $every, $minute );
			}
		} elseif ( count( $s['minutes'] ) * count( $s['hours'] ) <= 6 ) {
			$list = array();
			foreach ( $s['hours'] as $h ) {
				foreach ( $s['minutes'] as $m ) {
					// Same time format as the rest of the site (03:00 or 3:00 am).
					$list[] = wp_date( get_option( 'time_format' ), $h * HOUR_IN_SECONDS + $m * MINUTE_IN_SECONDS, new DateTimeZone( 'UTC' ) );
				}
			}
			$times = wp_sprintf( '%l', $list );
		} else {
			$n     = count( $s['minutes'] ) * count( $s['hours'] );
			/* translators: %s: number of runs. */
			$every = sprintf( _n( '%s time a day', '%s times a day', $n, 'wpematico' ), $n );
		}

		// Days.
		$wday = '';
		if ( ! $p['star']['wday'] && count( $s['wday'] ) < 7 ) {
			if ( array( 1, 2, 3, 4, 5 ) === $s['wday'] ) {
				$wday = __( 'on weekdays', 'wpematico' );
			} elseif ( array( 0, 6 ) === $s['wday'] ) {
				$wday = __( 'on weekends', 'wpematico' );
			} else {
				$names = array();
				foreach ( self::week_order( $s['wday'] ) as $d ) {
					$names[] = $wp_locale->get_weekday( $d );
				}
				/* translators: %s: list of weekdays. */
				$wday = wp_sprintf( __( 'on %l', 'wpematico' ), $names );
			}
		}
		$mday = '';
		if ( ! $p['star']['mday'] && count( $s['mday'] ) < 31 ) {
			/* translators: %s: list of days of the month, e.g. "1 and 15". */
			$mday = wp_sprintf( _n( 'on day %l of the month', 'on days %l of the month', count( $s['mday'] ), 'wpematico' ), $s['mday'] );
		}
		if ( $mday && $wday ) {
			/* translators: 1: "on day 1 of the month"; 2: "on Monday". */
			$days = sprintf( __( '%1$s and %2$s', 'wpematico' ), $mday, $wday );
		} else {
			$days = $mday . $wday;
		}
		$months = '';
		if ( count( $s['mon'] ) < 12 ) {
			$names = array();
			foreach ( $s['mon'] as $mo ) {
				$names[] = $wp_locale->get_month( $mo );
			}
			/* translators: %s: list of months. */
			$months = wp_sprintf( __( 'in %l', 'wpematico' ), $names );
		}

		if ( $times ) {
			if ( $days ) {
				/* translators: 1: "on Monday and Friday"; 2: list of times. */
				$text = sprintf( __( '%1$s at %2$s', 'wpematico' ), $days, $times );
			} else {
				/* translators: %s: list of times. */
				$text = sprintf( __( 'every day at %s', 'wpematico' ), $times );
			}
		} else {
			/* translators: 1: schedule text, e.g. "Every 6 hours"; 2: extra detail, e.g. "on Monday" or "in January". */
			$text = $days ? sprintf( __( '%1$s, %2$s', 'wpematico' ), $every, $days ) : $every;
		}
		if ( $months ) {
			/* translators: 1: schedule text, e.g. "Every 6 hours"; 2: extra detail, e.g. "on Monday" or "in January". */
			$text = sprintf( __( '%1$s, %2$s', 'wpematico' ), $text, $months );
		}
		return self::ucfirst( $text );
	}

	/**
	 * Step when the values are 0, n, 2n… covering the whole cycle evenly.
	 *
	 * @param int[] $values Sorted values.
	 * @param int   $cycle  60 for minutes, 24 for hours.
	 * @return int 0 when the values are not evenly spaced.
	 */
	private static function even_step( $values, $cycle ) {
		$n = count( $values );
		// One value is a time of day ("00:00"), not an interval.
		if ( $n < 2 || 0 !== $values[0] || 0 !== $cycle % $n ) {
			return 0;
		}
		$step = $cycle / $n;
		return range( 0, $cycle - 1, $step ) === $values ? (int) $step : 0;
	}

	/**
	 * Weekdays sorted from the site's first day of the week.
	 *
	 * @param int[] $days Weekdays 0-6.
	 * @return int[]
	 */
	public static function week_order( $days = array( 0, 1, 2, 3, 4, 5, 6 ) ) {
		$start = (int) get_option( 'start_of_week', 1 );
		$out   = array();
		for ( $i = 0; $i < 7; $i++ ) {
			$d = ( $start + $i ) % 7;
			if ( in_array( $d, $days, true ) ) {
				$out[] = $d;
			}
		}
		return $out;
	}

	/**
	 * Upper-cases the first letter (multibyte safe).
	 *
	 * @param string $text Text.
	 * @return string
	 */
	private static function ucfirst( $text ) {
		if ( function_exists( 'mb_substr' ) ) {
			return mb_strtoupper( mb_substr( $text, 0, 1 ) ) . mb_substr( $text, 1 );
		}
		return ucfirst( $text );
	}

	/**
	 * Simple schedule read from a cron expression. Anything else is "custom".
	 *
	 * @param string $period Cron expression.
	 * @return array {
	 *     @type string $mode  interval|days|month|custom
	 *     @type string $every Interval key (interval mode).
	 *     @type int[]  $days  Weekdays 0-6 (days mode).
	 *     @type array  $times Times HH:MM (days and month modes).
	 *     @type int    $mday  Day of the month 1-28 (month mode).
	 * }
	 */
	public static function from_period( $period ) {
		$s      = array( 'mode' => 'custom', 'every' => 'h6', 'days' => array( 0, 1, 2, 3, 4, 5, 6 ), 'times' => array( '03:00' ), 'mday' => 1 );
		$period = trim( preg_replace( '/\s+/', ' ', strtolower( (string) $period ) ) );
		$all    = self::intervals();
		$p      = self::parse( $period );
		if ( ! is_wp_error( $p ) && $p['star']['mday'] && $p['star']['mon'] && $p['star']['wday'] ) {
			$minutes = $p['sets']['minutes'];
			$hours   = $p['sets']['hours'];
			$key     = '';
			if ( 24 === count( $hours ) && array( 0 ) === $minutes ) {
				$key = 'h1';
			} elseif ( 24 === count( $hours ) ) {
				$key = 'm' . self::even_step( $minutes, 60 );
			} elseif ( array( 0 ) === $minutes ) {
				$key = 'h' . self::even_step( $hours, 24 );
			}
			if ( isset( $all[ $key ] ) ) {
				$s['mode']  = 'interval';
				$s['every'] = $key;
				return $s;
			}
		}
		if ( preg_match( '/^\*\/(\d{1,2}) \* \* \* \*$/', $period, $m ) && isset( $all[ 'm' . (int) $m[1] ] ) ) {
			$s['mode']  = 'interval';
			$s['every'] = 'm' . (int) $m[1];
		} elseif ( preg_match( '/^0 (\*|\*\/(\d{1,2})) \* \* \*$/', $period, $m ) && isset( $all[ 'h' . ( isset( $m[2] ) ? (int) $m[2] : 1 ) ] ) ) {
			$s['mode']  = 'interval';
			$s['every'] = 'h' . ( isset( $m[2] ) ? (int) $m[2] : 1 );
		} elseif ( preg_match( '/^(\d{1,2}) (\d{1,2}(?:,\d{1,2}){0,3}) (\*|\d{1,2}) \* (\*|[0-7](?:,[0-7])*)$/', $period, $m ) ) {
			$minute = (int) $m[1];
			$hours  = array_map( 'intval', explode( ',', $m[2] ) );
			if ( $minute > 59 || max( $hours ) > 23 || count( $hours ) !== count( array_unique( $hours ) ) ) {
				return $s;
			}
			sort( $hours );
			$times = array();
			foreach ( $hours as $h ) {
				$times[] = sprintf( '%02d:%02d', $h, $minute );
			}
			if ( '*' !== $m[3] ) {
				// Once a month: only days 1-28 (every month has them) and every weekday.
				if ( '*' !== $m[4] || (int) $m[3] < 1 || (int) $m[3] > 28 ) {
					return $s;
				}
				$s['mode'] = 'month';
				$s['mday'] = (int) $m[3];
			} else {
				$days = '*' === $m[4] ? array( 0, 1, 2, 3, 4, 5, 6 ) : array_map( 'intval', explode( ',', str_replace( '7', '0', $m[4] ) ) );
				$days = array_values( array_unique( $days ) );
				sort( $days );
				$s['mode'] = 'days';
				$s['days'] = $days;
			}
			$s['times'] = $times;
		}
		return $s;
	}

	/**
	 * Cron expression built from the simple schedule fields of the editor.
	 *
	 * @param array $f Fields: sched_mode, sched_every, sched_days[], sched_times[], sched_mday, cron_expr.
	 * @return string|WP_Error
	 */
	public static function to_period( $f ) {
		$mode = isset( $f['sched_mode'] ) ? (string) $f['sched_mode'] : 'custom';
		switch ( $mode ) {
			case 'interval':
				$all = self::intervals();
				$key = isset( $f['sched_every'] ) ? (string) $f['sched_every'] : '';
				if ( ! isset( $all[ $key ] ) ) {
					return new WP_Error( 'wpematico_sched_every', __( 'Choose how often the campaign runs.', 'wpematico' ) );
				}
				list( $n, $unit ) = $all[ $key ];
				if ( 'm' === $unit ) {
					return '*/' . $n . ' * * * *';
				}
				return 1 === $n ? '0 * * * *' : '0 */' . $n . ' * * *';

			case 'days':
			case 'month':
				$times = self::times( isset( $f['sched_times'] ) ? $f['sched_times'] : array() );
				if ( is_wp_error( $times ) ) {
					return $times;
				}
				list( $minute, $hours ) = $times;
				if ( 'month' === $mode ) {
					$mday = isset( $f['sched_mday'] ) ? absint( $f['sched_mday'] ) : 0;
					if ( $mday < 1 || $mday > 28 ) {
						return new WP_Error( 'wpematico_sched_mday', __( 'Choose a day of the month between 1 and 28.', 'wpematico' ) );
					}
					return $minute . ' ' . $hours . ' ' . $mday . ' * *';
				}
				$days = array();
				foreach ( (array) ( isset( $f['sched_days'] ) ? $f['sched_days'] : array() ) as $d ) {
					if ( is_scalar( $d ) && ctype_digit( (string) $d ) && (int) $d <= 7 ) {
						$days[] = (int) $d % 7;
					}
				}
				$days = array_values( array_unique( $days ) );
				sort( $days );
				if ( ! $days ) {
					return new WP_Error( 'wpematico_sched_days', __( 'Choose at least one day.', 'wpematico' ) );
				}
				return $minute . ' ' . $hours . ' * * ' . ( 7 === count( $days ) ? '*' : implode( ',', $days ) );

			default:
				return self::validate( isset( $f['cron_expr'] ) && is_scalar( $f['cron_expr'] ) ? (string) $f['cron_expr'] : '' );
		}
	}

	/**
	 * Times of the simple schedule as a minute and a list of hours.
	 *
	 * A cron expression has one minute list for every hour, so all the times
	 * must share their minutes (09:30 and 18:30).
	 *
	 * @param array $raw Times HH:MM.
	 * @return array|WP_Error array( minute, "h1,h2" )
	 */
	private static function times( $raw ) {
		$minute = null;
		$hours  = array();
		foreach ( (array) $raw as $time ) {
			if ( ! is_scalar( $time ) || '' === trim( (string) $time ) ) {
				continue;
			}
			if ( ! preg_match( '/^(\d{1,2}):(\d{2})$/', trim( (string) $time ), $t ) || (int) $t[1] > 23 || (int) $t[2] > 59 ) {
				return new WP_Error( 'wpematico_sched_time', __( 'Enter the times as hours and minutes, for example 03:00.', 'wpematico' ) );
			}
			if ( null !== $minute && (int) $t[2] !== $minute ) {
				return new WP_Error( 'wpematico_sched_minutes', __( 'All the times must use the same minutes, for example 09:30 and 18:30.', 'wpematico' ) );
			}
			$minute  = (int) $t[2];
			$hours[] = (int) $t[1];
		}
		$hours = array_values( array_unique( $hours ) );
		if ( ! $hours ) {
			return new WP_Error( 'wpematico_sched_time', __( 'Enter at least one time.', 'wpematico' ) );
		}
		if ( count( $hours ) > self::MAX_TIMES ) {
			/* translators: %d: maximum number of times. */
			return new WP_Error( 'wpematico_sched_many', sprintf( __( 'Use at most %d times a day.', 'wpematico' ), self::MAX_TIMES ) );
		}
		sort( $hours );
		return array( $minute, implode( ',', $hours ) );
	}

	/**
	 * Data for the live preview of the editor.
	 *
	 * @param string|WP_Error $period Cron expression, or the error of to_period().
	 * @return array { valid, period, summary, next[], notes[], message }
	 */
	public static function preview( $period ) {
		if ( is_wp_error( $period ) ) {
			return array( 'valid' => false, 'message' => $period->get_error_message() );
		}
		$p    = self::parse( $period );
		$next = array();
		foreach ( self::next_runs( $period, 3 ) as $ts ) {
			$next[] = wp_date( 'l, ' . get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), $ts );
		}
		$notes = array();
		if ( ! is_wp_error( $p ) && $p['raised'] ) {
			$notes[] = __( 'Campaigns are checked every 5 minutes, so the shortest interval is 5 minutes.', 'wpematico' );
		}
		return array(
			'valid'   => true,
			'period'  => $period,
			'summary' => self::describe( $period ),
			'next'    => $next,
			'notes'   => $notes,
		);
	}
}
