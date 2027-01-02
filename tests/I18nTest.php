<?php

use PHPUnit\Framework\TestCase;

/**
 * Textes français (includes/i18n.php). includes/saito-hub/ est exclu : ses
 * textes sont traduits et testés dans le dépôt saito-hub.
 */
final class I18nTest extends TestCase {

    protected function tearDown(): void {
        unset( $GLOBALS['saito_faq_test_locale'] );
    }

    public function test_every_string_has_a_french_translation() {
        $dictionary = saito_faq_dictionary_fr();
        $strings    = $this->strings();
        $this->assertGreaterThan( 50, count( $strings ) );
        $this->assertSame( array(), array_values( array_diff( $strings, array_keys( $dictionary ) ) ), 'Textes sans traduction' );
        $this->assertSame( array(), array_values( array_diff( array_keys( $dictionary ), $strings ) ), 'Traductions inutilisées' );
    }

    public function test_translations_keep_the_placeholders() {
        foreach ( saito_faq_dictionary_fr() as $english => $french ) {
            $this->assertSame( $this->placeholders( $english ), $this->placeholders( $french ), $english );
        }
    }

    public function test_translates_only_in_french_and_only_this_plugin() {
        foreach ( array( 'en_US', 'de_DE' ) as $locale ) {
            $GLOBALS['saito_faq_test_locale'] = $locale;
            $this->assertSame( 'Edit', saito_faq_translate( 'Edit', 'Edit', 'saito-faq' ) );
        }
        foreach ( array( 'fr_FR', 'fr_CA' ) as $locale ) {
            $GLOBALS['saito_faq_test_locale'] = $locale;
            $this->assertSame( 'Modifier', saito_faq_translate( 'Edit', 'Edit', 'saito-faq' ) );
        }
        $this->assertSame( 'Edit', saito_faq_translate( 'Edit', 'Edit', 'autre-domaine' ) );
        $this->assertSame( 'Changer', saito_faq_translate( 'Changer', 'Edit', 'saito-faq' ) );
    }

    public function test_translates_plurals() {
        $GLOBALS['saito_faq_test_locale'] = 'fr_FR';

        $single = '%d destination skipped (insufficient permissions).';
        $plural = '%d destinations skipped (insufficient permissions).';
        // En français, 0 est au singulier, alors que WordPress renvoie le pluriel anglais.
        $this->assertSame( '%d destination ignorée (droits insuffisants).', saito_faq_translate_plural( $plural, $single, $plural, 0, 'saito-faq' ) );
        $this->assertSame( '%d destination ignorée (droits insuffisants).', saito_faq_translate_plural( $single, $single, $plural, 1, 'saito-faq' ) );
        $this->assertSame( '%d destinations ignorées (droits insuffisants).', saito_faq_translate_plural( $plural, $single, $plural, 2, 'saito-faq' ) );

        // Hors du français, la forme choisie par WordPress ne change pas.
        foreach ( array( 'en_US', 'de_DE' ) as $locale ) {
            $GLOBALS['saito_faq_test_locale'] = $locale;
            $this->assertSame( $plural, saito_faq_translate_plural( $plural, $single, $plural, 0, 'saito-faq' ) );
            $this->assertSame( $single, saito_faq_translate_plural( $single, $single, $plural, 1, 'saito-faq' ) );
        }
    }

    private function placeholders( $text ) {
        preg_match_all( '#%(?:\d\$)?[sd]|<[^>]+>|\[\w+#', $text, $found );
        sort( $found[0] );
        return $found[0];
    }

    // Textes passés à __(), esc_html_e(), _n()... dans les fichiers du plugin.
    private function strings() {
        $functions = array( '__', '_e', 'esc_html__', 'esc_html_e', 'esc_attr__', 'esc_attr_e', '_n' );
        // Description du plugin : WordPress la traduit sur la page Extensions.
        preg_match( '/^[ *]*Description:\s*(.+?)\s*$/m', file_get_contents( dirname( __DIR__ ) . '/saito-faq.php' ), $header );
        $strings = array( $header[1] );
        foreach ( array_merge( glob( dirname( __DIR__ ) . '/*.php' ), glob( dirname( __DIR__ ) . '/includes/*.php' ) ) as $file ) {
            $tokens = array();
            foreach ( token_get_all( file_get_contents( $file ) ) as $token ) {
                if ( ! is_array( $token ) || ! in_array( $token[0], array( T_WHITESPACE, T_COMMENT, T_DOC_COMMENT ), true ) ) {
                    $tokens[] = $token;
                }
            }
            foreach ( $tokens as $i => $token ) {
                if ( ! is_array( $token ) || T_STRING !== $token[0] || ! in_array( $token[1], $functions, true ) || '(' !== ( $tokens[ $i + 1 ] ?? '' ) ) {
                    continue;
                }
                foreach ( '_n' === $token[1] ? array( 2, 4 ) : array( 2 ) as $offset ) {
                    $argument = $tokens[ $i + $offset ] ?? null;
                    if ( is_array( $argument ) && T_CONSTANT_ENCAPSED_STRING === $argument[0] ) {
                        $body                = substr( $argument[1], 1, -1 );
                        $string              = "'" === $argument[1][0] ? str_replace( array( "\\'", '\\\\' ), array( "'", '\\' ), $body ) : stripcslashes( $body );
                        $strings[ $string ] = $string;
                    }
                }
            }
        }
        return array_values( $strings );
    }
}
