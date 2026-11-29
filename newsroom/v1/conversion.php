<?php
if (!defined('ABSPATH')) exit;

function fvn_conversion_enabled() {
    return defined('FV_NEWS_CONVERSION_ENABLED')&&FV_NEWS_CONVERSION_ENABLED===true;
}
// Existing consent/confirmation flow remains entirely on the Dispatch page.
// No new forms, trackers, cookies, mailing list, commercial offers or send action.
function fvn_dispatch_card() {
    if (!fvn_conversion_enabled()) return '';
    return '<aside class="fvn-dispatch" aria-label="The Dispatch"><p class="fvn-kicker">FROM FINAL VESTIGE STUDIOS</p><h2>Follow the evidence.</h2><p>Get new Final Vestige investigations and the records behind them by email.</p><a class="fvn-dispatch-link" href="'.esc_url(home_url('/dispatch/')).'">Explore The Dispatch</a><p class="fvn-dispatch-note">Free to join. Unsubscribe anytime.</p></aside>';
}
function fvn_article_dispatch($content) {
    if (!is_singular('fv_news')||!in_the_loop()||!is_main_query()||!fvn_public_eligible(get_the_ID())) return $content;
    return $content.fvn_dispatch_card();
}
add_filter('the_content','fvn_article_dispatch',30);
