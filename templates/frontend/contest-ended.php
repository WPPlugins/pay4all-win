<?php
if ( ! defined( 'ABSPATH' ) ) { exit; }

/** @var int $id */
/** @var string $lang */
/** @var string $title */
/** @var string $description */
/** @var bool $show */
/** @var array<int,array{firstname:string,lastname:string}> $winners */
?>
<section class="pay4all-win-panel pay4all-win-panel--ended">
	<?php if ( $title !== '' ) : ?>
		<h2><?php echo esc_html( $title ); ?></h2>
	<?php endif; ?>

	<?php if ( trim( $description ) !== '' ) : ?>
		<div class="pay4all-win-desc"><?php echo \Pay4All\Win\Domain\Contest::description_html( $description ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- kses runs inside description_html(). ?></div>
	<?php endif; ?>

	<p class="pay4all-win-status-line">
		<?php esc_html_e( 'This contest is now closed.', 'pay4all-win' ); ?>
	</p>

	<?php if ( $show && ! empty( $winners ) ) : ?>
		<h3><?php esc_html_e( 'Winners', 'pay4all-win' ); ?></h3>
		<ul class="pay4all-win-winners">
			<?php foreach ( $winners as $p4all_win_w ) :
				$p4all_win_first = (string) $p4all_win_w['firstname'];
				$p4all_win_last  = (string) $p4all_win_w['lastname'];
				$p4all_win_init  = $p4all_win_last !== '' ? mb_substr( $p4all_win_last, 0, 1 ) . '.' : '';
				$p4all_win_display = trim( $p4all_win_first . ' ' . $p4all_win_init );
			?>
				<li><?php echo esc_html( $p4all_win_display ); ?></li>
			<?php endforeach; ?>
		</ul>
	<?php endif; ?>
</section>
