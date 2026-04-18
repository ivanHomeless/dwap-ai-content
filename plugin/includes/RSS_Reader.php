<?php

namespace DWAP;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Handles fetching and parsing RSS feeds for content ideas.
 */
class RSS_Reader {

    /**
     * Fetch the next available topic from an RSS feed.
     * 
     * @param string $url RSS feed URL.
     * @return array|null {guid: string, topic: string, description: string} or null if no new items.
     */
    public static function get_next_topic( string $url ): ?array {
        if ( empty( $url ) ) {
            return null;
        }

        require_once ABSPATH . WPINC . '/feed.php';

        // Fetch feed with a short cache lifetime.
        add_filter( 'wp_feed_cache_transient_lifetime', fn() => 600 );
        $feed = fetch_feed( $url );
        remove_all_filters( 'wp_feed_cache_transient_lifetime' );

        if ( is_wp_error( $feed ) ) {
            error_log( '[DWAP] RSS Fetch Error: ' . $feed->get_error_message() );
            return null;
        }

        $items = $feed->get_items( 0, 20 );
        if ( empty( $items ) ) {
            return null;
        }

        global $wpdb;
        
        foreach ( $items as $item ) {
            $guid = $item->get_id();
            
            // Check if GUID exists in history.
            $exists = $wpdb->get_var( $wpdb->prepare( "SELECT 1 FROM {$wpdb->prefix}dwap_rss_history WHERE guid = %s", $guid ) );
            
            if ( $exists ) {
                continue;
            }

            return array(
                'guid'        => $guid,
                'topic'       => $item->get_title(),
                'link'        => $item->get_permalink(),
                'description' => wp_strip_all_tags( $item->get_description() ),
            );
        }

        return null;
    }

    /**
     * Mark a GUID as published to avoid duplicates.
     */
    public static function mark_as_published( string $guid ): void {
        global $wpdb;
        $wpdb->insert( $wpdb->prefix . 'dwap_rss_history', array( 'guid' => $guid ) );
    }
}
