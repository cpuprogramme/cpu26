<?php

declare(strict_types=1);

namespace Dotclear\Plugin\cpuSearch;

use Dotclear\App;
use Dotclear\Helper\Process\TraitProcess;

class Frontend
{
    use TraitProcess;

    public static function init(): bool
    {
        return self::status(My::checkContext(My::FRONTEND));
    }

    public static function process(): bool
    {
        if (!self::status()) {
            return false;
        }

        App::behavior()->addBehaviors([
            'coreBlogBeforeGetPosts' => Search::beforeGetPosts(...),
        ]);
        App::frontend()->template()->addValue('CpuSearchSeries', Search::templateSeries(...));

        return true;
    }
}
