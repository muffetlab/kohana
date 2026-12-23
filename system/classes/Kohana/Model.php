<?php

namespace Kohana;

/**
 * Model base class. All models should extend this class.
 *
 * @package    Kohana
 * @category   Models
 * @author     Kohana Team
 * @copyright  (c) 2008-2012 Kohana Team
 * @license    https://kohana.top/license
 */
abstract class Model
{
    /**
     * Create a new model instance.
     *
     *     $model = \Kohana\Model::factory($name);
     *
     * @param string $name Model name
     * @return Model
     * @throws Exception
     */
    public static function factory(string $name): Model
    {
        $class = Kohana::resolveClass(str_replace('_', '\\', $name), ['App\\Model', 'Kohana\\Model']);

        if ($class === null) {
            throw new Exception('Model :name was not found', [':name' => $name]);
        }

        return new $class;
    }

}
