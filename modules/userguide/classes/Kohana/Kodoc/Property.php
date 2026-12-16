<?php

namespace Kohana\Kodoc;

/**
 * Class property documentation generator.
 *
 * @package    Kohana/Userguide
 * @category   Base
 * @author     Kohana Team
 * @copyright  (c) 2008-2013 Kohana Team
 * @license    https://kohana.top/license
 */
class Property extends \Kohana\Kodoc
{
    /**
     * @var  object  ReflectionProperty
     */
    public $property;

    /**
     * @var  string   modifiers: public, private, static, etc.
     */
    public $modifiers = 'public';

    /**
     * @var  string  variable type, retrieved from the comment
     */
    public $type;

    /**
     * @var  string  value of the property
     */
    public $value;

    /**
     * @var  string  default value of the property
     */
    public $default;

    /**
     * @var string
     */
    public $description;

    public function __construct($class, $property, $default = null)
    {
        $property = new \ReflectionProperty($class, $property);

        $declaring = $property->getDeclaringClass();
        list($description, $tags) = \Kohana\Kodoc::parse(
            $property->getDocComment(), true, $declaring->getNamespaceName(), \Kohana\Kodoc::nameContext($declaring)
        );

        $this->description = $description;

        if ($modifiers = $property->getModifiers()) {
            $this->modifiers = '<small>' . implode(' ', \Reflection::getModifierNames($modifiers)) . '</small> ';
        }

        if (isset($tags['var'])) {
            if (preg_match('/^(\S*)(?:\s*(.+?))?$/s', $tags['var'][0], $matches)) {
                $this->type = $matches[1];

                if (isset($matches[2])) {
                    $this->description = Markdown::markdown($matches[2]);
                }
            }
        }

        $this->property = $property;

        // Show the value of static properties
        if ($property->isStatic()) {
            // Force the property to be accessible
            $property->setAccessible(true);

            // Don't debug the entire object, just say what kind of object it is
            if (is_object($property->getValue($class))) {
                $this->value = '<pre>object ' . get_class($property->getValue($class)) . '()</pre>';
            } else {
                $this->value = \Kohana\Debug::vars($property->getValue($class));
            }
        }

        // Store the default property
        $this->default = \Kohana\Debug::vars($default);
    }

}
