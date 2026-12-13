# Cache service: CacheService class

The `Bayfront\BonesService\Cache\CacheService` class contains the following Bones services:

- [EventService](https://github.com/bayfrontmedia/bones/blob/master/docs/services/events.md) as `$this->events`
- [FilterService](https://github.com/bayfrontmedia/bones/blob/master/docs/services/filters.md) as `$this->filters`
- [CacheItemPoolInterface](https://github.com/bayfrontmedia/php-cache/blob/master/docs/interfaces/cacheitempoolinterface.md) as `$this->cacheItemPool`

Methods include:

## hasItem

Does cache contain item?

**Parameters:**

- `$key` (string)

**Returns:**

- (bool)

**Throws:**

- `Bayfront\BonesService\Cache\Exceptions\InvalidCacheKeyException`

## getItem

Get the value of the item from the cache.

If existing, the `cache.item.hit` [event](events.md) is emitted.

**Parameters:**

- `$key` (string)

**Returns:**

- (mixed)

**Throws:**

- `Bayfront\BonesService\Cache\Exceptions\CacheDoesNotExistException`
- `Bayfront\BonesService\Cache\Exceptions\InvalidCacheKeyException`

## saveItem

Save item to cache.

The [CacheItemInterface](https://github.com/bayfrontmedia/php-cache/blob/master/docs/interfaces/cacheiteminterface.md) 
is filtered by the `cache.item.save` [filter](filters.md) before being saved.
If the filter does not return a `CacheItemInterface`, the item is not saved and `false` is returned.
On success, the `cache.item.saved` [event](events.md) is emitted.

**Parameters:**

- `$key` (string)
- `$value` (mixed)
- `$ttl = null` (`DateInterval`|int|null): Expiration time for cache item. Passing `null` will remove any expiration. Integer as time in seconds.

**Returns:**

- (bool)

**Throws:**

- `Bayfront\BonesService\Cache\Exceptions\InvalidCacheKeyException`

## deleteItem

Delete item from cache.

On success, the `cache.item.deleted` [event](events.md) is emitted.

**Parameters:**

- `$key` (string)

**Returns:**

- (bool)

**Throws:**

- `Bayfront\BonesService\Cache\Exceptions\InvalidCacheKeyException`

## deleteItemsWithPrefix

Delete all items whose key begins with prefix.

No [event](events.md) is emitted.

**Parameters:**

- `$prefix` (string)
- `$batch_size = 500` (int)

**Returns:**

- (bool)

**Throws:**

- `Bayfront\BonesService\Cache\Exceptions\InvalidCacheKeyException`