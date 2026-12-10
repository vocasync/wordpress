<?php
declare( strict_types=1 );
namespace VocaSync\Tests;

use PHPUnit\Framework\TestCase;

/**
 * The highlight-toggle icon.
 *
 * Until v1.1.0 it was a vertical bar through a tinted box with a short horizontal bar,
 * which read as a plus sign. It is now a line of text with one word lit up, the thing
 * the button switches on and off. `@vocasync/astro` ships the same two SVGs in
 * `src/components/AudioPlayer.astro`, and its `tests/highlight-icon.test.ts` holds the
 * same expected geometry, so change both together.
 */
final class HighlightIconTest extends TestCase {

	private const LINES = array(
		'path d="M4 5h16"',
		'path d="M4 12h.01"',
		'path d="M9 12h6"',
		'path d="M20 12h.01"',
		'path d="M4 19h16"',
	);

	private function markup(): string {
		$view = require VOCASYNC_PLUGIN_DIR . 'src/Render/views/player.php';
		return $view( 1, '{}', array( 'highlighting' => true ) );
	}

	private function icon( string $state ): \DOMElement {
		$doc = new \DOMDocument();
		libxml_use_internal_errors( true );
		$doc->loadHTML( '<?xml encoding="utf-8"?>' . $this->markup() );
		libxml_clear_errors();
		$xpath = new \DOMXPath( $doc );
		$nodes = $xpath->query( "//svg[contains(concat(' ', @class, ' '), ' vocasync-icon--highlight-{$state} ')]" );
		$this->assertNotFalse( $nodes );
		$this->assertSame( 1, $nodes->length, "one highlight-{$state} icon" );
		$node = $nodes->item( 0 );
		$this->assertInstanceOf( \DOMElement::class, $node );
		return $node;
	}

	/**
	 * Child elements as `tag attr="value" ...`, attributes sorted.
	 *
	 * @return list<string>
	 */
	private function shapes( \DOMElement $el ): array {
		$out = array();
		foreach ( $el->childNodes as $child ) {
			if ( ! $child instanceof \DOMElement ) {
				continue;
			}
			$attrs = array();
			foreach ( $child->attributes as $attr ) {
				$attrs[] = $attr->name . '="' . $attr->value . '"';
			}
			sort( $attrs );
			$out[] = implode( ' ', array_merge( array( strtolower( $child->tagName ) ), $attrs ) );
		}
		return $out;
	}

	/**
	 * @return array<string,array{string}>
	 */
	public static function states(): array {
		return array(
			'on'  => array( 'on' ),
			'off' => array( 'off' ),
		);
	}

	/** @dataProvider states */
	public function test_no_longer_the_plus_sign_geometry( string $state ): void {
		$icon = $this->icon( $state );
		$svg  = (string) $icon->ownerDocument?->saveHTML( $icon );
		$this->assertStringNotContainsString( 'd="M12 3v18"', $svg );
		$this->assertStringNotContainsString( 'd="M8 12h8"', $svg );
	}

	public function test_on_is_the_text_line_with_a_lit_word(): void {
		$this->assertSame(
			array_merge(
				array( 'rect fill="currentColor" height="7" opacity="0.35" rx="1.5" stroke="none" width="11" x="6.5" y="8.5"' ),
				self::LINES
			),
			$this->shapes( $this->icon( 'on' ) )
		);
	}

	public function test_off_is_the_same_lines_dimmed_and_struck_through(): void {
		$off = $this->icon( 'off' );
		$this->assertSame( array( 'g opacity="0.4"', 'path d="M4 4l16 16"' ), $this->shapes( $off ) );
		$group = $off->getElementsByTagName( 'g' )->item( 0 );
		$this->assertInstanceOf( \DOMElement::class, $group );
		$this->assertSame( self::LINES, $this->shapes( $group ) );
	}

	/** @dataProvider states */
	public function test_keeps_the_icon_conventions( string $state ): void {
		$svg = $this->icon( $state );
		$this->assertSame( '0 0 24 24', $svg->getAttribute( 'viewbox' ) ?: $svg->getAttribute( 'viewBox' ) );
		$this->assertSame( 'none', $svg->getAttribute( 'fill' ) );
		$this->assertSame( 'currentColor', $svg->getAttribute( 'stroke' ) );
		$this->assertSame( '2', $svg->getAttribute( 'stroke-width' ) );
		$this->assertSame( 'true', $svg->getAttribute( 'aria-hidden' ) );
		$html = (string) $svg->ownerDocument?->saveHTML( $svg );
		$this->assertDoesNotMatchRegularExpression( '/#[0-9a-f]{3,8}\b|rgba?\(|hsla?\(|\bid=|url\(/i', $html );
	}

	public function test_button_keeps_its_accessible_name(): void {
		$this->assertStringContainsString(
			'aria-label="Toggle word highlighting" data-action="toggle-highlighting" data-highlighting="on"',
			$this->markup()
		);
	}
}
