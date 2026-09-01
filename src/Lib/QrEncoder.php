<?php
namespace Pay4All\Win\Lib;

if ( ! defined( 'ABSPATH' ) ) { exit; }

/**
 * Self-contained QR code encoder + SVG renderer.
 *
 * Written from scratch under the plugin's own GPL v2 license (no bundled
 * third-party library, no vendor/ folder, no dependency on GD/Imagick).
 *
 * Scope :
 *   - Byte mode only  (URLs, arbitrary ASCII/UTF-8)
 *   - Error correction level L (~7% recovery)
 *   - Versions 1 to 9  (up to 230 characters)
 *
 * That envelope is deliberate : it keeps the tables small enough to
 * inline without needing to ship a full 40-version implementation, and
 * every contest URL we render (~50 to 130 chars typically) fits into
 * versions 3-6 with room to spare. If a caller ever pushes over 230
 * chars, encode() throws so we fail loud rather than silently truncate.
 *
 * ISO/IEC 18004:2015 references throughout the code, section number in
 * comments where the source is not obvious.
 */
final class QrEncoder {

	/**
	 * Per-version table for EC level L :
	 *   [ total_codewords, data_codewords, ec_codewords_per_block, num_blocks ]
	 * Versions 1-5 use a single block ; 6-9 split into 2 uniform blocks.
	 */
	private const VERSION_INFO = [
		1 => [ 26,  19,  7, 1 ],
		2 => [ 44,  34, 10, 1 ],
		3 => [ 70,  55, 15, 1 ],
		4 => [ 100, 80, 20, 1 ],
		5 => [ 134, 108, 26, 1 ],
		6 => [ 172, 136, 18, 2 ],
		7 => [ 196, 156, 20, 2 ],
		8 => [ 242, 194, 24, 2 ],
		9 => [ 292, 232, 30, 2 ],
	];

	/**
	 * Alignment-pattern center coordinates per version (versions 2-9).
	 * A pattern is placed at every (x, y) intersection of these lists,
	 * except where it would overlap a finder pattern.
	 */
	private const ALIGNMENT_POSITIONS = [
		2 => [ 6, 18 ],
		3 => [ 6, 22 ],
		4 => [ 6, 26 ],
		5 => [ 6, 30 ],
		6 => [ 6, 34 ],
		7 => [ 6, 22, 38 ],
		8 => [ 6, 24, 42 ],
		9 => [ 6, 26, 46 ],
	];

	/**
	 * 18-bit BCH-encoded version information strings for versions 7-9.
	 * Pre-computed from the standard so we don't ship the encoder for
	 * a table we only need three entries from.
	 */
	private const VERSION_INFO_STRING = [
		7 => 0x07C94,
		8 => 0x085BC,
		9 => 0x09A99,
	];

	/**
	 * 15-bit BCH-encoded format-information strings for EC level L,
	 * indexed by mask pattern number (0-7). Pre-computed and XORed
	 * with 0x5412 as the standard requires.
	 */
	private const FORMAT_INFO_L = [
		0 => 0x77C4,
		1 => 0x72F3,
		2 => 0x7DAA,
		3 => 0x789D,
		4 => 0x662F,
		5 => 0x6318,
		6 => 0x6C41,
		7 => 0x6976,
	];

