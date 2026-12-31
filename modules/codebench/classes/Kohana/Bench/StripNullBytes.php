<?php

namespace Kohana\Bench;

use Kohana\Codebench;

/**
 * @package    Kohana/Codebench
 * @category   Tests
 * @author     Geert De Deckere <geert@idoe.be>
 */
class StripNullBytes extends Codebench
{
    public $description = 'String replacement comparisons related to <a href="http://dev.kohanaphp.com/issues/2676">#2676</a>.';
    public $loops = 1000;
    public $subjects = [
        "\0",
        "\0\0\0\0\0\0\0\0\0\0",
        "bla\0bla\0bla\0bla\0bla\0bla\0bla\0bla\0bla\0bla",
        "blablablablablablablablablablablablablablablabla",
    ];

    public function benchStrReplace($subject)
    {
        return str_replace("\0", '', $subject);
    }

    public function benchStrtr($subject): string
    {
        return strtr($subject, ["\0" => '']);
    }

    public function benchPregReplace($subject)
    {
        return preg_replace('~\0+~', '', $subject);
    }

}
