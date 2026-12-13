<!--suppress ALL -->
# Changelog

All notable changes to this project will be documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.0.0/),
and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

- `[Unreleased]` for upcoming features.
- `Added` for new features.
- `Changed` for changes in existing functionality.
- `Deprecated` for soon-to-be removed features.
- `Removed` for now removed features.
- `Fixed` for any bug fixes.
- `Security` in case of vulnerabilities

## [1.2.0] - 2026.12.13

### Added

- Added tests, static analysis and GitHub Actions workflow
- Added `psr/cache` as a direct dependency

### Fixed

- Fixed `saveItem` method to return `false` if the `cache.item.save` filter does not return a `CacheItemInterface`
- Fixed inconsistent `InvalidCacheKeyException` message in `hasItem` method
- Fixed event and filter names, parameters and exceptions in documentation

## [1.1.0] - 2026.11.11

### Added

- Added `deleteItemsWithPrefix` method to `CacheService` class

## [1.0.0] - 2026.01.13

### Added

- Initial release.