	/**
	 * Renders an SVG string encoding `$data`.
	 *
	 * @param string $data   Payload (typically an URL). Max 230 bytes.
	 * @param int    $size   Rendered pixel size (both width + height).
	 * @param string $fg     Dark-module color (any CSS color).
	 * @param string $bg     Background color (any CSS color, or 'transparent').
	 * @param int    $margin Quiet-zone in modules (default 4, per spec).
	 * @return string SVG markup, ready to echo.
	 */
	public static function svg( string $data, int $size = 220, string $fg = '#000', string $bg = '#ffffff', int $margin = 4 ) : string {
		$matrix  = self::encode( $data );
		$modules = count( $matrix );
		$total   = $modules + 2 * $margin;
		// Assemble a flat list of rect elements for each dark module.
		// We could merge horizontal runs for smaller SVGs, but a v6 QR
		// (~40x40) at ~5-10 dark modules per row is already tiny (<8 KB)
		// so the extra code isn't worth it here.
		$rects = '';
		for ( $y = 0; $y < $modules; $y++ ) {
			for ( $x = 0; $x < $modules; $x++ ) {
				if ( $matrix[ $y ][ $x ] ) {
					$rects .= '<rect x="' . ( $x + $margin ) . '" y="' . ( $y + $margin ) . '" width="1" height="1"/>';
				}
			}
		}
		$bg_rect = ( $bg === 'transparent' || $bg === '' )
			? ''
			: '<rect width="100%" height="100%" fill="' . htmlspecialchars( $bg, ENT_QUOTES ) . '"/>';
		return '<svg xmlns="http://www.w3.org/2000/svg"'
			. ' viewBox="0 0 ' . $total . ' ' . $total . '"'
			. ' width="' . (int) $size . '" height="' . (int) $size . '"'
			. ' shape-rendering="crispEdges" role="img" aria-label="QR code">'
			. $bg_rect
			. '<g fill="' . htmlspecialchars( $fg, ENT_QUOTES ) . '">' . $rects . '</g>'
			. '</svg>';
	}

	/**
	 * Encodes $data and returns the finished bit matrix (dark = true).
	 *
	 * @return array<int, array<int, bool>>
	 */
	public static function encode( string $data ) : array {
		$len = strlen( $data );
		if ( $len === 0 )   { throw new \InvalidArgumentException( 'QR payload cannot be empty.' ); }
		if ( $len > 230 )   { throw new \InvalidArgumentException( 'QR payload exceeds the 230-byte envelope of this encoder.' ); }

		$version = self::pick_version( $len );
		list( , $data_cw, $ec_per_block, $num_blocks ) = self::VERSION_INFO[ $version ];

		$codewords = self::build_data_codewords( $data, $version, $data_cw );
		$final_cw  = self::interleave_with_ecc( $codewords, $data_cw, $ec_per_block, $num_blocks );
		$modules   = self::version_size( $version );
		$matrix    = self::empty_matrix( $modules );
		$reserved  = self::empty_matrix( $modules );

		self::place_finder_patterns( $matrix, $reserved, $modules );
		self::place_timing_patterns( $matrix, $reserved, $modules );
		self::place_alignment_patterns( $matrix, $reserved, $version );
		self::reserve_format_areas( $reserved, $modules );
		if ( $version >= 7 ) {
			self::reserve_version_areas( $reserved, $modules );
		}
		// Dark module (section 6.9). Always at (8, 4*V+9).
		$matrix[ 4 * $version + 9 ][ 8 ] = true;
		$reserved[ 4 * $version + 9 ][ 8 ] = true;

		self::place_data_bits( $matrix, $reserved, $final_cw, $modules );

		// Pick the mask that minimises the penalty score (section 7.8).
		$best_mask   = 0;
		$best_score  = PHP_INT_MAX;
		$best_matrix = null;
		for ( $m = 0; $m < 8; $m++ ) {
			$candidate = self::apply_mask( $matrix, $reserved, $m );
			self::stamp_format_info( $candidate, $m, $modules );
			if ( $version >= 7 ) {
				self::stamp_version_info( $candidate, $version, $modules );
			}
			$score = self::penalty( $candidate, $modules );
			if ( $score < $best_score ) {
				$best_score  = $score;
				$best_mask   = $m;
				$best_matrix = $candidate;
			}
		}
		return $best_matrix;
	}

	// ---- Version selection ------------------------------------------------

