<?php

namespace Bayfront\BonesService\Cache\Tests;

use Bayfront\Bones\Application\Services\Events\EventService;
use Bayfront\Bones\Application\Services\Filters\FilterService;
use Bayfront\BonesService\Cache\CacheService;
use Bayfront\BonesService\Cache\Exceptions\CacheDoesNotExistException;
use Bayfront\BonesService\Cache\Exceptions\InvalidCacheKeyException;
use Bayfront\Cache\Interfaces\CacheItemPoolInterface;
use Bayfront\Hooks\Hooks;
use Exception;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;
use Psr\Cache\CacheItemInterface;
use Psr\Cache\InvalidArgumentException;

class CacheServiceTest extends TestCase
{

    private Hooks $hooks;

    /**
     * @var CacheItemPoolInterface&MockObject
     */
    private CacheItemPoolInterface $pool;

    private CacheService $cacheService;

    /**
     * @var array<string, array<int, mixed>>
     */
    private array $events = [];

    protected function setUp(): void
    {

        $this->hooks = new Hooks();
        $this->pool = $this->createMock(CacheItemPoolInterface::class);
        $this->events = [];

        foreach (['cache.start', 'cache.item.hit', 'cache.item.saved', 'cache.item.deleted'] as $event) {
            $this->hooks->addEvent($event, function (mixed $arg) use ($event): void {
                $this->events[$event][] = $arg;
            });
        }

        $this->cacheService = new CacheService(
            new EventService($this->hooks),
            new FilterService($this->hooks),
            $this->pool
        );

    }

    private function invalidKeyException(): InvalidArgumentException
    {
        return new class extends Exception implements InvalidArgumentException {
        };
    }

    /**
     * @return CacheItemInterface&MockObject
     */
    private function createItem(bool $is_hit = true, mixed $value = null): CacheItemInterface
    {

        $item = $this->createMock(CacheItemInterface::class);
        $item->method('isHit')->willReturn($is_hit);
        $item->method('get')->willReturn($value);
        $item->method('set')->willReturnSelf();
        $item->method('expiresAfter')->willReturnSelf();

        return $item;

    }

    public function testStartEventIsEmitted(): void
    {
        $this->assertSame([$this->cacheService], $this->events['cache.start']);
    }

    /**
     * @throws InvalidCacheKeyException
     */
    public function testHasItem(): void
    {

        $this->pool->method('hasItem')->with('key')->willReturn(true);

        $this->assertTrue($this->cacheService->hasItem('key'));

    }

    public function testHasItemThrowsInvalidCacheKeyException(): void
    {

        $this->pool->method('hasItem')->willThrowException($this->invalidKeyException());

        $this->expectException(InvalidCacheKeyException::class);

        $this->cacheService->hasItem('invalid');

    }

    /**
     * @throws CacheDoesNotExistException
     * @throws InvalidCacheKeyException
     */
    public function testGetItemReturnsValueAndEmitsEvent(): void
    {

        $item = $this->createItem(true, 'value');
        $this->pool->method('getItem')->with('key')->willReturn($item);

        $this->assertSame('value', $this->cacheService->getItem('key'));
        $this->assertSame([$item], $this->events['cache.item.hit']);

    }

    /**
     * @throws InvalidCacheKeyException
     */
    public function testGetItemThrowsCacheDoesNotExistException(): void
    {

        $this->pool->method('getItem')->willReturn($this->createItem(false));

        try {
            $this->cacheService->getItem('key');
            $this->fail('Expected CacheDoesNotExistException');
        } catch (CacheDoesNotExistException) {
            $this->assertArrayNotHasKey('cache.item.hit', $this->events);
        }

    }

    /**
     * @throws CacheDoesNotExistException
     */
    public function testGetItemThrowsInvalidCacheKeyException(): void
    {

        $this->pool->method('getItem')->willThrowException($this->invalidKeyException());

        $this->expectException(InvalidCacheKeyException::class);

        $this->cacheService->getItem('invalid');

    }

