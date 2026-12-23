<?php

namespace Kohana\Tests\Userguide;

use Kohana\Kodoc;
use Kohana\Route;
use Kohana\URL;
use Kohana\Exception;
use PHPUnit\Framework\TestCase;

/**
 * @group kohana
 * @group kohana.userguide
 *
 * @package    Kohana/Userguide
 * @author     Kohana Team
 * @copyright  (c) 2008-2013 Kohana Team
 * @license    https://kohana.top/license
 */
class KodocTest extends TestCase
{
    public function provider_parse_basic(): array
    {
        return [
            [
                <<<'COMMENT'
/**
 * Description
 */
COMMENT
                ,
                ['Description', []],
            ],
            [
                <<<'COMMENT'
/**
 * Description spanning
 * multiple lines
 */
COMMENT
                ,
                ["Description spanning\nmultiple lines", []],
            ],
            [
                <<<'COMMENT'
/**
 * Description including
 *
 *     a code block
 */
COMMENT
                ,
                ["Description including\n\n    a code block", []],
            ],
            [
                <<<'COMMENT'
	/**
	 * Indented
	 */
COMMENT
                ,
                ['Indented', []],
            ],
            [
                <<<'COMMENT'
/**
 * @tag Content
 */
COMMENT
                ,
                ['', ['tag' => ['Content']]],
            ],
            [
                <<<'COMMENT'
/**
 * @tag Multiple
 * @tag Tags
 */
COMMENT
                ,
                ['', ['tag' => ['Multiple', 'Tags']]],
            ],
            [
                <<<'COMMENT'
/**
 * Description with tag
 * @tag Content
 */
COMMENT
                ,
                [
                    'Description with tag',
                    ['tag' => ['Content']],
                ],
            ],
            [
                <<<'COMMENT'
/**
 * @trailingspace
 */
COMMENT
                ,
                ['', ['trailingspace' => ['']]],
            ],
            [
                <<<'COMMENT'
/**
 * @tag Content that spans
 * multiple lines
 */
COMMENT
                ,
                [
                    '',
                    ['tag' => ["Content that spans\nmultiple lines"]],
                ],
            ],
            [
                <<<'COMMENT'
/**
 * @tag Content that spans
 *    multiple lines indented
 */
COMMENT
                ,
                [
                    '',
                    ['tag' => ["Content that spans\n   multiple lines indented"]],
                ],
            ],
        ];
    }

    /**
     * @covers          \Kohana\Kodoc::parse
     *
     * @dataProvider    provider_parse_basic
     *
     * @param string $comment Argument to the method
     * @param array $expected Expected result
     * @throws Exception
     */
    public function test_parse_basic(string $comment, array $expected)
    {
        $this->assertSame($expected, Kodoc::parse($comment));
    }

    public function provider_parse_tags(): array
    {
        return [
            [
                <<<'COMMENT'
/**
 * @access public
 */
COMMENT
                ,
                ['', []],
            ],
        ];
    }

    /**
     * @covers          \Kohana\Kodoc::parse
     * @dataProvider    provider_parse_tags
     * @param string $comment Argument to the method
     * @param array $expected Expected result
     * @throws Exception
     */
    public function test_parse_tags(string $comment, array $expected)
    {
        $this->assertSame($expected, Kodoc::parse($comment));
    }

    /**
     * Tag text is returned verbatim.
     */
    public function testParsePreservesRawTagText()
    {
        $parsed = Kodoc::parse("/**\n * @copyright (c) 2026\n */");

        $this->assertSame(['copyright' => ['(c) 2026']], $parsed[1]);
    }

    /**
     * @throws Exception
     */
    public function providerFormatTag(): array
    {
        $routeApi = Route::get('docs/api');

        return [
            ['copyright', 'Some plain text', 'Some plain text'],
            ['copyright', '(c) 2008-2013 Kohana Team', '&copy; 2008-2013 Kohana Team'],
            ['license', 'Kohana', 'Kohana'],
            [
                'license',
                'https://kohana.top/license',
                '<a href="https://kohana.top/license">https://kohana.top/license</a>',
            ],
            [
                'link',
                'https://kohana.top',
                '<a href="https://kohana.top">https://kohana.top</a>',
            ],
            [
                'link',
                'https://kohana.top Description',
                '<a href="https://kohana.top">Description</a>',
            ],
            [
                'see',
                'MyClass',
                '<a href="' . URL::site($routeApi->uri(['class' => 'MyClass'])) . '">MyClass</a>',
            ],
            [
                'see',
                'MyClass::method()',
                '<a href="' . URL::site($routeApi->uri(['class' => 'MyClass']) . '#method') . '">MyClass::method()</a>',
            ],
            [
                'throws',
                'Exception',
                '<a href="' . URL::site($routeApi->uri(['class' => 'Exception'])) . '">Exception</a>',
            ],
            [
                'throws',
                'Exception During failure',
                '<a href="' . URL::site($routeApi->uri(['class' => 'Exception'])) . '">Exception</a> During failure',
            ],
            [
                'throws',
                'Kohana\HTTP\Exception During failure',
                '<a href="' . URL::site($routeApi->uri(['class' => 'Kohana\HTTP\Exception'])) . '">Kohana\HTTP\Exception</a> During failure',
            ],
            [
                'uses',
                'MyClass',
                '<a href="' . URL::site($routeApi->uri(['class' => 'MyClass'])) . '">MyClass</a>',
            ],
            [
                'uses',
                'MyClass::method()',
                '<a href="' . URL::site($routeApi->uri(['class' => 'MyClass']) . '#method') . '">MyClass::method()</a>',
            ],
        ];
    }

    /**
     * @covers          \Kohana\Kodoc::format_tag
     * @dataProvider    providerFormatTag
     * @param string $tag Tag name without @
     * @param string $text Raw tag content
     * @param string $expected Formatted HTML
     * @throws Exception
     */
    public function testFormatTag(string $tag, string $text, string $expected)
    {
        $this->assertSame($expected, Kodoc::format_tag($tag, $text));
    }

    /**
     * The renamed Kodoc classes must be resolvable through Composer.
     *
     * @group kohana.userguide
     */
    public function testRenamedKodocClasses()
    {
        $this->assertTrue(class_exists('Kohana\\Kodoc\\ClassDoc'));
        $this->assertTrue(class_exists('Kohana\\Kodoc\\MethodParam'));
    }

    /**
     * The class list is built from the Composer PSR-4 roots.
     *
     * @group kohana.userguide
     */
    public function testClassesAreFullyQualified()
    {
        $classes = Kodoc::classes();

        $this->assertArrayHasKey('Kohana\\Kodoc', $classes);
        $this->assertArrayHasKey('Kohana\\Kodoc\\ClassDoc', $classes);
        $this->assertSame('System', Kodoc::classSource('Kohana\\Arr'));
        $this->assertSame('Userguide', Kodoc::classSource('Kohana\\Kodoc\\ClassDoc'));
    }

    /**
     * Namespace separators and the slash convention are both linkable.
     *
     * @group kohana.userguide
     * @throws Exception
     */
    public function testLinkClassMemberWithNamespaces()
    {
        $routeApi = Route::get('docs/api');

        foreach (['Kohana/Cache/File', 'Kohana\\Cache\\File'] as $class) {
            $matches = [1 => $class . '::set', 2 => $class, 3 => 'set'];
            $expected = '<a href="' . URL::site($routeApi->uri(['class' => $class])) . '#set">' . $class . '::set</a>';

            $this->assertSame($expected, Kodoc::link_class_member($matches));
        }
    }
}