	private static function pick_version( int $byte_len ) : int {
		// Header bits : mode (4) + char-count-indicator (8 for v1-9, 16 for
		// v10+; we only handle up to v9 so it's always 8).
		$needed_bits = 4 + 8 + ( $byte_len * 8 ) + 4; // + terminator
		foreach ( self::VERSION_INFO as $v => $info ) {
			if ( $info[1] * 8 >= $needed_bits ) {
				return $v;
			}
		}
		throw new \InvalidArgumentException( 'QR payload does not fit versions 1-9 with EC-L.' );
	}

	private static function version_size( int $version ) : int {
		return 4 * $version + 17;
	}

	// ---- Data codewords ---------------------------------------------------

	/**
	 * Builds the raw data codeword sequence : mode + count + bytes +
	 * terminator + pad-to-byte-boundary + fill with 0xEC / 0x11 up to
	 * $data_cw. Returned as an array of 8-bit integers.
	 *
	 * @return array<int, int>
	 */
	private static function build_data_codewords( string $data, int $version, int $data_cw ) : array {
		unset( $version );
		$bits = '';
		// Byte mode indicator.
		$bits .= '0100';
		// Character count indicator (8 bits for v1-9).
		$bits .= str_pad( decbin( strlen( $data ) ), 8, '0', STR_PAD_LEFT );
		// Payload.
		for ( $i = 0, $n = strlen( $data ); $i < $n; $i++ ) {
			$bits .= str_pad( decbin( ord( $data[ $i ] ) ), 8, '0', STR_PAD_LEFT );
		}
		// Terminator : up to 4 zero bits, capped by remaining capacity.
		$capacity_bits = $data_cw * 8;
		$term_len      = min( 4, $capacity_bits - strlen( $bits ) );
		if ( $term_len > 0 ) { $bits .= str_repeat( '0', $term_len ); }
		// Pad to byte boundary.
		if ( strlen( $bits ) % 8 !== 0 ) {
			$bits .= str_repeat( '0', 8 - ( strlen( $bits ) % 8 ) );
		}
		// Convert to codewords.
		$out = [];
		for ( $i = 0, $n = strlen( $bits ); $i < $n; $i += 8 ) {
			$out[] = bindec( substr( $bits, $i, 8 ) );
		}
		// Pad with alternating 0xEC / 0x11 to reach data_cw.
		$pad = [ 0xEC, 0x11 ];
		$k   = 0;
		while ( count( $out ) < $data_cw ) {
			$out[] = $pad[ $k % 2 ];
			$k++;
		}
		return $out;
	}

	/**
	 * Splits data codewords into blocks, computes EC codewords per block,
	 * then interleaves data columns first then EC columns (section 7.6).
	 *
	 * @param array<int, int> $codewords
	 * @return array<int, int>
	 */
	private static function interleave_with_ecc( array $codewords, int $data_cw, int $ec_per_block, int $num_blocks ) : array {
		$per_block = intdiv( $data_cw, $num_blocks );
		$data_blocks = [];
		$ec_blocks   = [];
		for ( $b = 0; $b < $num_blocks; $b++ ) {
			$slice = array_slice( $codewords, $b * $per_block, $per_block );
			$data_blocks[] = $slice;
			$ec_blocks[]   = self::rs_encode( $slice, $ec_per_block );
		}
		$out = [];
		// Interleave data columns.
		for ( $col = 0; $col < $per_block; $col++ ) {
			for ( $b = 0; $b < $num_blocks; $b++ ) {
				if ( isset( $data_blocks[ $b ][ $col ] ) ) {
					$out[] = $data_blocks[ $b ][ $col ];
				}
			}
		}
		// Interleave EC columns.
		for ( $col = 0; $col < $ec_per_block; $col++ ) {
			for ( $b = 0; $b < $num_blocks; $b++ ) {
				if ( isset( $ec_blocks[ $b ][ $col ] ) ) {
					$out[] = $ec_blocks[ $b ][ $col ];
				}
			}
		}
		return $out;
	}

	// ---- Reed-Solomon over GF(256) ---------------------------------------

