<?php

use Cache\Adapter\Common\CacheItem;
use Cache\Adapter\PHPArray\ArrayCachePool;
use Okta\Cache\MemoryManager;
use PHPUnit\Framework\TestCase;

class MemoryManagerTest extends TestCase
{
    /** @test */
    public function memory_manager_keeps_its_items_in_an_array_pool()
    {
        $this->assertInstanceOf(ArrayCachePool::class, (new MemoryManager())->pool());
    }

    /** @test */
    public function memory_manager_returns_what_was_saved_until_it_is_deleted()
    {
        $pool = (new MemoryManager())->pool();
        $this->assertFalse($pool->hasItem('Okta_Oauth_Token'));

        $pool->save((new CacheItem('Okta_Oauth_Token'))->set('placeholder-token')->expiresAfter(new \DateInterval('PT3600S')));

        $this->assertTrue($pool->hasItem('Okta_Oauth_Token'));
        $this->assertSame('placeholder-token', $pool->getItem('Okta_Oauth_Token')->get());

        $pool->delete('Okta_Oauth_Token');

        $this->assertFalse($pool->hasItem('Okta_Oauth_Token'));
    }

    /** @test */
    public function memory_manager_does_not_return_an_expired_item()
    {
        $pool = (new MemoryManager())->pool();
        $pool->save((new CacheItem('Okta_Oauth_Token'))->set('placeholder-token')->expiresAt(new \DateTime('-1 second')));

        $this->assertFalse($pool->hasItem('Okta_Oauth_Token'));
    }

    /** @test */
    public function two_memory_managers_do_not_share_items()
    {
        $first = (new MemoryManager())->pool();
        $first->save((new CacheItem('Okta_Oauth_Token'))->set('placeholder-token'));

        $this->assertFalse((new MemoryManager())->pool()->hasItem('Okta_Oauth_Token'));
    }

    /** @test */
    public function a_cached_resource_is_not_changed_through_what_a_reader_or_the_writer_holds()
    {
        $pool = (new MemoryManager())->pool();
        $resource = (object) ['profile' => (object) ['email' => 'first@example.test']];
        $pool->save((new CacheItem('placeholder_user'))->set($resource));

        $resource->profile->email = 'writer@example.test';
        $this->assertSame('first@example.test', $pool->getItem('placeholder_user')->get()->profile->email);

        $pool->getItem('placeholder_user')->get()->profile->email = 'reader@example.test';
        $this->assertSame('first@example.test', $pool->getItem('placeholder_user')->get()->profile->email);
    }
}
