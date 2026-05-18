<?php
/**
 * Plugin Name: SmokyVerse Listings Widget
 * Description: Adds a shortcode widget that renders SmokyVerse listings with light scraping + fallback data.
 * Version: 0.1.0
 * Author: SmokyVerse
 */

if (!defined('ABSPATH')) {
    exit;
}

if (!class_exists('SmokyVerse_Listings_Widget')) {
    class SmokyVerse_Listings_Widget
    {
        /**
         * Public source URL for temporary scraping.
         *
         * Future Directorist integration should replace this scrape flow.
         */
        const SOURCE_URL = 'https://business.smokyfans.com/';

        /**
         * Transient cache key used to store parsed listings.
         */
        const CACHE_KEY = 'smokyverse_listings_cache_v1';

        /**
         * Cache duration set to 15 minutes.
         */
        const CACHE_TTL = 15 * MINUTE_IN_SECONDS;

        public static function init()
        {
            add_shortcode('smokyverse_listings_widget', array(__CLASS__, 'render_shortcode'));
            add_action('wp_enqueue_scripts', array(__CLASS__, 'enqueue_assets'));
        }

        public static function enqueue_assets()
        {
            wp_register_style(
                'smokyverse-listings-widget',
                plugins_url('assets/smokyverse-listings-widget.css', __FILE__),
                array(),
                '0.1.0'
            );
        }

        /**
         * Shortcode renderer for [smokyverse_listings_widget].
         */
        public static function render_shortcode()
        {
            wp_enqueue_style('smokyverse-listings-widget');

            $categories = array('All', 'Attractions', 'Cabins', 'Dining', 'Services', 'Weddings', 'Religious', 'Outdoor');
            $active_category = isset($_GET['smokyverse_category']) ? sanitize_text_field(wp_unslash($_GET['smokyverse_category'])) : 'All';

            if (!in_array($active_category, $categories, true)) {
                $active_category = 'All';
            }

            $listings = self::get_listings();

            if ('All' !== $active_category) {
                $listings = array_filter(
                    $listings,
                    function ($listing) use ($active_category) {
                        return isset($listing['category']) && $listing['category'] === $active_category;
                    }
                );
            }

            ob_start();
            ?>
            <div class="smokyverse-listings-widget">
                <div class="smokyverse-widget-shell">
                    <h2 class="smokyverse-widget-title"><?php echo esc_html('SmokyVerse Listings'); ?></h2>

                    <div class="smokyverse-widget-filters" aria-label="<?php echo esc_attr('Filter by category'); ?>">
                        <?php foreach ($categories as $category) : ?>
                            <?php $url = add_query_arg('smokyverse_category', rawurlencode($category)); ?>
                            <a
                                class="smokyverse-filter-pill <?php echo esc_attr($active_category === $category ? 'is-active' : ''); ?>"
                                href="<?php echo esc_url($url); ?>"
                            >
                                <?php echo esc_html($category); ?>
                            </a>
                        <?php endforeach; ?>
                    </div>

                    <div class="smokyverse-listings-grid">
                        <?php if (empty($listings)) : ?>
                            <p class="smokyverse-empty-state"><?php echo esc_html('No listings found for this category yet.'); ?></p>
                        <?php else : ?>
                            <?php foreach ($listings as $listing) : ?>
                                <article class="smokyverse-listing-card">
                                    <div>
                                        <h3><?php echo esc_html($listing['title']); ?></h3>
                                        <p class="smokyverse-listing-category"><?php echo esc_html($listing['category']); ?></p>
                                        <p><?php echo esc_html($listing['description']); ?></p>
                                    </div>
                                    <a class="smokyverse-visit-btn" href="<?php echo esc_url($listing['url']); ?>" target="_blank" rel="noopener noreferrer">
                                        <?php echo esc_html('Visit Website'); ?>
                                    </a>
                                </article>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
            <?php
            return ob_get_clean();
        }

        /**
         * Returns listing data from transient cache or scraper fallback sequence.
         */
        private static function get_listings()
        {
            // 15-minute transient cache handling starts here.
            $cached = get_transient(self::CACHE_KEY);
            if (is_array($cached) && !empty($cached)) {
                return $cached;
            }

            $listings = self::scrape_public_listings();
            if (empty($listings)) {
                // Fallback data lives here to guarantee stable widget rendering.
                $listings = self::get_fallback_listings();
            }

            set_transient(self::CACHE_KEY, $listings, self::CACHE_TTL);

            return $listings;
        }

        /**
         * Conservative HTML scraper using DOMDocument/DOMXPath.
         *
         * This is intentionally defensive because final Directorist markup is unknown.
         */
        private static function scrape_public_listings()
        {
            $response = wp_remote_get(
                self::SOURCE_URL,
                array(
                    'timeout' => 12,
                    'redirection' => 3,
                    'user-agent' => 'SmokyVerseListingsWidget/0.1 (+WordPress)'
                )
            );

            if (is_wp_error($response)) {
                return array();
            }

            $code = (int) wp_remote_retrieve_response_code($response);
            $body = wp_remote_retrieve_body($response);
            if (200 !== $code || empty($body)) {
                return array();
            }

            libxml_use_internal_errors(true);
            $dom = new DOMDocument();
            $loaded = $dom->loadHTML($body);
            libxml_clear_errors();

            if (!$loaded) {
                return array();
            }

            $xpath = new DOMXPath($dom);

            $nodes = $xpath->query("//article | //div[contains(@class, 'listing')] | //li[contains(@class, 'listing')]");
            if (!$nodes || 0 === $nodes->length) {
                return array();
            }

            $results = array();
            foreach ($nodes as $node) {
                if (count($results) >= 24) {
                    break;
                }

                $title = self::extract_first_text($xpath, $node, ".//h2|.//h3|.//*[contains(@class, 'title')]");
                if (empty($title)) {
                    continue;
                }

                $url = self::extract_first_attr($xpath, $node, ".//a[@href]", 'href');
                $category = self::extract_first_text($xpath, $node, ".//*[contains(@class, 'category')] | .//*[contains(@class, 'tag')]");
                $description = self::extract_first_text($xpath, $node, ".//p | .//*[contains(@class, 'description')]");

                $normalized_category = self::normalize_category($category);
                $results[] = array(
                    'title' => wp_strip_all_tags($title),
                    'url' => !empty($url) ? esc_url_raw($url) : self::SOURCE_URL,
                    'category' => $normalized_category,
                    'description' => !empty($description) ? wp_strip_all_tags($description) : 'Explore this SmokyVerse listing.',
                );
            }

            return $results;
        }

        private static function extract_first_text($xpath, $context, $query)
        {
            $nodes = $xpath->query($query, $context);
            if (!$nodes || 0 === $nodes->length) {
                return '';
            }

            return trim((string) $nodes->item(0)->textContent);
        }

        private static function extract_first_attr($xpath, $context, $query, $attr)
        {
            $nodes = $xpath->query($query, $context);
            if (!$nodes || 0 === $nodes->length) {
                return '';
            }

            $node = $nodes->item(0);
            if (!$node || !$node->attributes || !$node->attributes->getNamedItem($attr)) {
                return '';
            }

            return trim((string) $node->attributes->getNamedItem($attr)->nodeValue);
        }

        private static function normalize_category($category)
        {
            $allowed = array('Attractions', 'Cabins', 'Dining', 'Services', 'Weddings', 'Religious', 'Outdoor');
            $clean = ucwords(strtolower(trim((string) $category)));
            return in_array($clean, $allowed, true) ? $clean : 'Services';
        }

        /**
         * Static fallback set matching verified preview listings.
         */
        private static function get_fallback_listings()
        {
            return array(
                array('title' => 'Tennessee Bible Museum', 'url' => 'https://tnbiblemuseum.com/', 'category' => 'Religious', 'description' => 'A faith-focused attraction preserving biblical history and artifacts.'),
                array('title' => 'Pigeon Forge Snow', 'url' => 'https://pigeonforgesnow.com/', 'category' => 'Attractions', 'description' => 'Indoor snow tubing attraction open year-round in Pigeon Forge.'),
                array('title' => 'Preachers Smokehouse', 'url' => 'https://preacherssmokehouse.com/', 'category' => 'Dining', 'description' => 'Smoky Mountain barbecue with hearty smoked favorites.'),
                array('title' => 'Rocky Top Mountain Coaster', 'url' => 'https://www.rockytopcoaster.com/', 'category' => 'Outdoor', 'description' => 'Downhill mountain coaster adventure for all ages.'),
                array('title' => 'Sevier Lash Envy', 'url' => 'https://www.facebook.com/sevierlashenvy/', 'category' => 'Services', 'description' => 'Beauty and lash studio service provider in Sevier County.'),
                array('title' => 'Appalachian Septic and Pumping – ASAP', 'url' => 'https://www.facebook.com/appalachiansepticandpumping/', 'category' => 'Services', 'description' => 'Trusted local septic and pumping support services.'),
                array('title' => 'Bear Mountain Weddings', 'url' => 'https://www.bearmountainweddings.com/', 'category' => 'Weddings', 'description' => 'Smoky Mountain wedding venue and planning services.'),
                array('title' => 'Right Angle Technology', 'url' => 'https://rightangletechnology.com/', 'category' => 'Services', 'description' => 'Technology solutions and support for local businesses.'),
                array('title' => 'Summit Cabin Retreats', 'url' => self::SOURCE_URL, 'category' => 'Cabins', 'description' => 'Featured Smokies cabins and group-friendly stays.'),
            );
        }
    }

    SmokyVerse_Listings_Widget::init();
}