	/** @var array<int, int>|null Log table (α^i for i in 0..255). */
	private static $gf_exp = null;
	/** @var array<int, int>|null Antilog table (log_α x for x in 1..255). */
	private static $gf_log = null;

	private static function init_gf() : void {
		if ( self::$gf_exp !== null ) { return; }
		$exp = array_fill( 0, 512, 0 );
		$log = array_fill( 0, 256, 0 );
		$x   = 1;
		for ( $i = 0; $i < 255; $i++ ) {
			$exp[ $i ]      = $x;
			$log[ $x ]      = $i;
			$x <<= 1;
			if ( $x & 0x100 ) { $x ^= 0x11D; }  // primitive polynomial
		}
		// Duplicate the table so we can index up to 510 without wrapping.
		for ( $i = 255; $i < 512; $i++ ) { $exp[ $i ] = $exp[ $i - 255 ]; }
		self::$gf_exp = $exp;
		self::$gf_log = $log;
	}

	private static function gf_mul( int $a, int $b ) : int {
		if ( $a === 0 || $b === 0 ) { return 0; }
		return self::$gf_exp[ self::$gf_log[ $a ] + self::$gf_log[ $b ] ];
	}

	/**
	 * Computes the generator polynomial for `$degree` EC codewords :
	 *   g(x) = (x - α^0)(x - α^1)...(x - α^{degree-1})
	 * Returned coefficients are ordered highest-degree first.
	 *
	 * @return array<int, int>
	 */
	private static function rs_generator( int $degree ) : array {
		self::init_gf();
		$poly = [ 1 ];
		for ( $i = 0; $i < $degree; $i++ ) {
			// Multiply by (x - α^i)  =  (x + α^i) in GF(2).
			$new = array_fill( 0, count( $poly ) + 1, 0 );
			for ( $j = 0; $j < count( $poly ); $j++ ) {
				$new[ $j ]     ^= $poly[ $j ];  // x * poly[j]
				$new[ $j + 1 ] ^= self::gf_mul( $poly[ $j ], self::$gf_exp[ $i ] );
			}
			$poly = $new;
		}
		return $poly;
	}

	/**
	 * Reed-Solomon encodes `$data` producing `$ec_len` EC codewords.
	 * Standard polynomial long-division in GF(256).
	 *
	 * @param array<int, int> $data
	 * @return array<int, int>
	 */
	private static function rs_encode( array $data, int $ec_len ) : array {
		self::init_gf();
		$gen = self::rs_generator( $ec_len );
		// Register = data followed by ec_len zeros. We only track the
		// last ec_len entries since data ones exit unchanged after XOR.
		$reg = array_merge( $data, array_fill( 0, $ec_len, 0 ) );
		for ( $i = 0, $n = count( $data ); $i < $n; $i++ ) {
			$factor = $reg[ $i ];
			if ( $factor === 0 ) { continue; }
			for ( $j = 0; $j <= $ec_len; $j++ ) {
				$reg[ $i + $j ] ^= self::gf_mul( $gen[ $j ], $factor );
			}
		}
		return array_slice( $reg, count( $data ) );
	}

	// ---- Matrix construction ---------------------------------------------

	/**
	 * @return array<int, array<int, bool>>
	 */
	private static function empty_matrix( int $modules ) : array {
		$row = array_fill( 0, $modules, false );
		return array_fill( 0, $modules, $row );
	}

