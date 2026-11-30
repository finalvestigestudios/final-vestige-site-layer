<?php
if (!defined('ABSPATH')) exit;
get_header();
$desk=is_tax('fv_news_desk') ? get_queried_object() : null;
$older=fvn_is_older_archive();
$label=$older?'Final Vestige News Archive':($desk && isset($desk->name) ? $desk->name : 'Final Vestige News');
$terms=get_terms(['taxonomy'=>'fv_news_desk','hide_empty'=>false]);
?>
<main id="fvn-main" class="fvn-shell">
    <header class="fvn-masthead">
        <p class="fvn-kicker">FINAL VESTIGE STUDIOS / NEWSROOM</p>
        <h1><?php echo esc_html($label); ?></h1>
        <p><?php echo $older?'Earlier reporting, permanently accessible.':'The stories others overlook. The evidence that matters.'; ?></p>
        <nav aria-label="News desks" class="fvn-desks">
            <a href="<?php echo esc_url(get_post_type_archive_link('fv_news')); ?>">Latest news</a>
            <a href="<?php echo esc_url(fvn_archive_url()); ?>"<?php echo $older?' aria-current="page"':''; ?>>News archive</a>
            <?php if (!is_wp_error($terms)) foreach ($terms as $term) {
                $link=get_term_link($term);
                if (!is_wp_error($link)) {
                    echo '<a href="'.esc_url($link).'"'.($desk && $desk->term_id===$term->term_id?' aria-current="page"':'').'>'.esc_html($term->name).'</a>';
                }
            } ?>
        </nav>
    </header>
    <?php fvn_live_marker(); fvn_latest_strip(); fvn_archive_controls(); ?>
    <?php if (!$older) fvn_desk_jump_navigation(); ?>
    <div class="fvn-columns">
        <section aria-labelledby="fvn-latest">
            <div class="fvn-section-heading"><h2 id="fvn-latest"><?php echo $older?'Earlier reporting':'Latest '.fvn_rotation_hours().' hours'; ?></h2><span><?php echo $older?esc_html(['newest'=>'Newest first','oldest'=>'Oldest first','relevance'=>'Search relevance'][fvn_archive_filter_values($GLOBALS['wp_query'])['sort']]):'Newest first'; ?></span></div>
            <div class="fvn-grid">
                <?php $index=0; while (have_posts()) : the_post(); if (!fvn_public_eligible(get_the_ID())) continue; ?>
                    <article <?php post_class('fvn-card '.($index++===0 && !is_paged()?'fvn-lead':'')); ?>>
                        <?php if (has_post_thumbnail()) : ?>
                            <a class="fvn-image" href="<?php the_permalink(); ?>" tabindex="-1" aria-hidden="true"><?php the_post_thumbnail('large',['loading'=>$index===1?'eager':'lazy','decoding'=>'async']); ?></a>
                        <?php endif; ?>
                        <div class="fvn-card-copy">
                            <p class="fvn-kicker"><?php
                                $names=wp_get_post_terms(get_the_ID(),'fv_news_desk',['fields'=>'names']);
                                echo esc_html(fvn_story_type_label(get_the_ID()));
                                if (!is_wp_error($names) && $names) echo ' · '.esc_html(implode(' · ',$names));
                            ?></p>
                            <h3><a href="<?php the_permalink(); ?>"><?php the_title(); ?></a></h3>
                            <p><?php echo esc_html(wp_trim_words(get_the_excerpt(),36)); ?></p>
                            <p class="fvn-date"><time datetime="<?php echo esc_attr(get_the_date(DATE_W3C)); ?>"><?php echo esc_html(get_the_date('M j, Y')); ?></time> · <?php echo esc_html(get_the_time('g:i a T')); ?></p>
                        </div>
                    </article>
                <?php endwhile; if (!$index) : ?>
                    <p class="fvn-empty"><?php echo $older?'No earlier reports match these filters.':'No verified reports in the latest '.fvn_rotation_hours().'-hour window. Earlier reporting remains available in the archive.'; ?></p>
                <?php endif; ?>
            </div>
            <?php if (!$index&&!$older) fvn_archive_fallback(); ?>
            <?php fvn_archive_pagination(); ?>
        </section>
        <aside class="fvn-rail" aria-label="Explore Final Vestige">
            <?php echo fvn_dispatch_card(); ?>
            <div class="fvn-rail-box"><p class="fvn-kicker">THE DAILY EDITION</p><h2>Follow the evidence.</h2><p>Explore source-linked reporting and longer investigations from Final Vestige Studios.</p><a href="<?php echo esc_url(home_url('/blog/')); ?>">Read the investigations</a></div>
            <div class="fvn-rail-box"><p class="fvn-kicker">HOW WE REPORT</p><h2>Evidence before speculation.</h2><p>We distinguish established facts, developing reports and unresolved questions.</p><a href="<?php echo esc_url(home_url('/editorial-standards/')); ?>">Our editorial standards</a></div>
        </aside>
    </div>
    <?php fvn_desk_directory(); ?>
    <p class="fvn-archive-navigation"><?php echo $older?'<a href="'.esc_url(get_post_type_archive_link('fv_news')).'">Return to latest news</a>':fvn_archive_link(); ?></p>
</main>
<?php get_footer(); ?>
