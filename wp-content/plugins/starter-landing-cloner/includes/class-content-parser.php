<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class SLC_Content_Parser {

    private $raw_data;
    private $source_url;

    public function __construct( $raw_data, $source_url ) {
        $this->raw_data   = $raw_data;
        $this->source_url = $source_url;
    }

    /**
     * Parse raw scraper data into structured sections ready for the builder.
     *
     * @return array
     */
    public function parse() {
        $sections = $this->raw_data['sections'] ?? array();

        if ( empty( $sections ) ) {
            $sections = $this->build_sections_from_content();
        }

        $parsed = array();

        foreach ( $sections as $index => $section ) {
            $parsed_section = $this->normalize_section( $section, $index );
            if ( $parsed_section ) {
                $parsed[] = $parsed_section;
            }
        }

        // Filter out empty or navigation-only sections
        $parsed = array_filter( $parsed, function ( $s ) {
            return ! in_array( $s['type'], array( 'header', 'nav' ), true )
                || ! empty( $s['content']['headings'] );
        } );

        return array_values( $parsed );
    }

    /**
     * Fallback: build sections from headings and content when scraper returns none.
     */
    private function build_sections_from_content() {
        $sections = array();
        $headings = $this->raw_data['headings'] ?? array();
        $images   = $this->raw_data['images'] ?? array();

        if ( empty( $headings ) ) {
            return array(
                array(
                    'type'    => 'content',
                    'index'   => 0,
                    'content' => array(
                        'headings'   => array(),
                        'paragraphs' => array( $this->raw_data['meta']['description'] ?? '' ),
                        'buttons'    => array(),
                        'lists'      => array(),
                    ),
                    'images'  => array_slice( $images, 0, 5 ),
                ),
            );
        }

        // Group content around headings
        foreach ( $headings as $i => $heading ) {
            $section_images = array();
            $per_section    = max( 1, intdiv( count( $images ), count( $headings ) ) );
            $offset         = $i * $per_section;
            $section_images = array_slice( $images, $offset, $per_section );

            $type = 'content';
            if ( $i === 0 && $heading['level'] <= 2 ) {
                $type = 'hero';
            }

            $sections[] = array(
                'type'    => $type,
                'index'   => $i,
                'content' => array(
                    'headings'   => array( $heading ),
                    'paragraphs' => array(),
                    'buttons'    => array(),
                    'lists'      => array(),
                ),
                'images'  => $section_images,
            );
        }

        return $sections;
    }

    private function normalize_section( $section, $index ) {
        $type = $section['type'] ?? 'content';

        $content = array(
            'headings'   => $this->sanitize_headings( $section['content']['headings'] ?? array() ),
            'paragraphs' => $this->sanitize_paragraphs( $section['content']['paragraphs'] ?? array() ),
            'buttons'    => $this->sanitize_buttons( $section['content']['buttons'] ?? array() ),
            'lists'      => $section['content']['lists'] ?? array(),
        );

        $images = $this->categorize_images( $section['images'] ?? array(), $type );

        // Identify layout pattern
        $layout = $this->detect_layout( $content, $images, $type );

        return array(
            'type'     => $type,
            'index'    => $index,
            'enabled'  => true,
            'label'    => $this->get_section_label( $type ),
            'icon'     => $this->get_section_icon( $type ),
            'layout'   => $layout,
            'content'  => $content,
            'images'   => $images,
        );
    }

    private function sanitize_headings( $headings ) {
        return array_map( function ( $h ) {
            return array(
                'level' => max( 1, min( 6, (int) ( $h['level'] ?? 2 ) ) ),
                'text'  => wp_strip_all_tags( $h['text'] ?? '' ),
            );
        }, $headings );
    }

    private function sanitize_paragraphs( $paragraphs ) {
        return array_filter( array_map( function ( $p ) {
            $text = wp_strip_all_tags( $p );
            return strlen( $text ) > 5 ? $text : '';
        }, $paragraphs ) );
    }

    private function sanitize_buttons( $buttons ) {
        return array_map( function ( $btn ) {
            return array(
                'text' => sanitize_text_field( $btn['text'] ?? 'Learn More' ),
                'href' => esc_url( $btn['href'] ?? '#' ),
            );
        }, $buttons );
    }

    private function categorize_images( $images, $section_type ) {
        $categorized = array();

        foreach ( $images as $i => $img ) {
            $src = $img['src'] ?? '';
            if ( empty( $src ) ) {
                continue;
            }

            // Determine image category
            $category = 'general';
            $img_type = $img['type'] ?? '';

            if ( $img_type === 'background' ) {
                $category = 'background';
            } elseif ( $section_type === 'hero' && $i === 0 ) {
                $category = 'hero';
            } elseif ( preg_match( '/icon|logo|svg/i', $src ) ) {
                $category = 'icon';
            } elseif ( $section_type === 'gallery' ) {
                $category = 'gallery';
            }

            $categorized[] = array(
                'src'      => $src,
                'alt'      => $img['alt'] ?? '',
                'category' => $category,
            );
        }

        return $categorized;
    }

    private function detect_layout( $content, $images, $type ) {
        $heading_count = count( $content['headings'] );
        $para_count    = count( $content['paragraphs'] );
        $image_count   = count( $images );
        $button_count  = count( $content['buttons'] );

        switch ( $type ) {
            case 'hero':
                if ( $image_count > 0 ) {
                    return 'two-column';
                }
                return 'full-width';

            case 'features':
                return 'grid';

            case 'testimonials':
                return 'grid';

            case 'pricing':
                return 'grid';

            case 'cta':
                return 'centered';

            case 'gallery':
                return 'grid';

            case 'stats':
                return 'grid';

            case 'faq':
                return 'stacked';

            default:
                if ( $image_count > 0 && $para_count > 0 ) {
                    return 'two-column';
                }
                return 'stacked';
        }
    }

    private function get_section_label( $type ) {
        $labels = array(
            'hero'         => __( 'Hero Section', 'starter-landing-cloner' ),
            'features'     => __( 'Features', 'starter-landing-cloner' ),
            'testimonials' => __( 'Testimonials', 'starter-landing-cloner' ),
            'pricing'      => __( 'Pricing', 'starter-landing-cloner' ),
            'faq'          => __( 'FAQ', 'starter-landing-cloner' ),
            'cta'          => __( 'Call to Action', 'starter-landing-cloner' ),
            'footer'       => __( 'Footer', 'starter-landing-cloner' ),
            'header'       => __( 'Header', 'starter-landing-cloner' ),
            'about'        => __( 'About', 'starter-landing-cloner' ),
            'gallery'      => __( 'Gallery', 'starter-landing-cloner' ),
            'stats'        => __( 'Statistics', 'starter-landing-cloner' ),
            'team'         => __( 'Team', 'starter-landing-cloner' ),
            'contact'      => __( 'Contact', 'starter-landing-cloner' ),
            'logos'        => __( 'Logo Cloud', 'starter-landing-cloner' ),
            'content'      => __( 'Content', 'starter-landing-cloner' ),
        );

        return $labels[ $type ] ?? ucfirst( $type );
    }

    private function get_section_icon( $type ) {
        $icons = array(
            'hero'         => 'format-image',
            'features'     => 'grid-view',
            'testimonials' => 'format-quote',
            'pricing'      => 'tag',
            'faq'          => 'editor-help',
            'cta'          => 'megaphone',
            'footer'       => 'arrow-down',
            'header'       => 'arrow-up',
            'about'        => 'info',
            'gallery'      => 'format-gallery',
            'stats'        => 'chart-bar',
            'team'         => 'groups',
            'contact'      => 'email',
            'logos'        => 'businessman',
            'content'      => 'text',
        );

        return $icons[ $type ] ?? 'editor-table';
    }
}
