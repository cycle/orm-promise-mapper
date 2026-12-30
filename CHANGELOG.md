# Changelog

## [2.1.1](https://github.com/cycle/orm-promise-mapper/compare/2.1.0...2.1.1) (2026-12-30)


### Documentation

* pin the Codecov badge link to 1.x ([#38](https://github.com/cycle/orm-promise-mapper/issues/38)) ([743760f](https://github.com/cycle/orm-promise-mapper/commit/743760fff9fe2bb16d63fb5b02d0203f7caa083b))


### Dependencies

* raise cycle/testing to ^1.0, which adds MariaDB ([8599863](https://github.com/cycle/orm-promise-mapper/commit/85998638c1577b741f1325b6303f9d667cfe7212))

## [2.1.0](https://github.com/cycle/orm-promise-mapper/compare/2.0.0...2.1.0) (2026-12-19)


### Features

* unset the relations of an entity the heap clean forgets ([#29](https://github.com/cycle/orm-promise-mapper/issues/29)) ([cda735a](https://github.com/cycle/orm-promise-mapper/commit/cda735a2014784772bf72a88a7fddaaa72c4ead1))

## [2.0.0](https://github.com/cycle/orm-promise-mapper/compare/1.1.0...2.0.0) (2026-11-21)


### ⚠ BREAKING CHANGES

* hydrate entities without laminas/laminas-hydrator ([#26](https://github.com/cycle/orm-promise-mapper/issues/26))
* the protected PromiseMapper::$hydrator property is gone.

### Features

* hydrate entities without laminas/laminas-hydrator ([#26](https://github.com/cycle/orm-promise-mapper/issues/26)) ([ede7d22](https://github.com/cycle/orm-promise-mapper/commit/ede7d22a0bd38fad1e925e58cdff23d4971ec87d))


### Bug Fixes

* skip uninitialized typed properties when extracting an entity ([ede7d22](https://github.com/cycle/orm-promise-mapper/commit/ede7d22a0bd38fad1e925e58cdff23d4971ec87d))

## [1.1.0](https://github.com/cycle/orm-promise-mapper/compare/1.0.2...1.1.0) (2026-11-21)


### Features

* require PHP 8.2 and polish the tooling ([#15](https://github.com/cycle/orm-promise-mapper/issues/15)) ([001d7cb](https://github.com/cycle/orm-promise-mapper/commit/001d7cb57a91a1f0772470a54f05b5d9088e2169))


### Documentation

* add the mutation testing badge ([4698c0c](https://github.com/cycle/orm-promise-mapper/commit/4698c0c716414b7c3e1f41f0173dff59a394e39f))
* move the Discord badge to the first row ([#16](https://github.com/cycle/orm-promise-mapper/issues/16)) ([91edc62](https://github.com/cycle/orm-promise-mapper/commit/91edc62970bc6d4fccd6838223a0dd53e547c0cf))
* restructure README with logo, badges and installation block ([#14](https://github.com/cycle/orm-promise-mapper/issues/14)) ([8cf3fc8](https://github.com/cycle/orm-promise-mapper/commit/8cf3fc8267830a6267a59f426358a6bd503790c3))


### Dependencies

* raise the minimum versions of the cycle packages ([#24](https://github.com/cycle/orm-promise-mapper/issues/24)) ([3c8a5cc](https://github.com/cycle/orm-promise-mapper/commit/3c8a5ccdbb5593a52aa74a25b2979db7ad8ebc69))
