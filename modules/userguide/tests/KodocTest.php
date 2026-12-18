<?php

namespace Kohana\Tests\Userguide;

use Kohana\Kodoc;
use Kohana\Route;
use Kohana\URL;
use Kohana\Exception;

/**
 * @group kohana
 * @group kohana.userguide
 *
 * @package    Kohana/Userguide
 * @author     Kohana Team
 * @copyright  (c) 2008-2013 Kohana Team
 * @license    https://kohana.top/license
 */
class KodocTest extends \PHPUnit\Framework\TestCase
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
                ["<p>Description</p>\n", []],
            ],
            [
                <<<'COMMENT'
/**
 * Description spanning
 * multiple lines
 */
COMMENT
                ,
                ["<p>Description spanning\nmultiple lines</p>\n", []],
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
                ["<p>Description including</p>\n\n<pre><code>a code block\n</code></pre>\n", []],
            ],
            [
                <<<'COMMENT'
	/**
	 * Indented
	 */
COMMENT
                ,
                ["<p>Indented</p>\n", []],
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
                    "<p>Description with tag</p>\n",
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
        $route_api = Route::get('docs/api');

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
            [
                <<<'COMMENT'
/**
 * @copyright Some plain text
 */
COMMENT
                ,
                ['', ['copyright' => ['Some plain text']]],
            ],
            [
                <<<'COMMENT'
/**
 * @copyright (c) 2008-2013 Kohana Team
 */
COMMENT
                ,
                ['', ['copyright' => ['&copy; 2008-2013 Kohana Team']]],
            ],
            [
                <<<'COMMENT'
/**
 * @license Kohana
 */
COMMENT
                ,
                ['', ['license' => ['Kohana']]],
            ],
            [
                <<<'COMMENT'
/**
 * @license https://kohana.top/license
 */
COMMENT
                ,
                ['', ['license' => ['<a href="https://kohana.top/license">https://kohana.top/license</a>']]],
            ],
            [
                <<<'COMMENT'
/**
 * @link https://kohana.top
 */
COMMENT
                ,
                ['', ['link' => ['<a href="https://kohana.top">https://kohana.top</a>']]],
            ],
            [
                <<<'COMMENT'
/**
 * @link https://kohana.top Description
 */
COMMENT
                ,
                ['', ['link' => ['<a href="https://kohana.top">Description</a>']]],
            ],
            [
                <<<'COMMENT'
/**
 * @see MyClass
 */
COMMENT
                ,
                [
                    '',
                    [
                        'see' => [
                            '<a href="' . URL::site($route_api->uri(['class' => 'MyClass'])) . '">MyClass</a>',
                        ],
                    ],
                ],
            ],
            [
                <<<'COMMENT'
/**
 * @see MyClass::method()
 */
COMMENT
                ,
                [
                    '',
                    [
                        'see' => [
                            '<a href="' . URL::site($route_api->uri(['class' => 'MyClass']) . '#method') . '">MyClass::method()</a>',
                        ],
                    ],
                ],
            ],
            [
                <<<'COMMENT'
/**
 * @throws Exception
 */
COMMENT
                ,
                [
                    '',
                    [
                        'throws' => [
                            '<a href="' . URL::site($route_api->uri(['class' => 'Exception'])) . '">Exception</a>',
                        ],
                    ],
                ],
            ],
            [
                <<<'COMMENT'
/**
 * @throws Exception During failure
 */
COMMENT
                ,
                [
                    '',
                    [
                        'throws' => [
                            '<a href="' . URL::site($route_api->uri(['class' => 'Exception'])) . '">Exception</a> During failure',
                        ],
                    ],
                ],
            ],
            [
                <<<'COMMENT'
/**
 * @throws Kohana\HTTP\Exception During failure
 */
COMMENT
                ,
                [
                    '',
                    [
                        'throws' => [
                            '<a href="' . URL::site($route_api->uri(['class' => 'Kohana\HTTP\Exception'])) . '">Kohana\HTTP\Exception</a> During failure',
                        ],
                    ],
                ],
            ],
            [
                <<<'COMMENT'
/**
 * @uses MyClass
 */
COMMENT
                ,
                [
                    '',
                    [
                        'uses' => [
                            '<a href="' . URL::site($route_api->uri(['class' => 'MyClass'])) . '">MyClass</a>',
                        ],
                    ],
                ],
            ],
            [
                <<<'COMMENT'
/**
 * @uses MyClass::method()
 */
COMMENT
                ,
                [
                    '',
                    [
                        'uses' => [
                            '<a href="' . URL::site($route_api->uri(['class' => 'MyClass']) . '#method') . '">MyClass::method()</a>',
                        ],
                    ],
                ],
            ],
        ];
    }

    /**
     * @covers          \Kohana\Kodoc::format_tag
     * @covers          \Kohana\Kodoc::parse
     *
     * @dataProvider    provider_parse_tags
     *
     * @param string $comment Argument to the method
     * @param array $expected Expected result
     * @throws Exception
     */
    public function test_parse_tags(string $comment, array $expected)
    {
        $this->assertSame($expected, Kodoc::parse($comment));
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
