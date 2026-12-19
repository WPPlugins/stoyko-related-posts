<?php
if ( ! defined( 'ABSPATH' ) ) { exit; }
class Stoyko_Related_Posts_Widget extends \Elementor\Widget_Base {
    public function get_name() { return 'stoyko_related_posts'; }
    public function get_title() { return 'Stoyko Related Posts'; }
    public function get_icon() { return 'eicon-posts-carousel'; }
    public function get_categories() { return array( 'general' ); }
    protected function render() {
        // The shared renderer escapes attributes, URLs and text and sanitizes thumbnail HTML.
        echo stoyko_related_posts_render(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in stoyko_related_posts_render; preserve validated CSS custom properties.
        if ( ! is_singular( 'post' ) && \Elementor\Plugin::$instance->editor->is_edit_mode() ) {
            echo '<p>'.esc_html(__('Related posts appear on single post pages.','stoyko-related-posts')).'</p>';
        }
    }
}
