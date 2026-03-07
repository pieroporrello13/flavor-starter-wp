<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class SLC_Page_Scraper {

    private $url;
    private $html;
    private $dom;

    public function __construct( $url ) {
        $this->url = $url;
    }

    /**
     * Scrape the target URL and return structured data.
     *
     * @return array|WP_Error
     */
    public function scrape() {
        $html = $this->fetch_html();

        if ( is_wp_error( $html ) ) {
            return $html;
        }

        $this->html = $html;
        $this->dom  = new DOMDocument();

        // Disable external entity loading to prevent XXE attacks.
        $previous = libxml_disable_entity_loader( true );
        libxml_use_internal_errors( true );
        $this->dom->loadHTML( mb_convert_encoding( $this->html, 'HTML-ENTITIES', 'UTF-8' ), LIBXML_NONET | LIBXML_NOENT );
        libxml_clear_errors();
        libxml_disable_entity_loader( $previous );

        return array(
            'html'     => $this->html,
            'dom'      => $this->dom,
            'meta'     => $this->extract_meta(),
            'headings' => $this->extract_headings(),
            'images'   => $this->extract_images(),
            'links'    => $this->extract_links(),
            'colors'   => $this->extract_colors(),
            'fonts'    => $this->extract_fonts(),
            'sections' => $this->extract_sections(),
        );
    }

    private function fetch_html() {
        $args = array(
            'timeout'    => 30,
            'user-agent' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/120.0.0.0 Safari/537.36',
            'headers'    => array(
                'Accept'          => 'text/html,application/xhtml+xml,application/xml;q=0.9,*/*;q=0.8',
                'Accept-Language' => 'en-US,en;q=0.5',
            ),
            'redirection' => 5,
            'sslverify'   => true,
        );

        $response = wp_remote_get( $this->url, $args );

        if ( is_wp_error( $response ) ) {
            return new WP_Error( 'fetch_failed', sprintf(
                __( 'Failed to fetch URL: %s', 'starter-landing-cloner' ),
                $response->get_error_message()
            ) );
        }

        $code = wp_remote_retrieve_response_code( $response );
        if ( $code < 200 || $code >= 400 ) {
            return new WP_Error( 'http_error', sprintf(
                __( 'HTTP error %d when fetching URL.', 'starter-landing-cloner' ),
                $code
            ) );
        }

        return wp_remote_retrieve_body( $response );
    }

    private function extract_meta() {
        $meta  = array();
        $xpath = new DOMXPath( $this->dom );

        // Title
        $titles = $this->dom->getElementsByTagName( 'title' );
        if ( $titles->length > 0 ) {
            $meta['title'] = trim( $titles->item( 0 )->textContent );
        }

        // Meta description
        $desc = $xpath->query( '//meta[@name="description"]/@content' );
        if ( $desc->length > 0 ) {
            $meta['description'] = $desc->item( 0 )->nodeValue;
        }

        // OG tags
        $og_tags = $xpath->query( '//meta[starts-with(@property, "og:")]' );
        foreach ( $og_tags as $tag ) {
            $property = $tag->getAttribute( 'property' );
            $content  = $tag->getAttribute( 'content' );
            $meta[ $property ] = $content;
        }

        // Favicon
        $icons = $xpath->query( '//link[@rel="icon" or @rel="shortcut icon"]/@href' );
        if ( $icons->length > 0 ) {
            $meta['favicon'] = $this->resolve_url( $icons->item( 0 )->nodeValue );
        }

        return $meta;
    }

    private function extract_headings() {
        $headings = array();
        $xpath    = new DOMXPath( $this->dom );

        for ( $i = 1; $i <= 6; $i++ ) {
            $nodes = $xpath->query( "//h{$i}" );
            foreach ( $nodes as $node ) {
                $headings[] = array(
                    'level' => $i,
                    'text'  => trim( $node->textContent ),
                );
            }
        }

        return $headings;
    }

    private function extract_images() {
        $images = array();
        $xpath  = new DOMXPath( $this->dom );

        $img_nodes = $xpath->query( '//img' );
        foreach ( $img_nodes as $img ) {
            $src = $img->getAttribute( 'src' ) ?: $img->getAttribute( 'data-src' );
            if ( empty( $src ) ) {
                continue;
            }

            $images[] = array(
                'src'    => $this->resolve_url( $src ),
                'alt'    => $img->getAttribute( 'alt' ),
                'width'  => $img->getAttribute( 'width' ),
                'height' => $img->getAttribute( 'height' ),
            );
        }

        // Background images from inline styles
        $styled = $xpath->query( '//*[contains(@style, "background")]' );
        foreach ( $styled as $node ) {
            $style = $node->getAttribute( 'style' );
            if ( preg_match( '/url\(["\']?([^"\')\s]+)["\']?\)/', $style, $m ) ) {
                $images[] = array(
                    'src'        => $this->resolve_url( $m[1] ),
                    'alt'        => '',
                    'type'       => 'background',
                );
            }
        }

        return $images;
    }

    private function extract_links() {
        $links  = array();
        $anchors = $this->dom->getElementsByTagName( 'a' );

        foreach ( $anchors as $a ) {
            $href = $a->getAttribute( 'href' );
            $text = trim( $a->textContent );
            if ( ! empty( $href ) && ! empty( $text ) ) {
                $links[] = array(
                    'href' => $href,
                    'text' => $text,
                );
            }
        }

        return $links;
    }

    private function extract_colors() {
        $colors = array();

        // Extract from inline styles
        if ( preg_match_all( '/(#[0-9a-fA-F]{3,8}|rgba?\([^)]+\)|hsla?\([^)]+\))/', $this->html, $matches ) ) {
            $found = array_count_values( $matches[0] );
            arsort( $found );
            $colors = array_slice( array_keys( $found ), 0, 10 );
        }

        return $colors;
    }

    private function extract_fonts() {
        $fonts = array();

        // From Google Fonts links
        if ( preg_match_all( '/fonts\.googleapis\.com\/css2?\?family=([^"&]+)/', $this->html, $matches ) ) {
            foreach ( $matches[1] as $family ) {
                $fonts[] = urldecode( str_replace( '+', ' ', explode( ':', $family )[0] ) );
            }
        }

        // From font-family declarations
        if ( preg_match_all( '/font-family\s*:\s*["\']?([^;"\'}\n]+)/', $this->html, $matches ) ) {
            foreach ( $matches[1] as $family ) {
                $name = trim( explode( ',', $family )[0], " \t\n\r\0\x0B\"'" );
                if ( ! in_array( strtolower( $name ), array( 'inherit', 'initial', 'sans-serif', 'serif', 'monospace', 'cursive', 'fantasy' ), true ) ) {
                    $fonts[] = $name;
                }
            }
        }

        return array_unique( $fonts );
    }

    /**
     * Extract logical page sections from the DOM.
     */
    private function extract_sections() {
        $xpath    = new DOMXPath( $this->dom );
        $sections = array();

        // Find semantic section containers
        $containers = $xpath->query( '//body//*[self::section or self::header or self::main or self::footer or self::article or self::div[contains(@class,"section") or contains(@class,"container") or contains(@class,"wrapper") or contains(@class,"hero") or contains(@class,"banner") or contains(@class,"cta") or contains(@class,"feature") or contains(@class,"testimonial") or contains(@class,"pricing") or contains(@class,"faq") or contains(@class,"footer")]]' );

        if ( $containers->length === 0 ) {
            // Fallback: grab direct children of body
            $containers = $xpath->query( '//body/*[self::div or self::section or self::header or self::main or self::footer]' );
        }

        foreach ( $containers as $index => $container ) {
            $section = $this->parse_section_node( $container, $index );
            if ( ! empty( $section['content'] ) || ! empty( $section['images'] ) ) {
                $sections[] = $section;
            }
        }

        // Deduplicate nested sections
        $sections = $this->deduplicate_sections( $sections );

        return $sections;
    }

    private function parse_section_node( $node, $index ) {
        $xpath      = new DOMXPath( $this->dom );
        $classes    = $node->getAttribute( 'class' );
        $id         = $node->getAttribute( 'id' );
        $tag        = $node->nodeName;

        // Collect section content
        $headings = array();
        $paragraphs = array();
        $images = array();
        $buttons = array();
        $lists = array();

        // Headings
        for ( $i = 1; $i <= 6; $i++ ) {
            $h_nodes = $xpath->query( ".//h{$i}", $node );
            foreach ( $h_nodes as $h ) {
                $headings[] = array(
                    'level' => $i,
                    'text'  => trim( $h->textContent ),
                );
            }
        }

        // Paragraphs
        $p_nodes = $xpath->query( './/p', $node );
        foreach ( $p_nodes as $p ) {
            $text = trim( $p->textContent );
            if ( strlen( $text ) > 5 ) {
                $paragraphs[] = $text;
            }
        }

        // Images
        $img_nodes = $xpath->query( './/img', $node );
        foreach ( $img_nodes as $img ) {
            $src = $img->getAttribute( 'src' ) ?: $img->getAttribute( 'data-src' );
            if ( ! empty( $src ) ) {
                $images[] = array(
                    'src' => $this->resolve_url( $src ),
                    'alt' => $img->getAttribute( 'alt' ),
                );
            }
        }

        // Background images
        $style = $node->getAttribute( 'style' );
        if ( preg_match( '/url\(["\']?([^"\')\s]+)["\']?\)/', $style, $m ) ) {
            $images[] = array(
                'src'  => $this->resolve_url( $m[1] ),
                'alt'  => '',
                'type' => 'background',
            );
        }

        // Buttons / CTAs
        $btn_nodes = $xpath->query( './/a[contains(@class,"btn") or contains(@class,"button") or contains(@class,"cta")] | .//button', $node );
        foreach ( $btn_nodes as $btn ) {
            $text = trim( $btn->textContent );
            $href = $btn->getAttribute( 'href' );
            if ( ! empty( $text ) ) {
                $buttons[] = array(
                    'text' => $text,
                    'href' => $href ?: '#',
                );
            }
        }

        // Lists
        $list_nodes = $xpath->query( './/ul | .//ol', $node );
        foreach ( $list_nodes as $list ) {
            $items = array();
            $li_nodes = $xpath->query( './li', $list );
            foreach ( $li_nodes as $li ) {
                $items[] = trim( $li->textContent );
            }
            if ( ! empty( $items ) ) {
                $lists[] = array(
                    'type'  => $list->nodeName,
                    'items' => $items,
                );
            }
        }

        // Determine section type
        $type = $this->detect_section_type( $classes, $id, $tag, $headings, $paragraphs, $images, $buttons, $index );

        return array(
            'type'       => $type,
            'index'      => $index,
            'classes'    => $classes,
            'id'         => $id,
            'tag'        => $tag,
            'content'    => array(
                'headings'   => $headings,
                'paragraphs' => $paragraphs,
                'buttons'    => $buttons,
                'lists'      => $lists,
            ),
            'images'     => $images,
        );
    }

    private function detect_section_type( $classes, $id, $tag, $headings, $paragraphs, $images, $buttons, $index ) {
        $text   = strtolower( $classes . ' ' . $id );
        $h_text = strtolower( implode( ' ', array_column( $headings, 'text' ) ) );

        // Explicit class/id detection
        $type_map = array(
            'hero'         => array( 'hero', 'banner', 'jumbotron', 'masthead', 'intro' ),
            'features'     => array( 'feature', 'benefit', 'service', 'capability' ),
            'testimonials' => array( 'testimonial', 'review', 'quote', 'social-proof' ),
            'pricing'      => array( 'pricing', 'price', 'plan' ),
            'faq'          => array( 'faq', 'accordion', 'question' ),
            'cta'          => array( 'cta', 'call-to-action', 'signup', 'subscribe', 'newsletter' ),
            'footer'       => array( 'footer', 'foot' ),
            'header'       => array( 'header', 'navbar', 'nav', 'navigation', 'topbar' ),
            'about'        => array( 'about', 'story', 'mission' ),
            'gallery'      => array( 'gallery', 'portfolio', 'showcase' ),
            'stats'        => array( 'stat', 'counter', 'number', 'metric' ),
            'team'         => array( 'team', 'member', 'staff', 'people' ),
            'contact'      => array( 'contact', 'form', 'get-in-touch' ),
            'logos'        => array( 'logo', 'partner', 'client', 'brand', 'trusted' ),
        );

        foreach ( $type_map as $type => $keywords ) {
            foreach ( $keywords as $keyword ) {
                if ( false !== strpos( $text, $keyword ) ) {
                    return $type;
                }
            }
        }

        // Semantic tag detection
        if ( 'header' === $tag ) {
            return 'header';
        }
        if ( 'footer' === $tag ) {
            return 'footer';
        }
        if ( 'nav' === $tag ) {
            return 'header';
        }

        // Heuristic detection
        if ( $index === 0 && ! empty( $headings ) && ! empty( $buttons ) ) {
            return 'hero';
        }

        if ( preg_match( '/faq|frequently|question/i', $h_text ) ) {
            return 'faq';
        }
        if ( preg_match( '/pricing|plan|month|year/i', $h_text ) ) {
            return 'pricing';
        }
        if ( preg_match( '/testimonial|review|what .* say/i', $h_text ) ) {
            return 'testimonials';
        }
        if ( preg_match( '/feature|what we|benefit|why choose/i', $h_text ) ) {
            return 'features';
        }

        if ( count( $images ) >= 3 && count( $paragraphs ) <= 1 ) {
            return 'gallery';
        }

        if ( ! empty( $buttons ) && count( $paragraphs ) <= 2 && count( $headings ) <= 1 ) {
            return 'cta';
        }

        return 'content';
    }

    private function deduplicate_sections( $sections ) {
        if ( count( $sections ) <= 1 ) {
            return $sections;
        }

        $result    = array();
        $seen_text = array();

        foreach ( $sections as $section ) {
            $fingerprint = md5(
                implode( '|', array_column( $section['content']['headings'] ?? array(), 'text' ) ) .
                implode( '|', $section['content']['paragraphs'] ?? array() )
            );

            if ( isset( $seen_text[ $fingerprint ] ) && $fingerprint !== md5( '' ) ) {
                continue;
            }

            $seen_text[ $fingerprint ] = true;
            $result[] = $section;
        }

        return array_values( $result );
    }

    private function resolve_url( $url ) {
        if ( empty( $url ) ) {
            return '';
        }

        if ( preg_match( '#^https?://#i', $url ) ) {
            return $url;
        }

        if ( str_starts_with( $url, '//' ) ) {
            return 'https:' . $url;
        }

        $parsed = wp_parse_url( $this->url );
        $base   = $parsed['scheme'] . '://' . $parsed['host'];

        if ( str_starts_with( $url, '/' ) ) {
            return $base . $url;
        }

        $path = isset( $parsed['path'] ) ? dirname( $parsed['path'] ) : '';
        return $base . $path . '/' . $url;
    }
}
