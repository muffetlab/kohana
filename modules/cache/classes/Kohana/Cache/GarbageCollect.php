<?php

namespace Kohana\Cache;

/**
 * Garbage Collection interface for caches that have no GC methods
 * of their own, such as [Kohana/Cache/File] and [Kohana/Cache/Sqlite]. Memory based
 * cache systems clean their own caches periodically.
 *
 * @package    Kohana/Cache
 * @category   Base
 * @version    2.0
 * @author     Kohana Team
 * @copyright  (c) 2009-2012 Kohana Team
 * @license    https://kohana.top/license
 * @since      3.0.8
 */
interface GarbageCollect
{
    /**
     * Garbage collection method that cleans any expired
     * cache entries from the cache.
     *
     * @return void
     */
    public function garbage_collect();
}
