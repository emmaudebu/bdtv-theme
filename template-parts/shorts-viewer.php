<?php
/**
 * The Shorts viewer, cloned by main.js when a Short is opened: one vertical
 * player over the page, swiped (phones), scrolled or stepped with the
 * arrows. Its title and buttons sit beside the picture, never on it.
 *
 * @package BDTV
 */

defined( 'ABSPATH' ) || exit;
?>
<template id="bdtv-shorts-viewer">
	<div class="shorts-viewer" role="dialog" aria-modal="true" aria-label="<?php esc_attr_e( 'Shorts', 'bdtv' ); ?>" data-sv-page="<?php echo esc_url( bdtv_shorts_url() ); ?>">
		<div class="shorts-viewer__backdrop" aria-hidden="true"></div>
		<header class="shorts-viewer__top">
			<span class="shorts-viewer__brand"><span class="shorts-viewer__logo"><?php echo bdtv_icon( 'bolt' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></span><?php esc_html_e( 'Shorts', 'bdtv' ); ?></span>
			<span class="shorts-viewer__count" data-sv-count></span>
			<button class="sv-btn shorts-viewer__close" type="button" data-sv-close aria-label="<?php esc_attr_e( 'Close', 'bdtv' ); ?>"><?php echo bdtv_icon( 'close' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></button>
		</header>
		<div class="shorts-viewer__stage">
			<div class="shorts-viewer__col">
				<div class="shorts-viewer__frame" data-sv-frame>
					<img class="shorts-viewer__poster" src="data:," alt="" data-sv-poster>
					<div data-sv-player></div>
					<?php // Invisible: takes taps and swipes, which a YouTube frame would swallow. ?>
					<button class="shorts-viewer__tap" type="button" data-sv-tap aria-label="<?php esc_attr_e( 'Play or pause', 'bdtv' ); ?>"></button>
				</div>
				<span class="shorts-viewer__progress" aria-hidden="true"><span data-sv-progress></span></span>
			</div>
			<div class="shorts-viewer__side">
				<div class="shorts-viewer__info">
					<h2 class="shorts-viewer__title" data-sv-title></h2>
					<span class="shorts-viewer__views"><?php echo bdtv_icon( 'eye' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?><span data-sv-views></span></span>
				</div>
				<div class="shorts-viewer__actions">
					<button class="sv-action" type="button" data-sv-play>
						<span class="sv-btn"><?php echo bdtv_icon( 'pause', 'sv-when-playing' ) . bdtv_icon( 'play', 'sv-when-paused' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></span>
						<span class="sv-action__label"><span class="sv-when-playing"><?php esc_html_e( 'Pause', 'bdtv' ); ?></span><span class="sv-when-paused"><?php esc_html_e( 'Play', 'bdtv' ); ?></span></span>
					</button>
					<button class="sv-action" type="button" data-sv-mute aria-pressed="false">
						<span class="sv-btn sv-btn--sound"><?php echo bdtv_icon( 'muted', 'sv-when-muted' ) . bdtv_icon( 'volume', 'sv-when-sound' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></span>
						<span class="sv-action__label"><?php esc_html_e( 'Sound', 'bdtv' ); ?></span>
					</button>
					<button class="sv-action" type="button" data-sv-share>
						<span class="sv-btn"><?php echo bdtv_icon( 'share' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></span>
						<span class="sv-action__label" data-sv-share-label><?php esc_html_e( 'Share', 'bdtv' ); ?></span>
					</button>
					<a class="sv-action" href="https://www.youtube.com/" target="_blank" rel="noopener" data-sv-youtube>
						<span class="sv-btn"><?php echo bdtv_icon( 'external' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></span>
						<span class="sv-action__label"><?php esc_html_e( 'YouTube', 'bdtv' ); ?></span>
					</a>
				</div>
			</div>
		</div>
		<nav class="shorts-viewer__nav" aria-label="<?php esc_attr_e( 'Shorts', 'bdtv' ); ?>">
			<button class="sv-btn" type="button" data-sv-prev aria-label="<?php esc_attr_e( 'Previous Short', 'bdtv' ); ?>"><?php echo bdtv_icon( 'up' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></button>
			<button class="sv-btn" type="button" data-sv-next aria-label="<?php esc_attr_e( 'Next Short', 'bdtv' ); ?>"><?php echo bdtv_icon( 'down' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></button>
		</nav>
	</div>
</template>
