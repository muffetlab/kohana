<?php

namespace Kohana\Bench;

use Kohana\Codebench;

/**
 * @package    Kohana/Codebench
 * @category   Tests
 * @author     Geert De Deckere <geert@idoe.be>
 */
class LtrimDigits extends Codebench
{
    public $description = 'Chopping off leading digits: regex vs ltrim.';
    public $loops = 100000;
    public $subjects = [
        '123digits',
        'no-digits',
    ];

    public function benchRegex($subject)
    {
        return preg_replace('/^\d+/', '', $subject);
    }

    public function benchLtrim($subject): string
    {
        return ltrim($subject, '0..9');
    }

}