	private static function place_finder_patterns( array &$matrix, array &$reserved, int $modules ) : void {
		$corners = [ [ 0, 0 ], [ $modules - 7, 0 ], [ 0, $modules - 7 ] ];
		foreach ( $corners as $c ) {
			list( $cx, $cy ) = $c;
			for ( $dy = -1; $dy <= 7; $dy++ ) {
				for ( $dx = -1; $dx <= 7; $dx++ ) {
					$x = $cx + $dx;
					$y = $cy + $dy;
					if ( $x < 0 || $y < 0 || $x >= $modules || $y >= $modules ) { continue; }
					$reserved[ $y ][ $x ] = true;
					// Ring : black on outer 7x7 border + inner 3x3 core.
					$in_outer = ( $dx >= 0 && $dx < 7 && $dy >= 0 && $dy < 7 );
					if ( ! $in_outer ) {
						continue; // Separator column/row : leave white.
					}
					$is_border = ( $dx === 0 || $dx === 6 || $dy === 0 || $dy === 6 );
					$is_inner  = ( $dx >= 2 && $dx <= 4 && $dy >= 2 && $dy <= 4 );
					$matrix[ $y ][ $x ] = ( $is_border || $is_inner );
				}
			}
		}
	}

	private static function place_timing_patterns( array &$matrix, array &$reserved, int $modules ) : void {
		for ( $i = 8; $i < $modules - 8; $i++ ) {
			$dark = ( $i % 2 === 0 );
			$matrix[ 6 ][ $i ] = $dark;
			$matrix[ $i ][ 6 ] = $dark;
			$reserved[ 6 ][ $i ] = true;
			$reserved[ $i ][ 6 ] = true;
		}
	}

	private static function place_alignment_patterns( array &$matrix, array &$reserved, int $version ) : void {
		if ( ! isset( self::ALIGNMENT_POSITIONS[ $version ] ) ) { return; }
		$positions = self::ALIGNMENT_POSITIONS[ $version ];
		$modules   = self::version_size( $version );
		foreach ( $positions as $cy ) {
			foreach ( $positions as $cx ) {
				// Skip positions that overlap a finder pattern.
				if ( ( $cx < 8 && $cy < 8 ) ||
				     ( $cx < 8 && $cy > $modules - 9 ) ||
				     ( $cx > $modules - 9 && $cy < 8 ) ) {
					continue;
				}
				for ( $dy = -2; $dy <= 2; $dy++ ) {
					for ( $dx = -2; $dx <= 2; $dx++ ) {
						$is_border = ( abs( $dx ) === 2 || abs( $dy ) === 2 );
						$is_center = ( $dx === 0 && $dy === 0 );
						$matrix[ $cy + $dy ][ $cx + $dx ] = ( $is_border || $is_center );
						$reserved[ $cy + $dy ][ $cx + $dx ] = true;
					}
				}
			}
		}
	}

	private static function reserve_format_areas( array &$reserved, int $modules ) : void {
		// Around top-left finder : row 8 (cols 0-8 minus timing 6) + col 8 (rows 0-8 minus timing 6).
		for ( $i = 0; $i <= 8; $i++ ) {
			if ( $i !== 6 ) { $reserved[ 8 ][ $i ] = true; }
			if ( $i !== 6 ) { $reserved[ $i ][ 8 ] = true; }
		}
		// Bottom-left finder : col 8, rows modules-7..modules-1.
		for ( $i = $modules - 7; $i < $modules; $i++ ) { $reserved[ $i ][ 8 ] = true; }
		// Top-right finder : row 8, cols modules-8..modules-1.
		for ( $i = $modules - 8; $i < $modules; $i++ ) { $reserved[ 8 ][ $i ] = true; }
	}

	private static function reserve_version_areas( array &$reserved, int $modules ) : void {
		// Two 6x3 blocks : bottom-left (rows modules-11..modules-9, cols 0..5)
		// and top-right (cols modules-11..modules-9, rows 0..5).
		for ( $y = 0; $y < 6; $y++ ) {
			for ( $x = 0; $x < 3; $x++ ) {
				$reserved[ $modules - 11 + $x ][ $y ] = true;
				$reserved[ $y ][ $modules - 11 + $x ] = true;
			}
		}
	}

