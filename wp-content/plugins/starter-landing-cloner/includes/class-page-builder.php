<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class SLC_Page_Builder {

    private $asset_handler;

    public function __construct( SLC_Asset_Handler $asset_handler ) {
        $this->asset_handler = $asset_handler;
    }

    /**
     * Build a WordPress page from parsed sections.
     *
     * @param string $title    Page title.
     * @param array  $sections Parsed sections.
     * @param string $source   Source URL.
     * @return array|WP_Error  { page_id, edit_url, view_url }
     */
    public function build( $title, $sections, $source = '' ) {
        $blocks = '';

        foreach ( $sections as $section ) {
            if ( empty( $section['enabled'] ) ) {
                continue;
            }
            $blocks .= $this->section_to_blocks( $section );
        }

        if ( empty( $blocks ) ) {
            return new WP_Error( 'no_content', __( 'No content generated from sections.', 'starter-landing-cloner' ) );
        }

        // Replace external images with local copies
        $blocks = $this->asset_handler->replace_urls_in_content( $blocks );

        $page_id = wp_insert_post( array(
            'post_title'   => $title ?: __( 'Cloned Landing Page', 'starter-landing-cloner' ),
            'post_content' => $blocks,
            'post_status'  => 'draft',
            'post_type'    => 'page',
            'meta_input'   => array(
                '_slc_source_url' => $source,
                '_slc_cloned_at'  => current_time( 'mysql' ),
                '_wp_page_template' => 'default',
            ),
        ) );

        if ( is_wp_error( $page_id ) ) {
            return $page_id;
        }

        return array(
            'page_id'  => $page_id,
            'edit_url' => admin_url( 'post.php?action=edit&post=' . $page_id ),
            'view_url' => get_permalink( $page_id ),
        );
    }

    /**
     * Convert a single section to Gutenberg block markup.
     */
    private function section_to_blocks( $section ) {
        $type = $section['type'] ?? 'content';

        switch ( $type ) {
            case 'hero':
                return $this->build_hero( $section );
            case 'features':
                return $this->build_features( $section );
            case 'testimonials':
                return $this->build_testimonials( $section );
            case 'pricing':
                return $this->build_pricing( $section );
            case 'faq':
                return $this->build_faq( $section );
            case 'cta':
                return $this->build_cta( $section );
            case 'gallery':
                return $this->build_gallery( $section );
            case 'stats':
                return $this->build_stats( $section );
            case 'logos':
                return $this->build_logos( $section );
            case 'footer':
                return $this->build_footer( $section );
            default:
                return $this->build_generic( $section );
        }
    }

    /* ---------------------------------------------------------------
     * Section Builders
     * ------------------------------------------------------------- */

    private function build_hero( $section ) {
        $content  = $section['content'] ?? array();
        $images   = $section['images'] ?? array();
        $headings = $content['headings'] ?? array();
        $paras    = $content['paragraphs'] ?? array();
        $buttons  = $content['buttons'] ?? array();

        $bg_image  = $this->find_image_by_category( $images, 'background' );
        $hero_img  = $this->find_image_by_category( $images, 'hero' );

        if ( ! $hero_img && ! empty( $images ) ) {
            $hero_img = $images[0];
        }

        $inner = '';

        // Main heading
        if ( ! empty( $headings ) ) {
            $inner .= $this->block_heading( $headings[0]['text'], $headings[0]['level'], 'has-text-align-center' );
        }

        // Subheading or paragraph
        if ( ! empty( $paras ) ) {
            $inner .= $this->block_paragraph( $paras[0], 'has-text-align-center has-large-font-size' );
        }

        // Buttons
        if ( ! empty( $buttons ) ) {
            $inner .= $this->block_buttons( $buttons );
        }

        // If we have a hero image and text, use two columns
        if ( $hero_img && ! $bg_image ) {
            $processed = $this->asset_handler->process_image( $hero_img['src'], $hero_img['alt'] ?? '' );
            $img_block = $this->block_image( $processed['url'], $processed['id'], $hero_img['alt'] ?? '' );

            return $this->block_group(
                $this->block_columns(
                    $this->block_column( $inner, '60%' ) .
                    $this->block_column( $img_block, '40%' )
                ),
                'full',
                'slc-hero'
            );
        }

        // Cover block with background image
        if ( $bg_image ) {
            $processed = $this->asset_handler->process_image( $bg_image['src'], '' );
            return $this->block_cover( $processed['url'], $processed['id'], $inner );
        }

        return $this->block_group( $inner, 'full', 'slc-hero' );
    }

    private function build_features( $section ) {
        $content  = $section['content'] ?? array();
        $images   = $section['images'] ?? array();
        $headings = $content['headings'] ?? array();
        $paras    = $content['paragraphs'] ?? array();

        $inner = '';

        // Section title (first heading)
        if ( ! empty( $headings ) ) {
            $inner .= $this->block_heading( $headings[0]['text'], 2, 'has-text-align-center' );
            $remaining_headings = array_slice( $headings, 1 );
        } else {
            $remaining_headings = array();
        }

        // Build feature cards as columns
        $col_count  = max( count( $remaining_headings ), count( $images ), 1 );
        $col_count  = min( $col_count, 4 ); // Max 4 columns
        $cols       = '';

        for ( $i = 0; $i < $col_count; $i++ ) {
            $card = '';

            if ( isset( $images[ $i ] ) ) {
                $processed = $this->asset_handler->process_image( $images[ $i ]['src'], $images[ $i ]['alt'] ?? '' );
                $card .= $this->block_image( $processed['url'], $processed['id'], $images[ $i ]['alt'] ?? '', 'medium' );
            }

            if ( isset( $remaining_headings[ $i ] ) ) {
                $card .= $this->block_heading( $remaining_headings[ $i ]['text'], 3 );
            }

            if ( isset( $paras[ $i ] ) ) {
                $card .= $this->block_paragraph( $paras[ $i ] );
            }

            $cols .= $this->block_column( $card );
        }

        if ( $col_count > 1 ) {
            $inner .= $this->block_columns( $cols );
        } else {
            $inner .= $cols;
        }

        return $this->block_group( $inner, 'wide', 'slc-features' );
    }

    private function build_testimonials( $section ) {
        $content  = $section['content'] ?? array();
        $images   = $section['images'] ?? array();
        $headings = $content['headings'] ?? array();
        $paras    = $content['paragraphs'] ?? array();

        $inner = '';

        // Section title
        if ( ! empty( $headings ) ) {
            $inner .= $this->block_heading( $headings[0]['text'], 2, 'has-text-align-center' );
        }

        // Each paragraph as a quote
        $cols = '';
        $quote_count = max( count( $paras ), 1 );
        $quote_count = min( $quote_count, 3 );

        for ( $i = 0; $i < $quote_count; $i++ ) {
            $card = '';

            if ( isset( $paras[ $i ] ) ) {
                $card .= $this->block_quote( $paras[ $i ] );
            }

            if ( isset( $images[ $i ] ) ) {
                $processed = $this->asset_handler->process_image( $images[ $i ]['src'], $images[ $i ]['alt'] ?? '' );
                $card .= $this->block_image( $processed['url'], $processed['id'], $images[ $i ]['alt'] ?? '', 'thumbnail' );
            }

            $cols .= $this->block_column( $card );
        }

        if ( $quote_count > 1 ) {
            $inner .= $this->block_columns( $cols );
        } else {
            $inner .= $cols;
        }

        return $this->block_group( $inner, 'wide', 'slc-testimonials' );
    }

    private function build_pricing( $section ) {
        $content  = $section['content'] ?? array();
        $headings = $content['headings'] ?? array();
        $paras    = $content['paragraphs'] ?? array();
        $buttons  = $content['buttons'] ?? array();
        $lists    = $content['lists'] ?? array();

        $inner = '';

        // Section title
        if ( ! empty( $headings ) ) {
            $inner .= $this->block_heading( $headings[0]['text'], 2, 'has-text-align-center' );
            $remaining = array_slice( $headings, 1 );
        } else {
            $remaining = array();
        }

        // Build pricing columns - one per remaining heading (plan name)
        $plan_count = max( count( $remaining ), 1 );
        $plan_count = min( $plan_count, 4 );
        $cols       = '';

        for ( $i = 0; $i < $plan_count; $i++ ) {
            $card = '';

            if ( isset( $remaining[ $i ] ) ) {
                $card .= $this->block_heading( $remaining[ $i ]['text'], 3, 'has-text-align-center' );
            }

            if ( isset( $paras[ $i ] ) ) {
                $card .= $this->block_paragraph( $paras[ $i ], 'has-text-align-center has-large-font-size' );
            }

            if ( isset( $lists[ $i ] ) ) {
                $card .= $this->block_list( $lists[ $i ]['items'] );
            }

            if ( isset( $buttons[ $i ] ) ) {
                $card .= $this->block_buttons( array( $buttons[ $i ] ) );
            }

            $cols .= $this->block_column( $card );
        }

        if ( $plan_count > 1 ) {
            $inner .= $this->block_columns( $cols );
        } else {
            $inner .= $cols;
        }

        return $this->block_group( $inner, 'wide', 'slc-pricing' );
    }

    private function build_faq( $section ) {
        $content  = $section['content'] ?? array();
        $headings = $content['headings'] ?? array();
        $paras    = $content['paragraphs'] ?? array();

        $inner = '';

        // Section title
        if ( ! empty( $headings ) ) {
            $inner .= $this->block_heading( $headings[0]['text'], 2, 'has-text-align-center' );
        }

        // Q&A pairs: alternate headings and paragraphs
        $remaining = array_slice( $headings, 1 );
        $count     = max( count( $remaining ), count( $paras ) );

        for ( $i = 0; $i < $count; $i++ ) {
            if ( isset( $remaining[ $i ] ) ) {
                $inner .= $this->block_heading( $remaining[ $i ]['text'], 4 );
            }
            if ( isset( $paras[ $i ] ) ) {
                $inner .= $this->block_paragraph( $paras[ $i ] );
            }
            if ( $i < $count - 1 ) {
                $inner .= $this->block_separator();
            }
        }

        return $this->block_group( $inner, 'wide', 'slc-faq' );
    }

    private function build_cta( $section ) {
        $content  = $section['content'] ?? array();
        $headings = $content['headings'] ?? array();
        $paras    = $content['paragraphs'] ?? array();
        $buttons  = $content['buttons'] ?? array();

        $inner = '';

        if ( ! empty( $headings ) ) {
            $inner .= $this->block_heading( $headings[0]['text'], 2, 'has-text-align-center' );
        }

        if ( ! empty( $paras ) ) {
            $inner .= $this->block_paragraph( $paras[0], 'has-text-align-center' );
        }

        if ( ! empty( $buttons ) ) {
            $inner .= $this->block_buttons( $buttons );
        }

        return $this->block_group( $inner, 'full', 'slc-cta' );
    }

    private function build_gallery( $section ) {
        $images = $section['images'] ?? array();

        $inner = '';

        $content  = $section['content'] ?? array();
        $headings = $content['headings'] ?? array();

        if ( ! empty( $headings ) ) {
            $inner .= $this->block_heading( $headings[0]['text'], 2, 'has-text-align-center' );
        }

        // Download gallery images
        $gallery_ids = array();
        foreach ( $images as $img ) {
            $processed = $this->asset_handler->process_image( $img['src'], $img['alt'] ?? '' );
            if ( $processed['id'] ) {
                $gallery_ids[] = $processed['id'];
            }
        }

        if ( ! empty( $gallery_ids ) ) {
            $inner .= $this->block_gallery( $gallery_ids );
        }

        return $this->block_group( $inner, 'wide', 'slc-gallery' );
    }

    private function build_stats( $section ) {
        $content  = $section['content'] ?? array();
        $headings = $content['headings'] ?? array();
        $paras    = $content['paragraphs'] ?? array();

        $inner = '';

        if ( ! empty( $headings ) ) {
            $inner .= $this->block_heading( $headings[0]['text'], 2, 'has-text-align-center' );
        }

        // Stats as columns
        $remaining = array_slice( $headings, 1 );
        $cols      = '';
        $count     = max( count( $remaining ), count( $paras ) );
        $count     = min( $count, 4 );

        for ( $i = 0; $i < $count; $i++ ) {
            $card = '';
            if ( isset( $remaining[ $i ] ) ) {
                $card .= $this->block_heading( $remaining[ $i ]['text'], 2, 'has-text-align-center' );
            }
            if ( isset( $paras[ $i ] ) ) {
                $card .= $this->block_paragraph( $paras[ $i ], 'has-text-align-center' );
            }
            $cols .= $this->block_column( $card );
        }

        if ( $count > 1 ) {
            $inner .= $this->block_columns( $cols );
        } else {
            $inner .= $cols;
        }

        return $this->block_group( $inner, 'wide', 'slc-stats' );
    }

    private function build_logos( $section ) {
        $images = $section['images'] ?? array();
        $content  = $section['content'] ?? array();
        $headings = $content['headings'] ?? array();

        $inner = '';

        if ( ! empty( $headings ) ) {
            $inner .= $this->block_heading( $headings[0]['text'], 3, 'has-text-align-center' );
        }

        $cols = '';
        $count = min( count( $images ), 6 );

        for ( $i = 0; $i < $count; $i++ ) {
            $processed = $this->asset_handler->process_image( $images[ $i ]['src'], $images[ $i ]['alt'] ?? '' );
            $cols .= $this->block_column(
                $this->block_image( $processed['url'], $processed['id'], $images[ $i ]['alt'] ?? '', 'thumbnail' )
            );
        }

        if ( $count > 0 ) {
            $inner .= $this->block_columns( $cols );
        }

        return $this->block_group( $inner, 'wide', 'slc-logos' );
    }

    private function build_footer( $section ) {
        $content  = $section['content'] ?? array();
        $paras    = $content['paragraphs'] ?? array();

        $inner = $this->block_separator();

        foreach ( $paras as $p ) {
            $inner .= $this->block_paragraph( $p, 'has-text-align-center has-small-font-size' );
        }

        return $this->block_group( $inner, 'full', 'slc-footer' );
    }

    private function build_generic( $section ) {
        $content  = $section['content'] ?? array();
        $images   = $section['images'] ?? array();
        $headings = $content['headings'] ?? array();
        $paras    = $content['paragraphs'] ?? array();
        $buttons  = $content['buttons'] ?? array();
        $lists    = $content['lists'] ?? array();

        $inner = '';

        foreach ( $headings as $h ) {
            $inner .= $this->block_heading( $h['text'], $h['level'] );
        }

        foreach ( $paras as $p ) {
            $inner .= $this->block_paragraph( $p );
        }

        foreach ( $lists as $list ) {
            $inner .= $this->block_list( $list['items'] );
        }

        if ( ! empty( $images ) ) {
            foreach ( array_slice( $images, 0, 4 ) as $img ) {
                $processed = $this->asset_handler->process_image( $img['src'], $img['alt'] ?? '' );
                $inner .= $this->block_image( $processed['url'], $processed['id'], $img['alt'] ?? '' );
            }
        }

        if ( ! empty( $buttons ) ) {
            $inner .= $this->block_buttons( $buttons );
        }

        return $this->block_group( $inner, 'wide' );
    }

    /* ---------------------------------------------------------------
     * Gutenberg Block Helpers
     * ------------------------------------------------------------- */

    private function block_heading( $text, $level = 2, $class = '' ) {
        $text  = esc_html( $text );
        $level = (int) $level;
        $attrs = array( 'level' => $level );
        if ( $class ) {
            $attrs['className'] = $class;
        }
        $json  = wp_json_encode( $attrs );
        $align = '';
        if ( strpos( $class, 'has-text-align-center' ) !== false ) {
            $align = ' class="has-text-align-center"';
        }
        return "<!-- wp:heading {$json} -->\n<h{$level}{$align}>{$text}</h{$level}>\n<!-- /wp:heading -->\n\n";
    }

    private function block_paragraph( $text, $class = '' ) {
        $text = esc_html( $text );
        $attrs = array();
        if ( $class ) {
            $attrs['className'] = $class;
        }
        $json = ! empty( $attrs ) ? ' ' . wp_json_encode( $attrs ) : '';
        $cls  = $class ? " class=\"{$class}\"" : '';
        return "<!-- wp:paragraph{$json} -->\n<p{$cls}>{$text}</p>\n<!-- /wp:paragraph -->\n\n";
    }

    private function block_image( $url, $id = 0, $alt = '', $size = 'large' ) {
        $url  = esc_url( $url );
        $alt  = esc_attr( $alt );
        $attrs = array( 'sizeSlug' => $size );
        if ( $id ) {
            $attrs['id'] = $id;
        }
        $json = wp_json_encode( $attrs );
        $cls  = $id ? ' class="wp-image-' . $id . '"' : '';
        return "<!-- wp:image {$json} -->\n<figure class=\"wp-block-image size-{$size}\"><img src=\"{$url}\" alt=\"{$alt}\"{$cls}/></figure>\n<!-- /wp:image -->\n\n";
    }

    private function block_cover( $url, $id = 0, $inner = '' ) {
        $url  = esc_url( $url );
        $attrs = array(
            'url'            => $url,
            'dimRatio'       => 50,
            'align'          => 'full',
            'style'          => array( 'spacing' => array( 'padding' => array( 'top' => '8rem', 'bottom' => '8rem' ) ) ),
        );
        if ( $id ) {
            $attrs['id'] = $id;
        }
        $json = wp_json_encode( $attrs );
        return "<!-- wp:cover {$json} -->\n<div class=\"wp-block-cover alignfull\"><span aria-hidden=\"true\" class=\"wp-block-cover__background has-background-dim\"></span><img class=\"wp-block-cover__image-background\" alt=\"\" src=\"{$url}\"/><div class=\"wp-block-cover__inner-container\">\n{$inner}</div></div>\n<!-- /wp:cover -->\n\n";
    }

    private function block_columns( $inner ) {
        return "<!-- wp:columns -->\n<div class=\"wp-block-columns\">\n{$inner}</div>\n<!-- /wp:columns -->\n\n";
    }

    private function block_column( $inner, $width = '' ) {
        $attrs = array();
        if ( $width ) {
            $attrs['width'] = $width;
        }
        $json  = ! empty( $attrs ) ? ' ' . wp_json_encode( $attrs ) : '';
        $style = $width ? " style=\"flex-basis:{$width}\"" : '';
        return "<!-- wp:column{$json} -->\n<div class=\"wp-block-column\"{$style}>\n{$inner}</div>\n<!-- /wp:column -->\n\n";
    }

    private function block_group( $inner, $align = 'wide', $class = '' ) {
        $attrs = array( 'align' => $align );
        if ( $class ) {
            $attrs['className'] = $class;
        }
        $attrs['style'] = array( 'spacing' => array( 'padding' => array( 'top' => '4rem', 'bottom' => '4rem' ) ) );
        $json = wp_json_encode( $attrs );
        $cls  = 'wp-block-group align' . $align;
        if ( $class ) {
            $cls .= ' ' . $class;
        }
        return "<!-- wp:group {$json} -->\n<div class=\"{$cls}\" style=\"padding-top:4rem;padding-bottom:4rem\">\n{$inner}</div>\n<!-- /wp:group -->\n\n";
    }

    private function block_buttons( $buttons ) {
        $inner = '';
        foreach ( $buttons as $btn ) {
            $text = esc_html( $btn['text'] ?? 'Learn More' );
            $href = esc_url( $btn['href'] ?? '#' );
            $inner .= "<!-- wp:button -->\n<div class=\"wp-block-button\"><a class=\"wp-block-button__link wp-element-button\" href=\"{$href}\">{$text}</a></div>\n<!-- /wp:button -->\n\n";
        }
        return "<!-- wp:buttons {\"layout\":{\"type\":\"flex\",\"justifyContent\":\"center\"}} -->\n<div class=\"wp-block-buttons\">\n{$inner}</div>\n<!-- /wp:buttons -->\n\n";
    }

    private function block_quote( $text ) {
        $text = esc_html( $text );
        return "<!-- wp:quote -->\n<blockquote class=\"wp-block-quote\"><p>{$text}</p></blockquote>\n<!-- /wp:quote -->\n\n";
    }

    private function block_list( $items ) {
        $inner = '';
        foreach ( $items as $item ) {
            $inner .= '<li>' . esc_html( $item ) . '</li>';
        }
        return "<!-- wp:list -->\n<ul class=\"wp-block-list\">{$inner}</ul>\n<!-- /wp:list -->\n\n";
    }

    private function block_separator() {
        return "<!-- wp:separator -->\n<hr class=\"wp-block-separator has-alpha-channel-opacity\"/>\n<!-- /wp:separator -->\n\n";
    }

    private function block_spacer( $height = '40px' ) {
        return "<!-- wp:spacer {\"height\":\"{$height}\"} -->\n<div style=\"height:{$height}\" aria-hidden=\"true\" class=\"wp-block-spacer\"></div>\n<!-- /wp:spacer -->\n\n";
    }

    private function block_gallery( $ids ) {
        $attrs = array( 'columns' => min( count( $ids ), 4 ), 'linkTo' => 'none' );
        $json  = wp_json_encode( $attrs );
        $inner = '';
        foreach ( $ids as $id ) {
            $url = wp_get_attachment_url( $id );
            if ( $url ) {
                $inner .= "<!-- wp:image {\"id\":{$id},\"sizeSlug\":\"large\"} -->\n<figure class=\"wp-block-image size-large\"><img src=\"" . esc_url( $url ) . "\" alt=\"\" class=\"wp-image-{$id}\"/></figure>\n<!-- /wp:image -->\n\n";
            }
        }
        return "<!-- wp:gallery {$json} -->\n<figure class=\"wp-block-gallery has-nested-images columns-" . min( count( $ids ), 4 ) . "\">\n{$inner}</figure>\n<!-- /wp:gallery -->\n\n";
    }

    private function find_image_by_category( $images, $category ) {
        foreach ( $images as $img ) {
            if ( ( $img['category'] ?? '' ) === $category ) {
                return $img;
            }
        }
        return null;
    }
}
