<?php
/******************************************************************************
 * Copyright 2018 Okta, Inc.                                                  *
 *                                                                            *
 * Licensed under the Apache License, Version 2.0 (the "License");            *
 * you may not use this file except in compliance with the License.           *
 * You may obtain a copy of the License at                                    *
 *                                                                            *
 *      http://www.apache.org/licenses/LICENSE-2.0                            *
 *                                                                            *
 * Unless required by applicable law or agreed to in writing, software        *
 * distributed under the License is distributed on an "AS IS" BASIS,          *
 * WITHOUT WARRANTIES OR CONDITIONS OF ANY KIND, either express or implied.   *
 * See the License for the specific language governing permissions and        *
 * limitations under the License.                                             *
 ******************************************************************************/

namespace Okta\Cache;

use Cache\Adapter\Common\PhpCacheItem;
use Cache\Adapter\PHPArray\ArrayCachePool;

/**
 * An array pool that hands out and keeps deep copies, as the serializing pool it replaces did: the
 * array pool itself clones the top object only, so a nested object of a cached resource would be
 * shared between the cache and every reader.
 */
class MemoryCachePool extends ArrayCachePool
{
    protected function fetchObjectFromCache($key)
    {
        $object = parent::fetchObjectFromCache($key);
        $object[1] = $this->deepCopy($object[1]);

        return $object;
    }

    protected function storeItemInCache(PhpCacheItem $item, $ttl)
    {
        $stored = clone $item;
        $stored->set($this->deepCopy($item->get()));

        return parent::storeItemInCache($stored, $ttl);
    }

    private function deepCopy($value)
    {
        return is_object($value) || is_array($value) ? unserialize(serialize($value)) : $value;
    }
}
