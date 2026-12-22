<?php

namespace Kohana\Kodoc;

use Kohana\Exception;
use Kohana\Kodoc;
use Reflection;
use ReflectionClass;
use ReflectionException;
use ReflectionMethod;

/**
 * Class method documentation generator.
 *
 * @package    Kohana/Userguide
 * @category   Base
 * @author     Kohana Team
 * @copyright  (c) 2008-2013 Kohana Team
 * @license    https://kohana.top/license
 */
class Method extends Kodoc
{
    /**
     * @var  ReflectionMethod  The ReflectionMethod for this class
     */
    public $method;

    /**
     * @var  array  Array of Kodoc\MethodParam
     */
    public $params;

    /**
     * @var  array  The things this function can return
     */
    public $return = [];

    /**
     * @var  string  The source code for this function
     */
    public $source;

    /**
     * @var ReflectionClass
     */
    public $class;

    /**
     * @var string
     */
    public $modifiers;

    /**
     * @var string
     */
    public $description;

    /**
     * @var array
     */
    public $tags;

    /**
     * @throws ReflectionException
     * @throws Exception
     */
    public function __construct($class, $method)
    {
        $this->method = new \ReflectionMethod($class, $method);

        $this->class = $parent = $this->method->getDeclaringClass();

        if ($modifiers = $this->method->getModifiers()) {
            $this->modifiers = '<small>' . implode(' ', Reflection::getModifierNames($modifiers)) . '</small> ';
        }

        do {
            if ($parent->hasMethod($method) && ($comment = $parent->getMethod($method)->getDocComment())) {
                // Found a description for this method
                break;
            }
        } while ($parent = $parent->getParentClass());

        // The comment may come from a parent method; its imports belong to $parent.
        // The walk ends with $parent === false when no ancestor has a DocBlock.
        $comment_class = $parent ?: $this->class;
        list($description, $tags) = Kodoc::parse($comment);
        $this->description = $description === '' ? '' : Markdown::markdown($description);

        $namespace = $comment_class->getNamespaceName();
        $context = Kodoc::nameContext($comment_class);
        foreach ($tags as $name => $set) {
            foreach ($set as $i => $text) {
                $tags[$name][$i] = Kodoc::format_tag($name, $text, $namespace, $context);
            }
        }

        if ($file = $this->class->getFileName()) {
            $this->source = Kodoc::source($file, $this->method->getStartLine(), $this->method->getEndLine());
        }

        if (isset($tags['param'])) {
            $params = [];

            foreach ($this->method->getParameters() as $i => $param) {
                $param = new MethodParam([$this->method->class, $this->method->name], $i);

                if (isset($tags['param'][$i])) {
                    preg_match('/^(\S+)(?:\s*(?:\$' . $param->name . '\s*)?(.+))?$/s', $tags['param'][$i], $matches);

                    $param->type = $matches[1];

                    if (isset($matches[2])) {
                        $param->description = ucfirst($matches[2]);
                    }
                }
                $params[] = $param;
            }

            $this->params = $params;

            unset($tags['param']);
        }

        if (isset($tags['return'])) {
            foreach ($tags['return'] as $return) {
                if (preg_match('/^(\S*)(?:\s*(.+?))?$/', $return, $matches)) {
                    $this->return[] = [$matches[1], $matches[2] ?? ''];
                }
            }

            unset($tags['return']);
        }

        $this->tags = $tags;
    }

    public function params_short(): string
    {
        $out = '';
        $required = true;
        $first = true;
        foreach ($this->params as $param) {
            if ($required && $param->default && $first) {
                $out .= '[ ' . $param;
                $required = false;
                $first = false;
            } elseif ($required && $param->default) {
                $out .= '[, ' . $param;
                $required = false;
            } elseif ($first) {
                $out .= $param;
                $first = false;
            } else {
                $out .= ', ' . $param;
            }
        }

        if (!$required) {
            $out .= '] ';
        }

        return $out;
    }

}