	/**
	 * Places the interleaved codeword bit stream into the matrix following
	 * the standard zigzag scan (section 7.7.3) : right-to-left column pairs,
	 * upward then downward alternating, skipping over the timing column at 6.
	 *
	 * @param array<int, int> $codewords
	 */
	private static function place_data_bits( array &$matrix, array &$reserved, array $codewords, int $modules ) : void {
		$bit_idx  = 0;
		$bit_total = count( $codewords ) * 8;
		$upward   = true;
		for ( $col = $modules - 1; $col > 0; $col -= 2 ) {
			if ( $col === 6 ) { $col--; }  // Skip vertical timing column.
			for ( $row_step = 0; $row_step < $modules; $row_step++ ) {
				$row = $upward ? ( $modules - 1 - $row_step ) : $row_step;
				for ( $side = 0; $side < 2; $side++ ) {
					$x = $col - $side;
					if ( $reserved[ $row ][ $x ] ) { continue; }
					if ( $bit_idx < $bit_total ) {
						$byte = intdiv( $bit_idx, 8 );
						$bit  = 7 - ( $bit_idx % 8 );
						$matrix[ $row ][ $x ] = (bool) ( ( $codewords[ $byte ] >> $bit ) & 1 );
						$bit_idx++;
					}
				}
			}
			$upward = ! $upward;
		}
	}

	// ---- Masking + penalty ------------------------------------------------

	/**
	 * Returns a NEW matrix with the given mask applied to every data
	 * module (reserved modules are left untouched).
	 *
	 * @param array<int, array<int, bool>> $matrix
	 * @param array<int, array<int, bool>> $reserved
	 * @return array<int, array<int, bool>>
	 */
	private static function apply_mask( array $matrix, array $reserved, int $mask ) : array {
		$modules = count( $matrix );
		for ( $y = 0; $y < $modules; $y++ ) {
			for ( $x = 0; $x < $modules; $x++ ) {
				if ( $reserved[ $y ][ $x ] ) { continue; }
				if ( self::mask_bit( $mask, $x, $y ) ) {
					$matrix[ $y ][ $x ] = ! $matrix[ $y ][ $x ];
				}
			}
		}
		return $matrix;
	}

	private static function mask_bit( int $mask, int $x, int $y ) : bool {
		switch ( $mask ) {
			case 0: return ( ( $x + $y ) % 2 === 0 );
			case 1: return ( $y % 2 === 0 );
			case 2: return ( $x % 3 === 0 );
			case 3: return ( ( $x + $y ) % 3 === 0 );
			case 4: return ( ( intdiv( $y, 2 ) + intdiv( $x, 3 ) ) % 2 === 0 );
			case 5: return ( ( ( $x * $y ) % 2 ) + ( ( $x * $y ) % 3 ) === 0 );
			case 6: return ( ( ( ( $x * $y ) % 2 ) + ( ( $x * $y ) % 3 ) ) % 2 === 0 );
			case 7: return ( ( ( ( $x + $y ) % 2 ) + ( ( $x * $y ) % 3 ) ) % 2 === 0 );
		}
		return false;
	}

