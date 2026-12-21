<?php
// This file is part of Moodle - http://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.
//
// Moodle is distributed in the hope that it will be useful,
// but WITHOUT ANY WARRANTY; without even the implied warranty of
// MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
// GNU General Public License for more details.
//
// You should have received a copy of the GNU General Public License
// along with Moodle.  If not, see <http://www.gnu.org/licenses/>.

namespace theme_boost;

use core\output\theme_config;
use PHPUnit\Framework\Attributes\CoversNothing;

/**
 * Unit tests for the webfonts bundled with the theme.
 *
 * These tests assert the content of the theme's compiled CSS rather than the behaviour of any
 * one class, so there is no meaningful coverage target.
 *
 * @package   theme_boost
 * @copyright 2026 Moodle
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[CoversNothing]
final class fonts_test extends \advanced_testcase {
    /**
     * Noto Sans must be reachable from the default font stack.
     *
     * Shipping the @font-face declarations is not enough on its own: unless the family is
     * also named in the font stack, nothing can ever select it and the bundled files are
     * dead weight. The stack is asserted via the --bs-font-sans-serif custom property
     * rather than a body rule, as that is where Bootstrap exposes it regardless of how the
     * theme chooses to apply it.
     *
     * Noto Sans JP must NOT be reachable from this same stack, or it hijacks glyphs it
     * covers for every other language, not just Japanese.
     *
     * The stack must also be flat, as a stack that names the right families is still dead
     * weight if the declaration itself is malformed.
     */
    public function test_font_stack_includes_noto_sans(): void {
        $this->resetAfterTest();

        $css = theme_config::load('boost')->editor_scss_to_css();

        $this->assertSame(
            1,
            preg_match('/--bs-font-sans-serif:\s*([^;]+);/', $css, $matches),
            'The compiled editor CSS does not define a sans-serif font stack.'
        );

        $this->assertStringNotContainsString(
            '(',
            $matches[1],
            'The font stack must be a flat list. A nested SCSS list is emitted with its parentheses '
                . 'intact by inspect(), which makes the declaration invalid and drops the whole stack.'
        );

        $stack = array_map(
            static fn(string $family): string => trim(trim($family), '"\''),
            explode(',', $matches[1])
        );

        $this->assertContains('Noto Sans', $stack, 'The font stack is missing Noto Sans.');
        $this->assertNotContains('Noto Sans JP', $stack, 'Noto Sans JP must not be in the default font stack.');
    }

    /**
     * Noto Sans JP must be reachable for Japanese content.
     *
     * It is reached through the --bs-font-sans-serif custom property set on :lang(ja), which body,
     * tooltips and popovers read, and through a font-family rule on the element that carries
     * lang="ja", for Japanese content inside a page in another language.
     */
    public function test_font_stack_includes_noto_sans_jp(): void {
        $this->resetAfterTest();

        $css = theme_config::load('boost')->editor_scss_to_css();

        $this->assertSame(
            1,
            preg_match('/:lang\(ja\)\s*\{([^}]*)\}/', $css, $block),
            'The compiled editor CSS does not define a :lang(ja) rule.'
        );

        $this->assertSame(
            1,
            preg_match('/--bs-font-sans-serif:\s*([^;]+);/', $block[1], $matches),
            'The :lang(ja) rule does not set --bs-font-sans-serif.'
        );

        $this->assertStringNotContainsString(
            '(',
            $matches[1],
            'The :lang(ja) font stack must be a flat list.'
        );

        $stack = array_map(
            static fn(string $family): string => trim(trim($family), '"\''),
            explode(',', $matches[1])
        );

        $this->assertContains('Noto Sans JP', $stack, 'The :lang(ja) rule is missing Noto Sans JP.');

        $this->assertMatchesRegularExpression(
            '/\[lang\|="?ja"?\]\s*\{\s*font-family:\s*var\(--bs-font-sans-serif\)/',
            $css,
            'The element that carries lang="ja" must apply the Japanese stack.'
        );
    }

    /**
     * The :lang(ja) rule must not set font-family itself.
     *
     * :lang(ja) matches every element of a Japanese page, so a font-family declaration there
     * replaces the font of every element that sets its own with a class or element selector:
     * MathJax output renders in the wrong font and is clipped, code loses its monospace font, and
     * icon fonts render blank.
     */
    public function test_lang_ja_does_not_set_font_family(): void {
        $this->resetAfterTest();

        $css = theme_config::load('boost')->editor_scss_to_css();

        $this->assertGreaterThan(
            0,
            preg_match_all('/:lang\(ja\)[^{]*\{([^}]*)\}/', $css, $blocks),
            'The compiled editor CSS does not define a :lang(ja) rule.'
        );

        foreach ($blocks[1] as $declarations) {
            $this->assertDoesNotMatchRegularExpression(
                '/(^|[;{\s])font-family\s*:/',
                $declarations,
                'A :lang(ja) rule sets font-family, which overrides MathJax, code and icon fonts on Japanese pages.'
            );
        }
    }
}