    /**
     * @throws InvalidCacheKeyException
     */
    public function testSaveItemSetsValueAndTtlAndEmitsEvent(): void
    {

        $item = $this->createItem();
        $item->expects($this->once())->method('set')->with('value')->willReturnSelf();
        $item->expects($this->once())->method('expiresAfter')->with(60)->willReturnSelf();

        $this->pool->method('getItem')->with('key')->willReturn($item);
        $this->pool->expects($this->once())->method('save')->with($item)->willReturn(true);

        $this->assertTrue($this->cacheService->saveItem('key', 'value', 60));
        $this->assertSame([$item], $this->events['cache.item.saved']);

    }

    /**
     * @throws InvalidCacheKeyException
     */
    public function testSaveItemSavesFilteredItem(): void
    {

        $filtered = $this->createItem();

        $this->hooks->addFilter('cache.item.save', function () use ($filtered): CacheItemInterface {
            return $filtered;
        });

        $this->pool->method('getItem')->willReturn($this->createItem());
        $this->pool->expects($this->once())->method('save')->with($filtered)->willReturn(true);

        $this->assertTrue($this->cacheService->saveItem('key', 'value'));
        $this->assertSame([$filtered], $this->events['cache.item.saved']);

    }

    /**
     * @throws InvalidCacheKeyException
     */
    public function testSaveItemReturnsFalseWhenFilterDoesNotReturnItem(): void
    {

        $this->hooks->addFilter('cache.item.save', function (): string {
            return 'not an item';
        });

        $this->pool->method('getItem')->willReturn($this->createItem());
        $this->pool->expects($this->never())->method('save');

        $this->assertFalse($this->cacheService->saveItem('key', 'value'));
        $this->assertArrayNotHasKey('cache.item.saved', $this->events);

    }

    /**
     * @throws InvalidCacheKeyException
     */
    public function testSaveItemDoesNotEmitEventOnFailure(): void
    {

        $this->pool->method('getItem')->willReturn($this->createItem());
        $this->pool->method('save')->willReturn(false);

        $this->assertFalse($this->cacheService->saveItem('key', 'value'));
        $this->assertArrayNotHasKey('cache.item.saved', $this->events);

    }

    public function testSaveItemThrowsInvalidCacheKeyException(): void
    {

        $this->pool->method('getItem')->willThrowException($this->invalidKeyException());

        $this->expectException(InvalidCacheKeyException::class);

        $this->cacheService->saveItem('invalid', 'value');

    }

    /**
     * @throws InvalidCacheKeyException
     */
    public function testDeleteItemEmitsEventWithKey(): void
    {

        $this->pool->method('deleteItem')->with('key')->willReturn(true);

        $this->assertTrue($this->cacheService->deleteItem('key'));
        $this->assertSame(['key'], $this->events['cache.item.deleted']);

    }

    /**
     * @throws InvalidCacheKeyException
     */
    public function testDeleteItemDoesNotEmitEventOnFailure(): void
    {

        $this->pool->method('deleteItem')->willReturn(false);

        $this->assertFalse($this->cacheService->deleteItem('key'));
        $this->assertArrayNotHasKey('cache.item.deleted', $this->events);

    }

    public function testDeleteItemThrowsInvalidCacheKeyException(): void
    {

        $this->pool->method('deleteItem')->willThrowException($this->invalidKeyException());

        $this->expectException(InvalidCacheKeyException::class);

        $this->cacheService->deleteItem('invalid');

    }

    /**
     * @throws InvalidCacheKeyException
     */
    public function testDeleteItemsWithPrefix(): void
    {

        $this->pool->expects($this->once())->method('deleteItemsWithPrefix')->with('prefix', 100)->willReturn(true);

        $this->assertTrue($this->cacheService->deleteItemsWithPrefix('prefix', 100));

    }

    public function testDeleteItemsWithPrefixThrowsInvalidCacheKeyException(): void
    {

        $this->pool->method('deleteItemsWithPrefix')->willThrowException($this->invalidKeyException());

        $this->expectException(InvalidCacheKeyException::class);

        $this->cacheService->deleteItemsWithPrefix('');

    }

}