	/**
	 * ISO/IEC 18004 section 7.8.3 penalty scoring. Lower = better.
	 *
	 * @param array<int, array<int, bool>> $matrix
	 */
	private static function penalty( array $matrix, int $modules ) : int {
		$score = 0;
		// Rule 1 : runs of 5+ same-colour modules in a row or column.
		for ( $i = 0; $i < $modules; $i++ ) {
			$row_run = 1; $col_run = 1;
			for ( $j = 1; $j < $modules; $j++ ) {
				if ( $matrix[ $i ][ $j ] === $matrix[ $i ][ $j - 1 ] ) {
					$row_run++;
				} else {
					if ( $row_run >= 5 ) { $score += 3 + ( $row_run - 5 ); }
					$row_run = 1;
				}
				if ( $matrix[ $j ][ $i ] === $matrix[ $j - 1 ][ $i ] ) {
					$col_run++;
				} else {
					if ( $col_run >= 5 ) { $score += 3 + ( $col_run - 5 ); }
					$col_run = 1;
				}
			}
			if ( $row_run >= 5 ) { $score += 3 + ( $row_run - 5 ); }
			if ( $col_run >= 5 ) { $score += 3 + ( $col_run - 5 ); }
		}
		// Rule 2 : 2x2 blocks of same colour.
		for ( $y = 0; $y < $modules - 1; $y++ ) {
			for ( $x = 0; $x < $modules - 1; $x++ ) {
				$c = $matrix[ $y ][ $x ];
				if ( $c === $matrix[ $y ][ $x + 1 ]
					&& $c === $matrix[ $y + 1 ][ $x ]
					&& $c === $matrix[ $y + 1 ][ $x + 1 ] ) {
					$score += 3;
				}
			}
		}
		// Rule 3 : finder-like pattern (1:1:3:1:1 with 4-module gap) in
		// any row or column.
		$patterns = [
			[ true, false, true, true, true, false, true, false, false, false, false ],
			[ false, false, false, false, true, false, true, true, true, false, true ],
		];
		for ( $y = 0; $y < $modules; $y++ ) {
			for ( $x = 0; $x <= $modules - 11; $x++ ) {
				foreach ( $patterns as $p ) {
					$hit_row = true; $hit_col = true;
					for ( $k = 0; $k < 11; $k++ ) {
						if ( $matrix[ $y ][ $x + $k ] !== $p[ $k ] ) { $hit_row = false; }
						if ( $matrix[ $x + $k ][ $y ] !== $p[ $k ] ) { $hit_col = false; }
						if ( ! $hit_row && ! $hit_col ) { break; }
					}
					if ( $hit_row ) { $score += 40; }
					if ( $hit_col ) { $score += 40; }
				}
			}
		}
		// Rule 4 : balance of dark modules. Deviation from 50% in steps of 5%.
		$dark = 0;
		for ( $y = 0; $y < $modules; $y++ ) {
			for ( $x = 0; $x < $modules; $x++ ) {
				if ( $matrix[ $y ][ $x ] ) { $dark++; }
			}
		}
		$total   = $modules * $modules;
		$percent = ( 100 * $dark ) / $total;
		$dev     = (int) floor( abs( $percent - 50 ) / 5 );
		$score  += $dev * 10;
		return $score;
	}

	// ---- Format & version info placement ---------------------------------

	private static function stamp_format_info( array &$matrix, int $mask, int $modules ) : void {
		$bits = self::FORMAT_INFO_L[ $mask ];  // 15 bits, MSB = bit 14.
		// Around top-left finder.
		for ( $i = 0; $i < 15; $i++ ) {
			$b = (bool) ( ( $bits >> $i ) & 1 );
			// Row/col mapping per section 7.9.
			if ( $i < 6 ) {
				$matrix[ $i ][ 8 ] = $b;
			} elseif ( $i === 6 ) {
				$matrix[ 7 ][ 8 ] = $b;
			} elseif ( $i === 7 ) {
				$matrix[ 8 ][ 8 ] = $b;
			} elseif ( $i === 8 ) {
				$matrix[ 8 ][ 7 ] = $b;
			} else {
				$matrix[ 8 ][ 14 - $i ] = $b;
			}
			// Duplicated around bottom-left + top-right.
			if ( $i < 8 ) {
				$matrix[ 8 ][ $modules - 1 - $i ] = $b;
			} else {
				$matrix[ $modules - 15 + $i ][ 8 ] = $b;
			}
		}
	}

	private static function stamp_version_info( array &$matrix, int $version, int $modules ) : void {
		if ( ! isset( self::VERSION_INFO_STRING[ $version ] ) ) { return; }
		$bits = self::VERSION_INFO_STRING[ $version ];  // 18 bits.
		for ( $i = 0; $i < 18; $i++ ) {
			$b = (bool) ( ( $bits >> $i ) & 1 );
			$row = intdiv( $i, 3 );
			$col = $modules - 11 + ( $i % 3 );
			$matrix[ $row ][ $col ] = $b;
			$matrix[ $col ][ $row ] = $b;
		}
	}
}
