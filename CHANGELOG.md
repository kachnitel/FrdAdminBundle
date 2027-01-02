<!-- BEGIN HEADER -->
# Changelog

All notable changes to this project will be documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.0.0/),
and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).
<!-- END HEADER -->

## [0.22.0](https://github.com/kachnitel/FrdAdminBundle/compare/v0.21.0...v0.22.0) (2027-01-02)

### ⚠ BREAKING CHANGES


##### Batch

* EntityList::supportsBatchActions() is removed, and a source ([031d3d](https://github.com/kachnitel/FrdAdminBundle/commit/031d3dcfc235c1cfd2a423350ec85b82019497f4))
* Make a delete action the only batch delete signal ([031d3d](https://github.com/kachnitel/FrdAdminBundle/commit/031d3dcfc235c1cfd2a423350ec85b82019497f4))

##### Datasource

* Let data sources run batch actions ([58c5ee](https://github.com/kachnitel/FrdAdminBundle/commit/58c5ee8abedd7e8bd0a3b659652519bff75d5346))

### Bug Fixes

* Missing variable in _DataSourceRowActions ([2e27d3](https://github.com/kachnitel/FrdAdminBundle/commit/2e27d3ecfbe54362ec0956c3a87c684a2902814c))

##### Asset-mapper

* Support Symfony 8.2 config location ([035b0d](https://github.com/kachnitel/FrdAdminBundle/commit/035b0defd93349b74b7c05a88aa88e15ed3f2232))

##### Batch-actions

* Show checkboxes when delete is disabled but another action exists ([5ade2c](https://github.com/kachnitel/FrdAdminBundle/commit/5ade2c18546bf85a7d91aa851f1ed158c1c033f1))

##### Datasource

* Render date values on show page ([e3b101](https://github.com/kachnitel/FrdAdminBundle/commit/e3b10131ae164bab510b625f5aa07288b7eec35a))
* Respect column groups on show page ([63c01b](https://github.com/kachnitel/FrdAdminBundle/commit/63c01be6f2cc65654a79291cb10e4ca3bc299c27))
* Use cell templates on show page ([4f4398](https://github.com/kachnitel/FrdAdminBundle/commit/4f43980b0b735814129b35a26441dbccae4019d5))

##### Deps

* Update ux-live components requirement to avoid relationship column dotted key issue ([c63346](https://github.com/kachnitel/FrdAdminBundle/commit/c6334645d3556b1d9a833f42f98ca670359479e0))

##### Routing

* Offer no entity routes for non-Doctrine rows ([172315](https://github.com/kachnitel/FrdAdminBundle/commit/1723152d64e9e8caed59e0b81b219676a5d0dc48))

##### Security

* Keep entity rules for unlisted data source permissions ([2575e2](https://github.com/kachnitel/FrdAdminBundle/commit/2575e2bb356baa50d21a0b04622e06c80e387fa0))
* Require list access to run data source batch actions ([b2681b](https://github.com/kachnitel/FrdAdminBundle/commit/b2681bb98a4fd0c0187d5da13961d08e8c4c1602))

##### Templates

* Show days of constructed DateInterval values ([df64c9](https://github.com/kachnitel/FrdAdminBundle/commit/df64c95e79137301ce8d396ab90fa508525f62db))
* Show JSON values as JSON ([e6e6f4](https://github.com/kachnitel/FrdAdminBundle/commit/e6e6f4ef705cd0f3d3f9bacf5a5f7debe14fdfc5))
* Stop batch actions running after Cancel ([8a8317](https://github.com/kachnitel/FrdAdminBundle/commit/8a83178aca9a8a1c8b9ad3803b5d829fa4e7056b))

### Code Refactoring

* Clean up redundant docblocks ([3f9cae](https://github.com/kachnitel/FrdAdminBundle/commit/3f9caec4fe68721c88ea5de79edda3e70c973000))
* Use kachnitel/rector-rules ([e999a7](https://github.com/kachnitel/FrdAdminBundle/commit/e999a7f946353d0d6cdeadde6b1bf609175dde67))
* Use searchColumnLabels in DoctrineDataSource ([859253](https://github.com/kachnitel/FrdAdminBundle/commit/8592539336402a0107fc821da0e41f264d602af1))

### Tests

* Add tests for unknown class string attribute lookups in AttributeHelper ([a5a989](https://github.com/kachnitel/FrdAdminBundle/commit/a5a9899100f230700596258c764149a625b69c58))
* Move route runtime tests into the test class, fix PHPStan errors ([bb1e14](https://github.com/kachnitel/FrdAdminBundle/commit/bb1e141279f4ce1e8e1c2cef5ebf5324eb6275ac))

### Documentation

* Update README ([4d2dd3](https://github.com/kachnitel/FrdAdminBundle/commit/4d2dd317a6ac352cb1111cc78e43b155e228c993))

##### Api

* Add Confirmation Dialog _ConfirmGuard.html.twig to public list ([34b4d8](https://github.com/kachnitel/FrdAdminBundle/commit/34b4d89410a92a74ca26071207fae3335ddcaf14))

##### Batch

* Describe the delete action as the batch delete signal ([bf965a](https://github.com/kachnitel/FrdAdminBundle/commit/bf965a61fdb5058015c683eced61b7503b676245))

##### Security

* List executeBatchAction as an object-auth call site ([6a4f60](https://github.com/kachnitel/FrdAdminBundle/commit/6a4f600c82f75096e5ddc5692d9e965a9a76ac63))


---

## [0.21.0](https://github.com/kachnitel/FrdAdminBundle/compare/v0.20.2...v0.21.0) (2026-12-31)

### Features


##### Docs

* Describe public api contract ([7f72b8](https://github.com/kachnitel/FrdAdminBundle/commit/7f72b8eebbed0eceb61fe6410033a82c9d62f80b))

##### Theme

* Add admin_css() with fallback to the default theme ([b9b66a](https://github.com/kachnitel/FrdAdminBundle/commit/b9b66ad7ac850b3df67f66a328bdc0cc3d1d9f56))
* Warn in debug mode when the theme lacks a macro ([7475c6](https://github.com/kachnitel/FrdAdminBundle/commit/7475c6ce46797b4713dd2bce6d3cda6c94f29402))

### Bug Fixes


##### Tests

* Keep test logger compatible with psr/log 1.x ([cc520d](https://github.com/kachnitel/FrdAdminBundle/commit/cc520d5217a36eac3a539ef888d7708a464fef67))

### Code Refactoring

* Move CSS runtime out of AdminConfigExtension ([e00fa0](https://github.com/kachnitel/FrdAdminBundle/commit/e00fa0b40ca418e09bbced348331d28c44506719))

##### Templates

* Read theme macros through admin_css() ([636321](https://github.com/kachnitel/FrdAdminBundle/commit/6363218dbe8cd445b7aa12511350d7d5d92bdba4))

##### Theme

* Render missing macros as empty instead of using Bootstrap ([99510a](https://github.com/kachnitel/FrdAdminBundle/commit/99510a3c747c165b470c0c3efc11594b0fdcb461))

### Tests


##### Theme

* Cover admin_css() fallback and template macro usage ([e36648](https://github.com/kachnitel/FrdAdminBundle/commit/e3664898214403ca679a96a5407cec6ffa859ce9))

### Documentation


##### Api

* Define public API and 1.x versioning policy ([8fac85](https://github.com/kachnitel/FrdAdminBundle/commit/8fac8543f987a9c96d091cf757d4c86cf233ed02)) *[*[*@internal*](https://github.com/internal)*]*

##### Theme

* Clarify direct macro calls fail on a missing macro ([4c4f85](https://github.com/kachnitel/FrdAdminBundle/commit/4c4f85c8a493b85014e0ef667dcef029c90711e2))
* Document admin_css() and theme compatibility ([7bc063](https://github.com/kachnitel/FrdAdminBundle/commit/7bc06320c3ebf62476e54ba607175e3fecce75d7))


---

## [0.20.2](https://github.com/kachnitel/FrdAdminBundle/compare/v0.20.1...v0.20.2) (2026-12-29)


---

## [0.20.1](https://github.com/kachnitel/FrdAdminBundle/compare/v0.20.0...v0.20.1) (2026-12-28)

### Tests


##### Coverage

* Declare used helper methods to fix risky tests ([ca2d2d](https://github.com/kachnitel/FrdAdminBundle/commit/ca2d2d8d34c9046f2bcba4d0381fbd8f0581d2c1))


---

## [0.20.0](https://github.com/kachnitel/FrdAdminBundle/compare/v0.19.2...v0.20.0) (2026-12-28)

### ⚠ BREAKING CHANGES


##### Config

* Both config keys are now rejected; GenericAdminController no longer accepts $routePrefix. ([213dd6](https://github.com/kachnitel/FrdAdminBundle/commit/213dd6f5678c389ba138d366ec0af9a248f65522))
* Remove route_prefix and enable_generic_controller ([213dd6](https://github.com/kachnitel/FrdAdminBundle/commit/213dd6f5678c389ba138d366ec0af9a248f65522))

##### Search

* Fields hidden from the list are no longer searched. ([0b04d7](https://github.com/kachnitel/FrdAdminBundle/commit/0b04d7d12ea059e7582175fe2f7efcb03b6bfe73))
* Limit global search to listed columns ([0b04d7](https://github.com/kachnitel/FrdAdminBundle/commit/0b04d7d12ea059e7582175fe2f7efcb03b6bfe73))
* Match every word and search relation columns ([b7d0e4](https://github.com/kachnitel/FrdAdminBundle/commit/b7d0e48ee2117e8e30f31e5fee418eabdd41513b))
* Multi-word terms match per word, not as one phrase. ([b7d0e4](https://github.com/kachnitel/FrdAdminBundle/commit/b7d0e48ee2117e8e30f31e5fee418eabdd41513b))

### Features


##### Search

* Include opted-in collections in global search ([b5013a](https://github.com/kachnitel/FrdAdminBundle/commit/b5013a1a3cfc545df84c2e452dfd887746847f85))

### Bug Fixes

* Import namespace for InvalidColumnPathException ([18f024](https://github.com/kachnitel/FrdAdminBundle/commit/18f0244f6a0332c7c09d6c23b33ba3fd55e32e1d))

##### Entity-list

* Validate default sort direction for unsortable columns ([0cec2f](https://github.com/kachnitel/FrdAdminBundle/commit/0cec2f55fb428085bdbe4adcfbd09c6630373698))

##### Search

* Follow explicit searchFields into object-authorized relations ([d5df6e](https://github.com/kachnitel/FrdAdminBundle/commit/d5df6e6f7db67c81d026b11fb765c896741e063a))
* Keep filtering when the term is not valid UTF-8 ([064cf9](https://github.com/kachnitel/FrdAdminBundle/commit/064cf9619f00520b79c0553ffa11896509cfa315))
* Label columns searched through sortField ([981da3](https://github.com/kachnitel/FrdAdminBundle/commit/981da3905bb24af1288fc9ae664e9f1f4e5f938e))
* Search object-authorized relations like their column filters ([4f74f9](https://github.com/kachnitel/FrdAdminBundle/commit/4f74f968f8f9d3370b1ad267ab08495cc923655a))
* Use the column filter search fields for relations ([1fa308](https://github.com/kachnitel/FrdAdminBundle/commit/1fa308d4ebd2e17255605a301e99c4fbcc87df09))

### Code Refactoring


##### Attribute-helper

* Tighten types and drop leftovers ([ea13f8](https://github.com/kachnitel/FrdAdminBundle/commit/ea13f885141326ee2356bf1bf00575d7762dcf3e))

##### Search

* Extract SearchScope, GlobalSearch and LikeExpressionBuilder ([2657b7](https://github.com/kachnitel/FrdAdminBundle/commit/2657b78960697d7a24b0b83d828e779f86b1f886))
* Read each class's column config once ([704e0d](https://github.com/kachnitel/FrdAdminBundle/commit/704e0d7c2330b7f5181a0ba58b1942fa6a8ceff8))

### Tests


##### Attribute-helper

* Declare attributes on fixtures instead of no-op stubs ([4e30f6](https://github.com/kachnitel/FrdAdminBundle/commit/4e30f648478b522825344cb7266c97b9db650542))

##### Coverage

* Cover related columns, form type resolution and form guards ([a5e1b3](https://github.com/kachnitel/FrdAdminBundle/commit/a5e1b3e99678ca22fe86594a1821dc683f788295))

##### Search

* Build EntityListQueryService through a shared factory ([02cc70](https://github.com/kachnitel/FrdAdminBundle/commit/02cc70ff71d01f9f4e766f25c464d27edd5fc974))
* Cover text filtering and object-auth parity with column filters ([e19580](https://github.com/kachnitel/FrdAdminBundle/commit/e19580cb3dc0b7e48ca1d7c6c95743a3f51d7d88))
* Declare SearchableFields and attribute usage ([2b4682](https://github.com/kachnitel/FrdAdminBundle/commit/2b4682a30778b83af1edef865558c1913ce4f22a))
* Update assertions for search help and per-word matching ([55ecbe](https://github.com/kachnitel/FrdAdminBundle/commit/55ecbee0b26aea4a3de2c398d434aca3c2332ef8))

### Documentation


##### Search

* Restore the collection opt-in example and explain the object-auth limit ([9c1cea](https://github.com/kachnitel/FrdAdminBundle/commit/9c1ceadfa733d8a7b469d292cf0065ef158d8d7f))


---

## [0.19.2](https://github.com/kachnitel/FrdAdminBundle/compare/v0.19.1...v0.19.2) (2026-12-25)

### ⚠ BREAKING CHANGES


##### Columns

* Related columns with sort, filter and search; sortable becomes sortField ([809921](https://github.com/kachnitel/FrdAdminBundle/commit/809921d310bf9275dd5c94c2d8372f3cf1c60bfe))

### Features

* Support Live Components ^3.5 ([9fb27c](https://github.com/kachnitel/FrdAdminBundle/commit/9fb27cccc17d25ac0b36f5e43e3b13ed78c350f6))

##### Columns

* Add to-one column path resolver ([7b422a](https://github.com/kachnitel/FrdAdminBundle/commit/7b422a900430796ed416b744ee72ad0fd9ea0f42))

##### Security

* Check column permissions along paths ([04fc39](https://github.com/kachnitel/FrdAdminBundle/commit/04fc39ccb41511a2cce9724bf11b89dd1e9c8f2a))

### Performance Improvements


##### Columns

* Batch-load related entities for each list page ([669fdb](https://github.com/kachnitel/FrdAdminBundle/commit/669fdb915c1a089fdbb33c90841e89964f8d56a7))

### Bug Fixes


##### Columns

* Read related values through unloaded proxies ([42e601](https://github.com/kachnitel/FrdAdminBundle/commit/42e60158289ecf938562c99604b1e4015fdbcf6e))

### Code Refactoring


##### Columns

* Inject related column services, fix phpstan and phpmd ([e90478](https://github.com/kachnitel/FrdAdminBundle/commit/e9047886bdbd81ba70eaf6801b786b4b929a3da1))

### Tests


##### Columns

* Cover permissions, templates, URL state and query count ([794375](https://github.com/kachnitel/FrdAdminBundle/commit/7943755620fa8ecc27073ca6165f0320c1623e84))
* Cover related columns and sortField ([cf2335](https://github.com/kachnitel/FrdAdminBundle/commit/cf233584c7e96e619c5b4ed68fdd6445a888d3ad))

### Documentation


##### Columns

* Describe related columns in filter, template and config guides ([43c977](https://github.com/kachnitel/FrdAdminBundle/commit/43c977d99a4a9c30749b99557ad0a4975f1690aa))
* Document related columns and sortField ([258ded](https://github.com/kachnitel/FrdAdminBundle/commit/258ded5affa25841958b0caf19de98158594c93a))


---

## [0.19.1](https://github.com/kachnitel/FrdAdminBundle/compare/v0.19.0...v0.19.1) (2026-12-25)

### Features

* Add optional filter/sort parameters to admin_collection_url ([0d94ad](https://github.com/kachnitel/FrdAdminBundle/commit/0d94ada4839c7f0b7aec289b28e645ffff1940fe))

##### Ci

* Add MariaDB to the database test in CI ([d93951](https://github.com/kachnitel/FrdAdminBundle/commit/d93951371a3409b42a47653498988aa4ebdddccd))

##### Tests

* Add QueryCompatibilityDatabaseTest ([df3717](https://github.com/kachnitel/FrdAdminBundle/commit/df3717c56216354af1626599427baf148670b5fe))

### Bug Fixes

* Fall back to default sort direction on invalid parameter ([5cf4f0](https://github.com/kachnitel/FrdAdminBundle/commit/5cf4f080969a1690729a2af237ce4870a76aa4eb))

##### Dependency

* Update EntityComponentsBundle to fix empty value on inline edit ([6860ca](https://github.com/kachnitel/FrdAdminBundle/commit/6860ca55bf4b5aa6309ef8ec2da937e48b54bfe3))

### Code Refactoring

* Extract shared logic from AdminAction Providers to parent ([3e01f5](https://github.com/kachnitel/FrdAdminBundle/commit/3e01f512851f6b1e7965f51747e22b9f3a14bdb4))

### Tests


##### Inline-edit

* Add regression test for relationship edit losing value ([a91ab1](https://github.com/kachnitel/FrdAdminBundle/commit/a91ab145a2b37d87f9cb141ed48ea7ee86213cee))
* Assert selectedId is dehydrated into live props ([6e4d78](https://github.com/kachnitel/FrdAdminBundle/commit/6e4d78aaebd539209ce523fee12268a16b975691))
* Reproduce relationship edit loss through EntityList ([9f72b3](https://github.com/kachnitel/FrdAdminBundle/commit/9f72b324df1f69f222bfb1b51ba21cd6cad67b57))

### Documentation

* Improve docs on admin_collection_url ([2ce7e7](https://github.com/kachnitel/FrdAdminBundle/commit/2ce7e79a9144cdb79435eb175dc328786cde5c73))


---

## [0.19.0](https://github.com/kachnitel/FrdAdminBundle/compare/v0.18.1...v0.19.0) (2026-12-22)

### ⚠ BREAKING CHANGES


##### Attribute

* Remove deprecated string form of ColumnPermission [#24](https://github.com/kachnitel/FrdAdminBundle/issues/24) ([44ecb9](https://github.com/kachnitel/FrdAdminBundle/commit/44ecb9602ba86126f31fbb50d69791911d4e07bf))

##### Forms

* Keep excludeColumns off generated forms [#[Admin(excludeColumns)]](https://github.com/kachnitel/FrdAdminBundle/issues/[Admin(excludeColumns)]), [#[AdminColumn(editable:](https://github.com/kachnitel/FrdAdminBundle/issues/[AdminColumn(editable:) ([582bc4](https://github.com/kachnitel/FrdAdminBundle/commit/582bc43ec0f5f1d1353541de6040bbf850183f32))
* Properties in #[Admin(excludeColumns)] are no longer on the generated New/Edit form unless marked #[AdminColumn(editable: true)]. ([582bc4](https://github.com/kachnitel/FrdAdminBundle/commit/582bc43ec0f5f1d1353541de6040bbf850183f32))

##### Show

* Hide excludeColumns on the show page [#[Admin(excludeColumns)].](https://github.com/kachnitel/FrdAdminBundle/issues/[Admin(excludeColumns)].) ([ce7ec7](https://github.com/kachnitel/FrdAdminBundle/commit/ce7ec75350a9867f1ba293eff605714bf14ccd31))
* The show page and admin_get_entity_data()/admin_get_entity_columns() no longer return properties listed in #[Admin(excludeColumns)]. ([ce7ec7](https://github.com/kachnitel/FrdAdminBundle/commit/ce7ec75350a9867f1ba293eff605714bf14ccd31))

### Features


##### Docs

* Add jscpd badge to readme ([e22448](https://github.com/kachnitel/FrdAdminBundle/commit/e2244820107659b47480f59cd92e1b4c5a6135b4))

##### Tests

* Add missing ADMIN_ARCHIVE to AdminEntityVoterTest ([712b60](https://github.com/kachnitel/FrdAdminBundle/commit/712b60cc5a4cf9180966009ab083996da522b77a))
* Simplify template override testing [#26](https://github.com/kachnitel/FrdAdminBundle/issues/26) ([e3d8f2](https://github.com/kachnitel/FrdAdminBundle/commit/e3d8f295a7e138ddce2ce53b198d97c428ecc271))

### Bug Fixes

* Immutable Doctrine date/time types missing from filter auto-detection [#18](https://github.com/kachnitel/FrdAdminBundle/issues/18) ([2ca31d](https://github.com/kachnitel/FrdAdminBundle/commit/2ca31d45616cbd15f371ff103ce2b623f27d1e27))

##### Datasource

* Pass repositoryMethod through DoctrineDataSource and throw when repositoryMethod does not exist ([6d6ac8](https://github.com/kachnitel/FrdAdminBundle/commit/6d6ac85f5587ad34f3e071c5e088be4e3a52f3f1))

##### Filters

* Auto-detect relation search field in label display order ([4f3fad](https://github.com/kachnitel/FrdAdminBundle/commit/4f3fadde83c661e7b8b2e0b33379b92d925e3fcf))

##### Tests

* Allow Stubby Mocks in EditableEvaluatorTest ([477da6](https://github.com/kachnitel/FrdAdminBundle/commit/477da62061bcbe2da88ed6f6f3b02001e78122a3))
* Mocks and notices in BatchActionRuntimeTest ([3f79e1](https://github.com/kachnitel/FrdAdminBundle/commit/3f79e14c7cfe944d55c0d3a3f9cec633013a11dc))

### Code Refactoring

* Deduplicate entity label generation [#19](https://github.com/kachnitel/FrdAdminBundle/issues/19) ([87b18c](https://github.com/kachnitel/FrdAdminBundle/commit/87b18c17d8f5a9f77c685924e7c5a6a9b1e4d544))
* Deduplicate shared code ([99b06d](https://github.com/kachnitel/FrdAdminBundle/commit/99b06db2e769f191390143bcf7b8424138128ce8))
* EntityList::getEntities class complexity break down ([263027](https://github.com/kachnitel/FrdAdminBundle/commit/263027f510188808bc3631a14e7d29aeb06c9a3d))

##### Command

* Move admin config rows out of displayAdminConfiguration ([907043](https://github.com/kachnitel/FrdAdminBundle/commit/9070436b5e5703f115d1bfef7c34ae64016c2d64))
* Reuse search field priority in admin:debug:filters ([8a047c](https://github.com/kachnitel/FrdAdminBundle/commit/8a047ca2cea57ace6e9eab2d870392a8b6d47b22))

##### Controller

* Extract archive flow into ArchiveActionTrait ([4eddc6](https://github.com/kachnitel/FrdAdminBundle/commit/4eddc684626be4eb10471f4c65a1f8b0b2b86571))

##### Editability

* Share AdminColumnEditableEvaluator with AdminColumnEditabilityResolver ([04ac52](https://github.com/kachnitel/FrdAdminBundle/commit/04ac52fdcb644beefc902b93d74f0c7e4cc0136b))

##### Forms

* Extract DynamicFormOptionsFactory for entity form components [#21](https://github.com/kachnitel/FrdAdminBundle/issues/21) ([6a3761](https://github.com/kachnitel/FrdAdminBundle/commit/6a37618d8ae321625ed978cbc00f05a5c6f0b4dc))

##### Jscpd

* Deduplicate DI condition evaluation ([c4b98c](https://github.com/kachnitel/FrdAdminBundle/commit/c4b98cf6a5b0b7d52ea510eb2d591abccba0a144))

##### Phpmd

* Resolve complexity, coupling and method-count violations ([f528cb](https://github.com/kachnitel/FrdAdminBundle/commit/f528cb861a3f986c0f99fc0d87a354f170e3aa7b))

##### Utils

* Consolidate entity slug generation into Text::slugify() [#14](https://github.com/kachnitel/FrdAdminBundle/issues/14) ([fe8d56](https://github.com/kachnitel/FrdAdminBundle/commit/fe8d562af12e3bc8cd61eb2139dd0a8b9b12b515))
* Consolidate scalar coercion into ObjectHelper::stringify() [#15](https://github.com/kachnitel/FrdAdminBundle/issues/15) ([9e5c68](https://github.com/kachnitel/FrdAdminBundle/commit/9e5c684f9e56b33f3234f388fc02236030ad6a8d))
* Consolidate short class name onto ReflectionClass::getShortName() [#20](https://github.com/kachnitel/FrdAdminBundle/issues/20) ([3ddbe6](https://github.com/kachnitel/FrdAdminBundle/commit/3ddbe66477a1426eab113d732c2ba11dfeca4f42))

### Tests


##### Attribute,datasource

* Use data providers in ColumnFilter and ColumnMetadata tests ([bb5fcb](https://github.com/kachnitel/FrdAdminBundle/commit/bb5fcb2c7d7e36ac824f87650e3c3397320ef2f9))

##### Datasource

* Use data providers in FilterMetadataTest ([f064b0](https://github.com/kachnitel/FrdAdminBundle/commit/f064b0b9357c330df9ec65aad7bbf47ea5fe61d0))
* Use data providers in PaginatedResultTest ([498f98](https://github.com/kachnitel/FrdAdminBundle/commit/498f98ef5fc56311e73c9ba83abf023a4584ac5b))

##### Filter

* Use data provider for DateRangeFilter compact button labels ([bc3628](https://github.com/kachnitel/FrdAdminBundle/commit/bc3628c79807f42f4b97eb4e0867709ee2af69fe))

##### Filters

* Use a bare relation fixture for search field auto-detection ([f3ebd4](https://github.com/kachnitel/FrdAdminBundle/commit/f3ebd42119ec1a35044eece5d94da789e8e08021))

##### Forms

* Remove dead AutoEntityForm and password-guessing scaffolding (closes #25) ([c0e4af](https://github.com/kachnitel/FrdAdminBundle/commit/c0e4af22e07f8e8670472883f573a52865765902))

##### Inline-edit

* Tag EntityListEditTest and tidy group names ([199488](https://github.com/kachnitel/FrdAdminBundle/commit/199488b7965be3e8fb53d8c01cbb04801732cc46))

##### Security

* Drop duplicate AdminEntityVoter tests already covered by providers ([eae2e7](https://github.com/kachnitel/FrdAdminBundle/commit/eae2e7eb605949c7bc9cfb5f63194c45d8e8e549))
* Use data providers in ColumnPermissionServiceTest ([428b26](https://github.com/kachnitel/FrdAdminBundle/commit/428b26e1df57d81a03fb4b5d44c91d765c7e63f2))

### Documentation

* Add AdminEntityDataRuntime >0.18 constructor change to UPGRADE.md ([7151cd](https://github.com/kachnitel/FrdAdminBundle/commit/7151cd1289877de412fb70ccc1d30959db05f62e))

##### Column-permission

* Drop unenforced ADMIN_DELETE from service docblock ([a2b5db](https://github.com/kachnitel/FrdAdminBundle/commit/a2b5db19bf83a1659824bdfcdcf9fc33ee144d1f))

##### Inline-edit

* Correct AdminColumn vs ColumnPermission comparison ([4285d6](https://github.com/kachnitel/FrdAdminBundle/commit/4285d699a27240ba6d74e166642543dbf865e4f4))


---

## [0.18.1](https://github.com/kachnitel/FrdAdminBundle/compare/v0.18.0...v0.18.1) (2026-12-12)

### Bug Fixes


##### Filters

* Make list filtering case-insensitive ([2a44f2](https://github.com/kachnitel/FrdAdminBundle/commit/2a44f2e5d2e7fc55c3a779f1fc64daf3145b01b3))


---

## [0.18.0](https://github.com/kachnitel/FrdAdminBundle/compare/v0.17.0...v0.18.0) (2026-12-10)

### ⚠ BREAKING CHANGES

* Add AdminFormTypeResolver; show permissions in debug command ([7ca481](https://github.com/kachnitel/FrdAdminBundle/commit/7ca4819a067764a34ecf6268aa2aa1fe8ec7bbd4))

### Features

* Allow DI tuple in #[AdminColumn(editable: [{class}, {method}])] ([30277b](https://github.com/kachnitel/FrdAdminBundle/commit/30277b5fbb3b41e4bc5f4a6533714f269c06da78))

### Bug Fixes


##### Dependency

* Update EntityComponentsBundle to fix empty value on inline edit ([4851de](https://github.com/kachnitel/FrdAdminBundle/commit/4851dedb5f59a9e9a16c3371512bc4e04035a837))

##### Filters

* Cast non-text fields to text for LIKE on relation, collection and json filters ([240d82](https://github.com/kachnitel/FrdAdminBundle/commit/240d82a22ac148fada8e74b68b5164d1c0978d96))

##### Inline-edit

* Don't offer string editor for JSON/array columns ([510a9c](https://github.com/kachnitel/FrdAdminBundle/commit/510a9ce7c2d8d927a68677c8f1fb93564e298205))

##### Tests

* Fix metadata mock in AdminEntityInfoRuntimeTest ([56cff7](https://github.com/kachnitel/FrdAdminBundle/commit/56cff7c569aae5146c7f98180c84c184c146fd8c))
* New UsesClass in column permission editability resolver test ([5ef631](https://github.com/kachnitel/FrdAdminBundle/commit/5ef631599ac260fe1f994542b0100b8df238fa09))


---

## [0.17.0](https://github.com/kachnitel/FrdAdminBundle/compare/v0.16.3...v0.17.0) (2026-11-29)

### ⚠ BREAKING CHANGES


##### Templates

* Page template overrides per entity and data source [#[Admin(templates:](https://github.com/kachnitel/FrdAdminBundle/issues/[Admin(templates:) ([b36b07](https://github.com/kachnitel/FrdAdminBundle/commit/b36b07387edbd1f0670145bbb2b25cd1c8045c85))


---

## [0.16.3](https://github.com/kachnitel/FrdAdminBundle/compare/v0.16.2...v0.16.3) (2026-11-13)

### Features


##### Tests

* Improve archive coverage ([c21d76](https://github.com/kachnitel/FrdAdminBundle/commit/c21d761c673ee30d84ab703132502fc3d7fac487))
* Improve command coverage ([bf09a8](https://github.com/kachnitel/FrdAdminBundle/commit/bf09a82a12351f65537ce691473ec375c6acbf8a))

### Bug Fixes

* Recognize Doctrine data source when used with dataSourceId ([f64d26](https://github.com/kachnitel/FrdAdminBundle/commit/f64d268ce72bb3a0f51d59eb7706728bcd4f40e4))
* Remove dead "dashboard_route" config ([03c571](https://github.com/kachnitel/FrdAdminBundle/commit/03c571940a36ae092f2a2f05f69f1a3851476fd1))

### Code Refactoring


##### Accessibility

* Remove duplicate voter mapping ([fafdb6](https://github.com/kachnitel/FrdAdminBundle/commit/fafdb6f064353563fc90887e432de01a1be42799))

### Tests


##### Bundle

* Cover asset-mapper prepend and availability checks ([55b063](https://github.com/kachnitel/FrdAdminBundle/commit/55b06352cadd9dfc9981650eaa72a3719945848b))


---

## [0.16.2](https://github.com/kachnitel/FrdAdminBundle/compare/v0.16.1...v0.16.2) (2026-11-12)

### Features


##### Security

* Disable admin route with #[Admin(permissions: ['new' => false])] ([7fee8a](https://github.com/kachnitel/FrdAdminBundle/commit/7fee8aef8d78f7cad475108a4c52457dd2da6a33))


---

## [0.16.1](https://github.com/kachnitel/FrdAdminBundle/compare/v0.16.0...v0.16.1) (2026-11-11)

### Features

* Enhance RowActionExpressionLanguage with debug logging and expression error handling ([7e75ab](https://github.com/kachnitel/FrdAdminBundle/commit/7e75abd39a58454a552642ef203a077aa63e7f47))

### Bug Fixes


##### Docs

* Replace obsolete Action condition examples ([9cc1f3](https://github.com/kachnitel/FrdAdminBundle/commit/9cc1f33caa1777a21a3d1bbc35dfff7c0adfc99e))

### Code Refactoring


##### Di

* Remove unused KachnitelAdminExtension and Configuration ([3130ee](https://github.com/kachnitel/FrdAdminBundle/commit/3130ee7834719cfdd3c0bc711e0f6e08df0b64c4))

##### Filter

* Remove unused legacy Filter classes ([1385ff](https://github.com/kachnitel/FrdAdminBundle/commit/1385ff1fc71b2ed725134427a0cb6e397b9e2722))

### Tests

* EntityHelper util test ([8d8894](https://github.com/kachnitel/FrdAdminBundle/commit/8d8894a4a2bba23e5351b2c2e443c054755a4d72))

### Documentation

* Clean up AI refactor notes ([59bc53](https://github.com/kachnitel/FrdAdminBundle/commit/59bc537d9fbac9d633ad382c25eb99994182473b))


---

## [0.16.0](https://github.com/kachnitel/FrdAdminBundle/compare/v0.15.0...v0.16.0) (2026-11-10)

### ⚠ BREAKING CHANGES


##### Editability

* Follow dynamic-form-bundle canEdit() -> canShow() rename ([164653](https://github.com/kachnitel/FrdAdminBundle/commit/16465395727a2dfe15c8f9e47c82b53d6f1224c8))

##### Form

* Editable: false no longer removes the field from the form. ([b12997](https://github.com/kachnitel/FrdAdminBundle/commit/b12997fe496ebda5946be26f8dd2641971468776))
* Editable no longer hides fields; false renders read-only ([b12997](https://github.com/kachnitel/FrdAdminBundle/commit/b12997fe496ebda5946be26f8dd2641971468776))

### Features

* Introduce column permission handling for forms and data visibility ([95b7ad](https://github.com/kachnitel/FrdAdminBundle/commit/95b7ad47312f3c2859a57f27618ee4bde79f97ef))
* Read only form fields in dynamic form; respect ColumnPermission ([07ab93](https://github.com/kachnitel/FrdAdminBundle/commit/07ab93e4ded65e192a1e7806c6c74849cf08a368))

##### Form

* Render false editable expressions read-only instead of removing the field ([58338a](https://github.com/kachnitel/FrdAdminBundle/commit/58338a604f988f229c0d29b261858af8b1977157))
* Warn in debug when a column permission blocks entity creation ([d4d1c6](https://github.com/kachnitel/FrdAdminBundle/commit/d4d1c6b7d8f7b7275871dfb7344863463d76b766))

### Bug Fixes

* Show correct entity label in _preview template ([097bcb](https://github.com/kachnitel/FrdAdminBundle/commit/097bcb5108a330bca70954e6df19d40f5d6fc41e), [316f25](https://github.com/kachnitel/FrdAdminBundle/commit/316f2507ad48d09e633c21bb95b6824c6604cfff))

##### Dialog

* Close dialogs before Turbo cache snapshots ([b0a181](https://github.com/kachnitel/FrdAdminBundle/commit/b0a18191140b2a16bc9943102239662b4f641697))

##### Security

* Apply target-class ColumnPermission to relation and collection filters ([f005cd](https://github.com/kachnitel/FrdAdminBundle/commit/f005cdf69cdbb442acb9e0ed9876adac353aa1e5))
* Fail closed for an unknown class in ColumnPermissionService ([d8629b](https://github.com/kachnitel/FrdAdminBundle/commit/d8629b4d38a6752e415ae39ffab756c58a355a08))
* Keep ADMIN_SHOW-denied columns out of list sort, filters and search ([18b589](https://github.com/kachnitel/FrdAdminBundle/commit/18b589f2c1653230711225e5de551b7bb1283068))
* See attributes on private properties of parent classes ([85f84a](https://github.com/kachnitel/FrdAdminBundle/commit/85f84a36a280d84720a194da222c5b223b7b1575))

##### Tests

* Mising UsesClass(ObjectHelper) in AdminColumnEditabilityResolverColumnPermissionTest ([7e5e2d](https://github.com/kachnitel/FrdAdminBundle/commit/7e5e2d59bf70b4ac7fc7c1c51124612aa0638905))

### Code Refactoring


##### Form

* Enforce ColumnPermission via editability resolver ([2357bd](https://github.com/kachnitel/FrdAdminBundle/commit/2357bd926705ba32890ec041339be919ab97a1e2))
* Split ColumnPermissionFormExtension to cut complexity ([eaaf5b](https://github.com/kachnitel/FrdAdminBundle/commit/eaaf5bb214bda22484c63c6a90723f7dcc0faef5))

##### Security

* Decide column permission in EntityListQueryService ([c6a08d](https://github.com/kachnitel/FrdAdminBundle/commit/c6a08d3b60c64a9ead1d479f62e44e1df3234b2c))
* Extract ListQueryColumnGuard from EntityListQueryService ([9500f7](https://github.com/kachnitel/FrdAdminBundle/commit/9500f7f0c3a2b9950c3e2236787b6c1b196f75a4))
* Share SHOW+EDIT column check via ColumnPermissionService ([febbc4](https://github.com/kachnitel/FrdAdminBundle/commit/febbc4281227d846897673c53f96a42aa1b16e28))

### Tests


##### Column-permission

* Give association filter test a real Expr builder ([d790be](https://github.com/kachnitel/FrdAdminBundle/commit/d790be8921eaa1f27c8399bf7fadb52e792bbe1a))
* Use a SHOW-restricted expression column for the removal case ([96bb1f](https://github.com/kachnitel/FrdAdminBundle/commit/96bb1f05bc63c4f1ab7eb085f1a87f20d88261d7))
* Wiring, expression precedence, inline form; guard missing class ([73e10a](https://github.com/kachnitel/FrdAdminBundle/commit/73e10a79a6b64517d9248b62981b4d9d3fc4e660))

##### Form

* Authenticate rendered-form tests with actingAs ([ff125e](https://github.com/kachnitel/FrdAdminBundle/commit/ff125e9590519f6ea18e4b5714d5bcf007506cbd))
* Avoid unmanaged entity as EntityType initial data ([a9a77b](https://github.com/kachnitel/FrdAdminBundle/commit/a9a77b7c5ceab6aec92528dda02605419069fe57))
* Cover ColumnPermission on associations and collection rows ([a5d02a](https://github.com/kachnitel/FrdAdminBundle/commit/a5d02a08f7d69a867df8306b8a2098afde1f0391))
* Render tests for + Add guard and disabled collection buttons ([a0c060](https://github.com/kachnitel/FrdAdminBundle/commit/a0c060a5d7cbbdd70311a89a21c7c10251b6c9a3))

### Documentation

* Extract custom admin preference storage into dedicated guide ([861d59](https://github.com/kachnitel/FrdAdminBundle/commit/861d59dfc31ae33574592456b056470c58c59ed0))
* Note ColumnPermission custom form limitation ([d13fd0](https://github.com/kachnitel/FrdAdminBundle/commit/d13fd0f9bf7799be92e5d68351a06905a1969244))
* Trim editable/ColumnPermission notes, drop upgrade entry ([76a526](https://github.com/kachnitel/FrdAdminBundle/commit/76a5268f0d0039466c1e222449e9b945b8d32acc))

##### Column-permission

* Array form, formComponent scope, nested behaviour ([83d168](https://github.com/kachnitel/FrdAdminBundle/commit/83d168d245bcf81d4624f5db9e8dad39498499a1))
* Dedupe creation guidance, document query enforcement ([3d1fc7](https://github.com/kachnitel/FrdAdminBundle/commit/3d1fc752ebabaea74bbc6931863494a525da4dfd))


---

## [0.15.0](https://github.com/kachnitel/FrdAdminBundle/compare/v0.14.3...v0.15.0) (2026-10-24)

### Features


##### Collection

* Show inline dialog with embedded EntityList for collections ([361a5b](https://github.com/kachnitel/FrdAdminBundle/commit/361a5bddb2eca45bc6e7a4d73d5e66e25d52874b))

##### Tests

* Improve BatchAction & ColumnPermission coverage ([60a8f9](https://github.com/kachnitel/FrdAdminBundle/commit/60a8f9ed15b320761a8c01c9859991818d8007a7))
* Improve EntityList coverage ([60c06e](https://github.com/kachnitel/FrdAdminBundle/commit/60c06ea0dbf381a0d9b8cb96c5b66fe1353f7868))

### Documentation


##### Auth

* Document wiring ObjectAuthorizationChecker outside the container ([4f1d8d](https://github.com/kachnitel/FrdAdminBundle/commit/4f1d8da801b8d3ae4bf2b91c0de73ebf615195af))


---

## [0.14.3](https://github.com/kachnitel/FrdAdminBundle/compare/v0.14.2...v0.14.3) (2026-10-20)

### Features

* Descriptive Page title in admin pages ([296350](https://github.com/kachnitel/FrdAdminBundle/commit/296350742790de4f0494c1dac474a8a3e36cb53c))

### Bug Fixes


##### Docs

* Add missing Admin::$formComponent in docblock ([8d918c](https://github.com/kachnitel/FrdAdminBundle/commit/8d918c22131f62738240ef9d1c8f811b93c6e312))


---

## [0.14.2](https://github.com/kachnitel/FrdAdminBundle/compare/v0.14.1...v0.14.2) (2026-10-20)


---

## [0.14.1](https://github.com/kachnitel/FrdAdminBundle/compare/v0.14.0...v0.14.1) (2026-09-09)

### Features

* Enhance SaveButton with status feedback and unsaved changes tracking ([c6f144](https://github.com/kachnitel/FrdAdminBundle/commit/c6f14468db00db0c869f5b02ec0c5005a913bbd3))
* Handle denied form saves with themed alerts ([a66f34](https://github.com/kachnitel/FrdAdminBundle/commit/a66f34888627f53257483d1ac722f959815b7170))


---

## [0.14.0](https://github.com/kachnitel/FrdAdminBundle/compare/v0.13.1...v0.14.0) (2026-09-08)

### ⚠ BREAKING CHANGES


##### Deps

* Remove unresolvable 6.4 support ([624020](https://github.com/kachnitel/FrdAdminBundle/commit/624020855ba5cce14ac6b55710a595d14e85c5b6))

### Features


##### Auth

* Implement object-level authorization for inline editing and enhance related documentation ([749121](https://github.com/kachnitel/FrdAdminBundle/commit/749121bd491788e2374c9bcc6baa2c9a3190fa1d))
* Implement shared skip-on-deny logic for batch actions and enhance object-level authorization documentation ([150d21](https://github.com/kachnitel/FrdAdminBundle/commit/150d21dc6de296ac8286c7d2221bf9b28f2a2c23))

##### Tests

* Add missing Integration test for DI wiring of RowActionVisibilityChecker ([b2fcbf](https://github.com/kachnitel/FrdAdminBundle/commit/b2fcbff9ecd3ca257faf22530dcda763c3b02cf1))

### Bug Fixes

* Check CSRF before auth & skip restricted rows in batch actions ([af0bae](https://github.com/kachnitel/FrdAdminBundle/commit/af0baedeb1fab29ebd43b8df2e562e0063e98480))
* Move new $enableObjectAuth param in Admin to the end ([cad62f](https://github.com/kachnitel/FrdAdminBundle/commit/cad62faebb728362c79f011d27a2bc7c64462924))
* Obsolete docs and camel case in `isEnableObjectAuth()` call ([52ad13](https://github.com/kachnitel/FrdAdminBundle/commit/52ad130612331c1cb3c22cefab1747de66326155))

##### Form

* Guard against uninitialized ObjectAuthorizationChecker in doSubmitForm() ([88bb1f](https://github.com/kachnitel/FrdAdminBundle/commit/88bb1f1323e3b6fcedc001d1f8c22211e79fc2dd))

### Code Refactoring

* Do not use #[Required] in Controller init; more readable exception on uninitialized AdminFormSaveTrait ([d80111](https://github.com/kachnitel/FrdAdminBundle/commit/d80111c0705e3ebb5c4c03f5835f30e5e0ff081e))

##### Tests

* Replace willReturnMap with willReturnCallback for entity repository mocks ([865546](https://github.com/kachnitel/FrdAdminBundle/commit/865546be1a782c7a1bba6e89f7ecaad8e1c85991))

### Documentation

* Mention lack of Intl support in docs ([6c8713](https://github.com/kachnitel/FrdAdminBundle/commit/6c8713373ce4b559f42ea33cf9e914caa80b2131))

##### Upgrade

* Document EntityListBatchService::batchDelete() return type change and enableObjectAuth requirements ([8481c8](https://github.com/kachnitel/FrdAdminBundle/commit/8481c82bfb866be3f313db4587f00e6a2dc28771))


---

## [0.13.1](https://github.com/kachnitel/FrdAdminBundle/compare/v0.13.0...v0.13.1) (2026-08-25)

### Bug Fixes


##### Docs

* Stale property access examples in ROW_ACTIONS/INLINE_EDIT ([de9711](https://github.com/kachnitel/FrdAdminBundle/commit/de9711386c5dec9696ac46c0c7b546fbff5d38a7))


---

## [0.13.0](https://github.com/kachnitel/FrdAdminBundle/compare/v0.12.0...v0.13.0) (2026-08-23)

### ⚠ BREAKING CHANGES

* Remove the kachnitel/entity-expression-language dependency and use Symfony's ([4e52ab](https://github.com/kachnitel/FrdAdminBundle/commit/4e52ab72ea6cda2bb10e5a4b4c14ba907fbdde7b))
* Replace entity expression language with Symfony native evaluator ([4e52ab](https://github.com/kachnitel/FrdAdminBundle/commit/4e52ab72ea6cda2bb10e5a4b4c14ba907fbdde7b)) *[*[*@see*](https://github.com/see)*]*

### Features

* Introduce AdminFormComponentInterface and refactor form components for better composition ([5863cb](https://github.com/kachnitel/FrdAdminBundle/commit/5863cb72d5f7f60fbe5dfa29718bdf080dd2863b))

##### DX

* Simplify EntityList parameters - make entityClass optional ([6c8854](https://github.com/kachnitel/FrdAdminBundle/commit/6c88549edca51a2470fdcc2446e031355470e348))

##### Forms

* Redirect to "edit" when a new entity is saved ([6c27d2](https://github.com/kachnitel/FrdAdminBundle/commit/6c27d22766977a1e9f450ffede01557d0c2ca4c6))

##### Tests

* Add regression tests for optional date field handling in new entity save flow ([facf4a](https://github.com/kachnitel/FrdAdminBundle/commit/facf4a15d3660e9ee4a9d0a8d42dc6ff1372b313))

### Bug Fixes


##### Docs

* Use <TData> template in InlineEntityForm ([8bb102](https://github.com/kachnitel/FrdAdminBundle/commit/8bb102f85e3532ea7c18356e6eb24ed6e9c3851b))

##### Entity-list

* Resolve entity class before archive rendering ([4adbc6](https://github.com/kachnitel/FrdAdminBundle/commit/4adbc6307bfb8f26aafd724c5e3d12cc3aeb5a5e))

##### Tests

* Add regression test for loading: "lazy" requirement in inline-add dialog ([fba45a](https://github.com/kachnitel/FrdAdminBundle/commit/fba45a737d94681aa794d69aef0fb476d2693815)) *[*[*@see*](https://github.com/see)*]*
* Missed UsesClass in tests touching updated RowActionExpressionLanguage ([b7e41a](https://github.com/kachnitel/FrdAdminBundle/commit/b7e41ab5dcb5df06ccbf84cda0b326d5ae71334f))

### Code Refactoring

* AdminFormSaveTrait over inheritance in AdminEntityForm ([bd97c2](https://github.com/kachnitel/FrdAdminBundle/commit/bd97c23f325e0a4ef4a36b100ed1fcb740fb03eb))

### Documentation

* Clean up UPGRADE files ([3ebb15](https://github.com/kachnitel/FrdAdminBundle/commit/3ebb15cd5e47a924a95fac13f4a19e0af014db59))
* Remove obsolete comments from compiler passes ([61d0d3](https://github.com/kachnitel/FrdAdminBundle/commit/61d0d3f5ed9e80840d773d541f5688bbed248de8))
* Review and update docs ([506cd9](https://github.com/kachnitel/FrdAdminBundle/commit/506cd90dbacdfb8c7046cd3301aeb7fb7f7ee390))
* Shorter and objective COMPARISON.md ([ede54b](https://github.com/kachnitel/FrdAdminBundle/commit/ede54bb7b58a16b0be10442054ce6f6f32691018))


---

## [0.12.0](https://github.com/kachnitel/FrdAdminBundle/compare/v0.11.0...v0.12.0) (2026-07-24)

### Features

* Add phpstan-require-implements to BatchActionTrait ([2c735d](https://github.com/kachnitel/FrdAdminBundle/commit/2c735de03e1652710bb56ab6af3d5ca290fa5931))
* Add QA badges to readme ([be6a28](https://github.com/kachnitel/FrdAdminBundle/commit/be6a28721c647844eb75eb285419bc589440e288))
* Form save btn component with visual feedback ([d81864](https://github.com/kachnitel/FrdAdminBundle/commit/d8186427f6a515a2006accd1dab06dbc4c900507))
* Inline "New entity" form ([356235](https://github.com/kachnitel/FrdAdminBundle/commit/356235418acfda8727e28182709bf7128f6891aa))
* Lazy load JS controllers ([2cd71e](https://github.com/kachnitel/FrdAdminBundle/commit/2cd71e2bb2739822baa6668316a1e5ec76563773))
* Re-add admin_is_action_visible twig function ([c5ec75](https://github.com/kachnitel/FrdAdminBundle/commit/c5ec75afd4dbd11a5d0c3cb34a1528a85f944613))
* Support nested relationship in ColumnFilter configuration ([2401a9](https://github.com/kachnitel/FrdAdminBundle/commit/2401a9899249ca728bad55c42fc61fcd164314c3))
* Update dynamic-form-bundle to 0.0.2 to support conventional field type guessing ([2a1f20](https://github.com/kachnitel/FrdAdminBundle/commit/2a1f206177d2e6912cfc5c1b201b6b3b8fba41e5))
* Use compiler pass to ensure our Editability resolver is used ([ab6488](https://github.com/kachnitel/FrdAdminBundle/commit/ab6488ab193907639d34cd3f0f56004eb4b5ce40))

##### DX

* Configure paratest ([4c1f2f](https://github.com/kachnitel/FrdAdminBundle/commit/4c1f2f7a870fef3e98b24ed35575294d79be1797))
* Use paratest in coverage scripts ([315cc1](https://github.com/kachnitel/FrdAdminBundle/commit/315cc14e7991fdae403186984030468f04e8e50e))

##### IU

* Use a more compact layout in default form theme ([0148af](https://github.com/kachnitel/FrdAdminBundle/commit/0148af64514ffc33a0d1dfc61aba7a9b2380bed4))

##### JS

* Add vitest for js testing ([d47c6e](https://github.com/kachnitel/FrdAdminBundle/commit/d47c6e93657a46f183e5874ee814ac8d4c28549a))

### Bug Fixes

* AdminEntityForm new entity initialization ([f1502a](https://github.com/kachnitel/FrdAdminBundle/commit/f1502a8aae2fd95f1e6d9bc1dbe5c7cddbc9779b))
* Default values in dynamic form mapper ([abf06f](https://github.com/kachnitel/FrdAdminBundle/commit/abf06f242cfcaeae1197eb07a484cb057c1cfe72))
* Expression editability resolution in dynamic entity form ([b65b9c](https://github.com/kachnitel/FrdAdminBundle/commit/b65b9c389d91a82a16a97d9a4adffb11c414bea7))
* Filter out parent reference in collection child form ([7fe8fa](https://github.com/kachnitel/FrdAdminBundle/commit/7fe8fafd3a0a938547f96c3ae0d663644f9e3eae))
* Handle null values gracefully when required in a new entity form ([fcc71a](https://github.com/kachnitel/FrdAdminBundle/commit/fcc71a337d05b6cee28c10c832271cbf022056a3))
* Initialize all values in new DynamicEntityForm ([c655cc](https://github.com/kachnitel/FrdAdminBundle/commit/c655cc9176ac6f29aa019e6f9845ac9e51da0a95))
* Set default value for Enum in doctrine form type mapper ([7cd3b0](https://github.com/kachnitel/FrdAdminBundle/commit/7cd3b022d72bd39b4004e5c21326d25c6ab52075))
* Strip colors from phpunit output in generate-badges script ([6dcdb5](https://github.com/kachnitel/FrdAdminBundle/commit/6dcdb50bc66102c331d7e5aa3f2071eac1e1f613))
* Support nested property column filters without specific #[ColumnFilter] if the filter can be autodetected ([051393](https://github.com/kachnitel/FrdAdminBundle/commit/051393ba97f1e92178762ede9331fd2aef9f8114))
* Update dialog styling and backdrop notes for Bootstrap and Tailwind themes ([e3aa37](https://github.com/kachnitel/FrdAdminBundle/commit/e3aa37af257b3b45d46fcf3db706199a373fdc29))

##### Archive

* Treat null value in ArchiveService as false ([a8e9e2](https://github.com/kachnitel/FrdAdminBundle/commit/a8e9e2bb1b47c80c11d102cd667dfbd1860eea6a))

##### Auto-form

* Render new-mode inputs instead of "Entity not found" when entityId is null ([ae65c9](https://github.com/kachnitel/FrdAdminBundle/commit/ae65c9876af10062fbee5ef3b203b79e23e45aad))

##### Config

* Normalize `required_role: false` to `null` in live bundle path ([27b429](https://github.com/kachnitel/FrdAdminBundle/commit/27b4292c5e2eb405bf2029bdc16c4ad82a5acf0d))

##### Coverage

* Use CoversTrait over CoversClass where appropriate ([bbbc81](https://github.com/kachnitel/FrdAdminBundle/commit/bbbc815bd15122e8e93474e4625d1a0bb1fcbe32))

##### Dead code

* Remove unused "deep" parameter in ColumnFilter ([e1b57f](https://github.com/kachnitel/FrdAdminBundle/commit/e1b57f2f0e33ce865e657eb2b0e2bbbcd5e490c2))

##### Docs

* Unclosed details tag in Filters.md, update Forms and Composite_Columns ([487575](https://github.com/kachnitel/FrdAdminBundle/commit/48757540032aa6378e64dfa2fecf221bed8b6d26))

##### Tests

* Coverage warnings ([e84d50](https://github.com/kachnitel/FrdAdminBundle/commit/e84d50a58316f4a0aa1200efa2179263c07232e6))

### Code Refactoring

* Extract filterable checks from AdminEntityUrlRuntime ([d9f3e9](https://github.com/kachnitel/FrdAdminBundle/commit/d9f3e9e4daaf188561d8171795032367d44310bf))
* Reduce complexity in GenericAdminController ([4af76a](https://github.com/kachnitel/FrdAdminBundle/commit/4af76a74baecc204f0b056acc2e0f52447a32bfb))

### Tests

* Add assertAction(Not)Rendered to ComponentTestCase for clarity ([b8a04d](https://github.com/kachnitel/FrdAdminBundle/commit/b8a04df90643c7858d9a4c2d3f50efd02ba036cd))
* Add DataSourceController test for newly split controller ([6b3358](https://github.com/kachnitel/FrdAdminBundle/commit/6b335807da388ba112da122cd756b88de74653fd))
* Improve Generic Admin Controller coverage ([72c800](https://github.com/kachnitel/FrdAdminBundle/commit/72c800644187bd30831a1eb3b1a5c6eddaaf9094))

### Documentation

* Add documentation for inline entity creation feature ([f39dac](https://github.com/kachnitel/FrdAdminBundle/commit/f39dac863bdeb3f9d0ca0b01978efa9064846462))
* Update AdminAction documentation ([3df5f9](https://github.com/kachnitel/FrdAdminBundle/commit/3df5f95acf60d1b0710fa53780a7293c8f632c47))
* Update docs to match extracted package namespaces ([e33b65](https://github.com/kachnitel/FrdAdminBundle/commit/e33b652cbd121ec9969b31b09f3a9499bd2055f9))
* Update docs to reflect extracted dynamic-form-bundle ([8d6b83](https://github.com/kachnitel/FrdAdminBundle/commit/8d6b83288d5672656719969abcab17233fca686b))
* Update form collection documentation ([f08f29](https://github.com/kachnitel/FrdAdminBundle/commit/f08f294450a1fe6faf00cdd88f96a5a5d477e6f9))


---

## [0.11.0](https://github.com/kachnitel/FrdAdminBundle/compare/v0.10.0...v0.11.0) (2026-05-11)

### Features

* Add custom batch action support ([ba2f73](https://github.com/kachnitel/FrdAdminBundle/commit/ba2f739b62df7faad34804515606197b2cabdf4c))

### Bug Fixes

* Sync batch action button state w/ parent list ([dee015](https://github.com/kachnitel/FrdAdminBundle/commit/dee015c3544d802a1a126bd9552e0a04306f5bbe))

##### Tests

* Evaluate string IDs in tests ([036ce4](https://github.com/kachnitel/FrdAdminBundle/commit/036ce45e93a5fc9a83d33e7143a1960fd7d762a8))

### Code Refactoring

* Isolate Actions from EntityList ([a76cdb](https://github.com/kachnitel/FrdAdminBundle/commit/a76cdb4c6bc43aa5c1e24a5a2ab27e0137ede7ad))

##### Twig

* Separate button logic from _BatchActionsBar template ([96915b](https://github.com/kachnitel/FrdAdminBundle/commit/96915b35103f87c9e07f3f9fbc75d1535883c748))

### Tests


##### Coverage

* Improve entity twig runtimes coverage ([3cf785](https://github.com/kachnitel/FrdAdminBundle/commit/3cf785855d3c9928f9847c852c798f08e95270e7))

### Documentation

* Update Batch actions docs ([d24e54](https://github.com/kachnitel/FrdAdminBundle/commit/d24e542eb8a87d6a274b4232ee0a269259e67d0d))


---

## [0.10.0](https://github.com/kachnitel/FrdAdminBundle/compare/v0.9.1...v0.10.0) (2026-05-05)

### Features

* Default collection display with preview in list ([054b0e](https://github.com/kachnitel/FrdAdminBundle/commit/054b0e1084fa9c0dcf3f13d6f851f09aef45c341))
* Enhance AdminColumn attribute with collectionLabelMethod and update related templates ([a5e0f1](https://github.com/kachnitel/FrdAdminBundle/commit/a5e0f1bb80f27708912d3f635d8a4b60540d13ea))

### Bug Fixes

* Remove TODO note from ui ([89fd84](https://github.com/kachnitel/FrdAdminBundle/commit/89fd84f66212f594b593afa3f1ff9aecb706f7f1))

##### Admin-url

* Support ManyToMany owning side and guard missing ColumnFilter ([8b36ac](https://github.com/kachnitel/FrdAdminBundle/commit/8b36ac9152f2fd2ad29cb72ccd12b72c6fabaa68))

### Code Refactoring

* Deduplicate doctrine proxy class detection ([3b8b82](https://github.com/kachnitel/FrdAdminBundle/commit/3b8b8251b80b3340c9352b6103d91ce9552bd7b1))
* Split accessibility check from AdminRouteRuntime ([5a485e](https://github.com/kachnitel/FrdAdminBundle/commit/5a485ef222643b154eeceb4dd9fa2a57f3f45517))

### Documentation

* Update configuration documentation; clean up code snippets in docs ([ca31d4](https://github.com/kachnitel/FrdAdminBundle/commit/ca31d492c9e7027bd2c2e804a26afb60b1dee467))


---

## [0.9.1](https://github.com/kachnitel/FrdAdminBundle/compare/v0.9.0...v0.9.1) (2026-03-27)


---

## [0.9.0](https://github.com/kachnitel/FrdAdminBundle/compare/v0.8.0...v0.9.0) (2026-03-27)

### Features

* Delegate role hierarchy decision to symfony's AccessDecisionManager ([59c3d8](https://github.com/kachnitel/FrdAdminBundle/commit/59c3d812c22d102370b821395960ed5a1f831596))
* Use inline JS to drop components-bundle dependency ([2ea88e](https://github.com/kachnitel/FrdAdminBundle/commit/2ea88e41f5b3b8b3d2af9d245b8e41cc79796cdf))

##### Archive

* Add an automatic "archive" filter with permission check ([152eed](https://github.com/kachnitel/FrdAdminBundle/commit/152eed6b9b463c613235b8f64600b93fa96f2f6e))
* Add native buttons to archive/unarchive configured entities ([00d1cc](https://github.com/kachnitel/FrdAdminBundle/commit/00d1ccda62a72eb00d0b0a60246b90b6425cbb02))
* Implement css macros for archived rows ([0382f4](https://github.com/kachnitel/FrdAdminBundle/commit/0382f44a742b2fe09d0668f3a4819be3bb3fe059))

##### Ui

* Move table controls to a single row ([ad378f](https://github.com/kachnitel/FrdAdminBundle/commit/ad378f5b77a8bc2b3e7e6a9f5856764da80a977e))

### Bug Fixes


##### Archive

* Correct ArchiveService call signatures and test fixtures ([c7bbe7](https://github.com/kachnitel/FrdAdminBundle/commit/c7bbe75f2024f0a8ff43e64baf609dc19e7f9019))

##### DX

* Add return template to AttributeHelper::getPropertyAttribute ([673ec3](https://github.com/kachnitel/FrdAdminBundle/commit/673ec3c19c04911030cfd1a1914bde5d9d669bf9))

##### Ui

* Bring columns selection list back to screen ([afc017](https://github.com/kachnitel/FrdAdminBundle/commit/afc017d2cf240697c86186fb0d87f297454c462a))

### Code Refactoring

* Clean up DoctrineDataSource to focus its responsibility ([5c22ba](https://github.com/kachnitel/FrdAdminBundle/commit/5c22ba1d8649d1f6d78e97ca30f45dfcdf7fe155))
* Extract contracts into a separate repo ([409a3b](https://github.com/kachnitel/FrdAdminBundle/commit/409a3bdd66d83f2bc530943cee16be0f64f1addf))
* Move field components to entity-components-bundle ([10a9b4](https://github.com/kachnitel/FrdAdminBundle/commit/10a9b4d5b1fa3d59b2080f156bdbfa182f59c2df))

### Tests

* Cover some edge cases ([aedfd7](https://github.com/kachnitel/FrdAdminBundle/commit/aedfd7c1d9eef93d07a10ef16665b1a4c903c2ce))


---

## [0.8.0](https://github.com/kachnitel/FrdAdminBundle/compare/v0.7.1...v0.8.0) (2026-03-12)

### Features

* Improve global search UI ([7c7880](https://github.com/kachnitel/FrdAdminBundle/commit/7c7880b7b74380e9a73a290687e5cb84bf64ee26))
* Live forms for edit page ([0acb51](https://github.com/kachnitel/FrdAdminBundle/commit/0acb5161da23d62133017579cac586ce3b666674))
* Swap row action buttons in show/edit before save/delete buttons ([ceca71](https://github.com/kachnitel/FrdAdminBundle/commit/ceca714cf1758051fe8a573665e9e7be6dc84748))

##### Composite-columns

* Add header and individual labels configuration ([cf5039](https://github.com/kachnitel/FrdAdminBundle/commit/cf5039f9dfa63b70e93e557d5ff9026210b63bbe))
* Group entity properties into stacked composite table cells ([40a579](https://github.com/kachnitel/FrdAdminBundle/commit/40a579099830c5834f3fd4e4c3fb79cc0880b5e0))

##### Row-actions

* Render entity actions on show/edit page headers ([512810](https://github.com/kachnitel/FrdAdminBundle/commit/512810d71b9982e175a638cce26c695179a281be))

### Bug Fixes

* 6.4 support in property-info getType/getTypes ([a51cb6](https://github.com/kachnitel/FrdAdminBundle/commit/a51cb61637f0a8506a797e8235b1fbb715d027ea))

##### Dashboard

* Hide entities user cannot list in dashboard ([06d901](https://github.com/kachnitel/FrdAdminBundle/commit/06d901eaea203e7d6739ff66d43539b930aea251))

##### Row-actions

* Show regular edit icon in show page if entity has inline edit enabled ([e80688](https://github.com/kachnitel/FrdAdminBundle/commit/e8068841f04c7c1fe088c5ad5075948d418347d3))

### Code Refactoring

* Deduplicate string humanize into Text::humanize util ([4ac5f1](https://github.com/kachnitel/FrdAdminBundle/commit/4ac5f17a6bc17b094a91fb73693fdda3ecbd29b9))
* Extract column type mapping responsibility from DoctrineDataSource ([22d45d](https://github.com/kachnitel/FrdAdminBundle/commit/22d45df0628a7f36d3125af28465471e58ed4248))


---

## [0.7.1](https://github.com/kachnitel/FrdAdminBundle/compare/v0.7.0...v0.7.1) (2026-03-07)

### Features

* Add validation to inline edit, improve docs ([4813ae](https://github.com/kachnitel/FrdAdminBundle/commit/4813aec7ec66d1719eaa8bf9dd2cb104f8f2c239))

### Code Refactoring

* Clean up EntityList and move all permission checks to service ([0e0f92](https://github.com/kachnitel/FrdAdminBundle/commit/0e0f92e3da2423edca10e62d4fa0960402684d22))


---

## [0.7.0](https://github.com/kachnitel/FrdAdminBundle/compare/v0.6.0...v0.7.0) (2026-03-05)

### Features

* Add custom columns to tables using #[AdminCustomColumn] ([b0150e](https://github.com/kachnitel/FrdAdminBundle/commit/b0150eb5c022ffc618b82a68af91d9a312eef3eb))
* Added support for more complex "condition" in AdminAction using [class, method] ([f154b0](https://github.com/kachnitel/FrdAdminBundle/commit/f154b08fa2899a4c13d3d412b5ae3af9f963afdb))
* Enhance admin routing with automatic collection and entity URL generation ([db86a1](https://github.com/kachnitel/FrdAdminBundle/commit/db86a1ae31341063ed463509cf44ef312ac7aed8))
* Implement row action system with Twig extension and runtime ([c2e029](https://github.com/kachnitel/FrdAdminBundle/commit/c2e029062b3534f76e633c7697a0c24a72b44e3f))
* New AdminColumn property attribute to toggle visibility using expression ([bdd4aa](https://github.com/kachnitel/FrdAdminBundle/commit/bdd4aa1514047a40bf51592a97804e755615da05))
* Use #[AutoconfigureTag] to wire RowAction conditions ([5455e5](https://github.com/kachnitel/FrdAdminBundle/commit/5455e5566aa5fdf848911ea16220f16637a75ba8))
* Use symfony/expression-language for condition checks in RowAction ([0ca6a7](https://github.com/kachnitel/FrdAdminBundle/commit/0ca6a7b24bcdd07af14ce14b956da361a491a897))

### Bug Fixes

* Allow using getters in expressions for rowactions ([62784e](https://github.com/kachnitel/FrdAdminBundle/commit/62784eddf918536bdd0bfdd11215a3cfd409cbe5))
* Disable sorting for unsupported columns in Doctrine entities ([44e93f](https://github.com/kachnitel/FrdAdminBundle/commit/44e93f15cb7d13943477614ded05610f623ff3ad))
* EnumField.php — unit enum silent no-op fixed; DateField.php — cancelEdit() override added ([3e4a29](https://github.com/kachnitel/FrdAdminBundle/commit/3e4a294801f46c8fb545f80a4bd767f82d6ef563))
* Repopulate entity in Field components on postHydrate ([8ed427](https://github.com/kachnitel/FrdAdminBundle/commit/8ed427ad949ea167d79f8a83ea2b461532849729))

##### Tests

* Use #[UsesClass] attribute for strict coverage ([b076d2](https://github.com/kachnitel/FrdAdminBundle/commit/b076d2ca68ac3a80e77a0c93b0f9ffb5f8805c73))

### Code Refactoring

* Rename ColumPermissionService::getDeniedColumns to getRestrictedColumns ([8b54a6](https://github.com/kachnitel/FrdAdminBundle/commit/8b54a6f5d457908ac478f5382cdc8073f9cc5f12))

### Tests

* Clean up tests and phpstan ([c071b9](https://github.com/kachnitel/FrdAdminBundle/commit/c071b93e209ce7f01d2e3fd344fab500ce4dcf0a))
* Passing tests with RowActions implemented ([27224e](https://github.com/kachnitel/FrdAdminBundle/commit/27224e68bc554019bc20e77f4737bb4f3151ad05))

### Documentation

* Add docs/INLINE_EDIT.md ([7a246f](https://github.com/kachnitel/FrdAdminBundle/commit/7a246f74d6051fa0dda47ed881a6a1db31e858fa))
* Document new Row Actions feature ([082a19](https://github.com/kachnitel/FrdAdminBundle/commit/082a19db245c24997e9ab1d29bb3437c8f501d53))
* Remove a misplaced AI note ([89d021](https://github.com/kachnitel/FrdAdminBundle/commit/89d02190e24299038432a145dd7e5b107acd60a0))


---

## [0.6.0](https://github.com/kachnitel/FrdAdminBundle/compare/v0.5.2...v0.6.0) (2026-02-26)

### Features

* Add field type components for inline editing ([706d19](https://github.com/kachnitel/FrdAdminBundle/commit/706d19c439781b9f4768434d417fa92a5e13f455))
* Clean up save/cancel interface ([b1ec22](https://github.com/kachnitel/FrdAdminBundle/commit/b1ec22e9230e19fcb06519757aa94dd541a1100b))
* Sort entities in dashboard alphabetically ([d9d42b](https://github.com/kachnitel/FrdAdminBundle/commit/d9d42b0b465e41345a5c69384acd060e03bb9fb1))
* Use existing preview templates for non-editable fields ([cfc2ea](https://github.com/kachnitel/FrdAdminBundle/commit/cfc2eac4f8bf479d3002da8c2665392f7bca8452))

### Bug Fixes


##### Tests

* Improve some AI generated tests ([569e64](https://github.com/kachnitel/FrdAdminBundle/commit/569e64981e637a17f65a3ce7a80a49abd3a7788b))

### Tests

* Improve tests for enum filter rendering and query building ([d76d9d](https://github.com/kachnitel/FrdAdminBundle/commit/d76d9dfc619a5c48341da42d5701a289c42c9bcd))


---

## [0.5.2](https://github.com/kachnitel/FrdAdminBundle/compare/v0.5.1...v0.5.2) (2026-02-07)

### Features

* Support non-enum filter dropdowns ([e9244c](https://github.com/kachnitel/FrdAdminBundle/commit/e9244cc5c72f931fb337900649df1f3bbe794c1b))

### Documentation

* Add "motivation" to README ([da1d4e](https://github.com/kachnitel/FrdAdminBundle/commit/da1d4e3b5e87762bb8eb4b0aab38357a98ac0ccf))


---

## [0.5.1](https://github.com/kachnitel/FrdAdminBundle/compare/v0.5.0...v0.5.1) (2026-02-07)

### Features

* Enhance release script and documentation for Flex recipe integration, update configuration examples, and fix routing configuration ([60e40f](https://github.com/kachnitel/FrdAdminBundle/commit/60e40f8eaada42c0a2385918a11a38a7cebcbc82))


---

## [0.5.0](https://github.com/kachnitel/FrdAdminBundle/compare/v0.4.2...v0.5.0) (2026-02-06)

### Features

* Add per-column permissions; implement ColumnPermission attribute and related service ([0a8994](https://github.com/kachnitel/FrdAdminBundle/commit/0a89948588ef0e9ecba297e5ae612d02db037a46))
* Implement column visibility preferences and storage; add related services and UI components ([f94cba](https://github.com/kachnitel/FrdAdminBundle/commit/f94cba9028b1080e5359253a87fc930f01bd0042))

##### Tests

* Add functional tests for column permission enforcement and visibility features ([2cca7b](https://github.com/kachnitel/FrdAdminBundle/commit/2cca7b1075ccf67bc669dcbb7a589c873293b11b))

### Bug Fixes

* Add key to ColumnFilters to ensure re-render on column select ([d3e334](https://github.com/kachnitel/FrdAdminBundle/commit/d3e3349b92465963bb3ed96978cadfa66d95ceea))
* Update doctrine/orm and twig/twig dependencies; enhance test mocks for ClassMetadata ([de3941](https://github.com/kachnitel/FrdAdminBundle/commit/de394195d5cd5d66f2961989aa0304c3094cba39))

##### Tests

* Improve output buffering handling in bootstrap for test synchronization to fix lowest dependency test pass ([a296e7](https://github.com/kachnitel/FrdAdminBundle/commit/a296e77905acd0185e073ec01083d0e92f4900ce))

### Code Refactoring

* Create EntityListColumnService for column permission filtering and add unit tests ([52eb19](https://github.com/kachnitel/FrdAdminBundle/commit/52eb19a68e4b289ab80c6cc8e76b17203a66ed09))


---

## [0.4.2](https://github.com/kachnitel/FrdAdminBundle/compare/v0.4.1...v0.4.2) (2026-02-03)

### Features

* Add date_immutable field type preview ([203f87](https://github.com/kachnitel/FrdAdminBundle/commit/203f87930dd8ba7d685a2f9ba2f2ead4a8434921))
* Support all types listed in Doctrine\DBAL\Types\Types ([e52375](https://github.com/kachnitel/FrdAdminBundle/commit/e523750ce603a2c44007a784b61cd196f82b7907))


---

## [0.4.1](https://github.com/kachnitel/FrdAdminBundle/compare/v0.4.0...v0.4.1) (2026-01-30)

### Features

* Enhance admin routing with automatic collection and entity URL generation ([114d4c](https://github.com/kachnitel/FrdAdminBundle/commit/114d4c1aaf5c7f1f66eabcb121ba06508a51164d))

### Documentation

* Add custom row actions template example ([dc83d6](https://github.com/kachnitel/FrdAdminBundle/commit/dc83d63141f5b9deb0141267ceb81b2f4790f5d6))


---

## [0.4.0](https://github.com/kachnitel/FrdAdminBundle/compare/v0.3.1...v0.4.0) (2026-01-28)

### Features

* Add 'multiple' option to Enum column filter; add admin:debug:filters console command ([88efa2](https://github.com/kachnitel/FrdAdminBundle/commit/88efa2dc914d82f760ad49e3de5da33d655157df))
* Allow filtering by collection relationships (disabled by default) ([16c8cf](https://github.com/kachnitel/FrdAdminBundle/commit/16c8cf6babcd08d1c206226fadaa037fb65bec57))
* Auto-detect relation search fields based on display priority ([fa0631](https://github.com/kachnitel/FrdAdminBundle/commit/fa0631485b0b9c4269d45ad1a0b428bf1d21dfc4))
* Implement 'filterableColumns' attribute option ([dc6211](https://github.com/kachnitel/FrdAdminBundle/commit/dc6211ce174a171d111514053c468a892aaa9536))
* Test and document template overrides for dataSource ([f43536](https://github.com/kachnitel/FrdAdminBundle/commit/f4353671f06151c804f4667348635a7eb916b649)) *[*[*@see*](https://github.com/see)*]*
* Use component to render multi-select filter ([e005a7](https://github.com/kachnitel/FrdAdminBundle/commit/e005a706d1675ec7be51e070ed7f35e76df0702d))


---

## [0.3.1](https://github.com/kachnitel/FrdAdminBundle/compare/v0.3.0...v0.3.1) (2026-01-26)

### Features

* Add 'newButtonLabel' block ([567870](https://github.com/kachnitel/FrdAdminBundle/commit/56787092db7ba73661e5feb24c48dc3c0d9f8986))
* Use twig's HTML syntax for Admin components; clarify extending bundle's templates in docs ([c84455](https://github.com/kachnitel/FrdAdminBundle/commit/c84455fe88cf9e0ce6657d3fab82a5d83dc371db))


---

## [0.3.0](https://github.com/kachnitel/FrdAdminBundle/compare/v0.2.0...v0.3.0) (2026-01-19)

### Features

* Date range clear btn ([b16253](https://github.com/kachnitel/FrdAdminBundle/commit/b162535847b3c96f067136a5b2d9628f001619db))
* Remove hardcoded bootstrap classes and add "presets" for bootstrap 5 and tailwind ([47080d](https://github.com/kachnitel/FrdAdminBundle/commit/47080d5139931bfd7e6184bb50feb30543c9a3dd))

### Bug Fixes

* Make clear emit filter:updated ([464ab9](https://github.com/kachnitel/FrdAdminBundle/commit/464ab9e389896e4fa9b55f6919a0f4f0a3777656))

### Tests

* Improve coverage w/ low hanging fruit ([a8fdeb](https://github.com/kachnitel/FrdAdminBundle/commit/a8fdebf6e42b4602267838c226c815eafc9771aa))
* Increase test coverage ([8992e3](https://github.com/kachnitel/FrdAdminBundle/commit/8992e37cfa7e71238f07b4e8270c7d1a51baf66d))


---

## [0.2.0](https://github.com/kachnitel/FrdAdminBundle/compare/v0.1.0...v0.2.0) (2025-12-29)

### Features

* Add batch actions with multi-select support ([c5773c](https://github.com/kachnitel/FrdAdminBundle/commit/c5773c75632addd1ef69347456b0e5f97f6e436e))
* Add DataSource abstraction for non-Doctrine data sources ([f5a299](https://github.com/kachnitel/FrdAdminBundle/commit/f5a2991a722bfb25fca940678b984365a6b1eb72))
* Add debug.datasource command ([0dbaf3](https://github.com/kachnitel/FrdAdminBundle/commit/0dbaf321d8e3264d422adc3dffb973d16ff31c17))
* Date range filter ([25db0b](https://github.com/kachnitel/FrdAdminBundle/commit/25db0b453edeee30110d4421c22ed9ea5da7704f))
* Dispatch both event and input when daterange changes ([899efc](https://github.com/kachnitel/FrdAdminBundle/commit/899efc535dcaddc3c93411487598637aed5fed4e))
* Improve column filters ([ea769b](https://github.com/kachnitel/FrdAdminBundle/commit/ea769b28a245340f8a6f5bdce3ecc74cb5fb3d18))
* Make the DateRangeFilter a LiveComponent ([30a478](https://github.com/kachnitel/FrdAdminBundle/commit/30a478e6aec2f7dcdc42570e5be5edcd67f39bdc))
* More user friendly dateRangeFilter ([f84089](https://github.com/kachnitel/FrdAdminBundle/commit/f84089939870609ae503fed080c6d7bb396e1d6c))
* Sync "marked" test templates before running tests ([8e5a28](https://github.com/kachnitel/FrdAdminBundle/commit/8e5a28f6a052d468b5612604860ad6b6384e1506))

### Bug Fixes

* "Master checkbox" in batch select behavior ([31b735](https://github.com/kachnitel/FrdAdminBundle/commit/31b7358ec83dedb5d69f10fcbc4548cd04aeabaf))
* Add missing daterange-filter controller to package.json ([296475](https://github.com/kachnitel/FrdAdminBundle/commit/2964756035ea406b092dd8c406cebb0f01738c99))
* Add missing daterange-filter in package.json ([fb40f9](https://github.com/kachnitel/FrdAdminBundle/commit/fb40f98b2c13f83904d6892a88462eadd22d83f5))
* Batch delete ([e59e1a](https://github.com/kachnitel/FrdAdminBundle/commit/e59e1acd0a100a1994aa0a65cc26f4630a518bcb))
* Correct path to js controller ([a76398](https://github.com/kachnitel/FrdAdminBundle/commit/a763988df3611044feb1c7a7fb3dac4689278a91))
* Do not try filtering by computed properties ([57d1ca](https://github.com/kachnitel/FrdAdminBundle/commit/57d1cacceaae3727198abcbfa6f6651f1451669c))
* FilterMetadataProvider to validate searchFields in ensureRelationConfig ([30fb1a](https://github.com/kachnitel/FrdAdminBundle/commit/30fb1a67eca5a5cad1755ff99579361e24fd5af7))
* Initial date range value on load ([e5fa15](https://github.com/kachnitel/FrdAdminBundle/commit/e5fa155ca762320923afda0f2950ef698a0a0919))
* No json_decode, value should be decoded in controller ([b3a968](https://github.com/kachnitel/FrdAdminBundle/commit/b3a9684ee281640964513455d6de9d5e900e688b))
* Respect template setting in data source column options ([398f43](https://github.com/kachnitel/FrdAdminBundle/commit/398f43076b106eba189409cf6d691ce46e043aae))
* Shift+Click range selection for batch checkboxes ([db7d10](https://github.com/kachnitel/FrdAdminBundle/commit/db7d100391ed4c66b7338765a18ecf5527318b3b))
* Use string for DateRangeFilter ([8018d3](https://github.com/kachnitel/FrdAdminBundle/commit/8018d3f2602e2fe3412ec35b8b66bebdfb6e8e2e))

### Code Refactoring

* Break down SyncTestTemplates command's execute method ([cf3919](https://github.com/kachnitel/FrdAdminBundle/commit/cf39192202bf93b16a0627c197fb23f852d442ef))
* Extract pagination and permission services from EntityList ([7a2cfa](https://github.com/kachnitel/FrdAdminBundle/commit/7a2cfaa2943cc97847dc9d955c8cb8c0393bf5fd))
* Use AutowireIterator for DataSource discovery ([370ac5](https://github.com/kachnitel/FrdAdminBundle/commit/370ac5bb9b219e8bae864067f422de222984ffdd))
* Use DataSource for default Doctrine implementation, Reduce complexity of EntityList controller ([791275](https://github.com/kachnitel/FrdAdminBundle/commit/791275d2e22234fe46abd9a485692c31beb5d722))
* Use some partials to lighten up EntityList ([ace7eb](https://github.com/kachnitel/FrdAdminBundle/commit/ace7eb380bf5913e2d2adea91033bc80e26b2cd5))

### Tests

* Cover date range url deconstruction ([6254a5](https://github.com/kachnitel/FrdAdminBundle/commit/6254a523d63ed0846adf48dc515be61f973eb135))
* DateRangeFilterTest ([8fda82](https://github.com/kachnitel/FrdAdminBundle/commit/8fda829d49e9d20e0c82d00c8d56f6bf6ab84333))
* Fix searchFields related tests ([14d9f7](https://github.com/kachnitel/FrdAdminBundle/commit/14d9f7782e4b08762586949a637cd50ef48c1e56), [90a7ff](https://github.com/kachnitel/FrdAdminBundle/commit/90a7ffd0c729b35c7ffb9b89c6a1af4a2a5ac08d))

### Documentation

* Add DataSource abstraction documentation ([0ef98b](https://github.com/kachnitel/FrdAdminBundle/commit/0ef98bbd4e32f8e2835a78e271ad7a66067684cf))
* Date filters ([fc8fb6](https://github.com/kachnitel/FrdAdminBundle/commit/fc8fb610616d3270cd94e947ead96aaef98d061b))
* Improve readability and fix some examples ([b26d0a](https://github.com/kachnitel/FrdAdminBundle/commit/b26d0a0bd3b0ca30fe64f4ae36e2d6f9bbe7254c))


---

## [0.1.0](https://github.com/kachnitel/FrdAdminBundle/compare/v0.0.8...v0.1.0) (2025-12-12)


---

## [0.0.8](https://github.com/kachnitel/FrdAdminBundle/compare/v0.0.7...v0.0.8) (2025-12-12)

### Bug Fixes

* Remove https:// prefix from changelog URL formats to prevent double protocol ([e39b71](https://github.com/kachnitel/FrdAdminBundle/commit/e39b7127c42c30ba1606a5b9fb0a49901973a9d0))


---

## [0.0.7](https://github.com/kachnitel/FrdAdminBundle/compare/v0.0.6...v0.0.7) (2025-12-12)

### Bug Fixes

* Remove --amend flag from release script to preserve commit history ([0824aa](https://github.com/kachnitel/FrdAdminBundle/commit/0824aae7853a4afe210b5ad12b73212abe1f5e78))

### Code Refactoring

* Use DTO to clean up EntityList constructor ([f28c88](https://github.com/kachnitel/FrdAdminBundle/commit/f28c88b09c25d45044f248ec18f88c17437c9a6e))

### Documentation

* Update changelog config, clean up, add Filters documentation ([aae6af](https://github.com/kachnitel/FrdAdminBundle/commit/aae6af9fd5de595111b561b495932269ceaac21a))


---

## [0.0.6](https://github.com/kachnitel/FrdAdminBundle/compare/v0.0.5...v0.0.6) (2025-12-10)

### Features

* Add default Date template ([aacedc](https://github.com/kachnitel/FrdAdminBundle/commit/aacedc256406926d41b2838ade2eab106b6f7e9f))


---

## [0.0.5](https://github.com/kachnitel/FrdAdminBundle/compare/v0.0.4...v0.0.5) (2025-12-06)


---

## [0.0.4](https://github.com/kachnitel/FrdAdminBundle/compare/v0.0.3...v0.0.4) (2025-12-06)


---

## [0.0.3](https://github.com/kachnitel/FrdAdminBundle/compare/v0.0.2...v0.0.3) (2025-12-06)

### Bug Fixes


##### Docs

* PHP Tag in readme ([40bcf0](https://github.com/kachnitel/FrdAdminBundle/commit/40bcf0aaaa52e0762bdd539253e33d541877dab0))


---

## [0.0.2](https://github.com/kachnitel/FrdAdminBundle/compare/v0.0.1...v0.0.2) (2025-12-05)

### Features

* Allow no-role access if not configured ([d91238](https://github.com/kachnitel/FrdAdminBundle/commit/d9123815c23b35520cf8494494e9181dd291d044))
* Implement security into the component ([b9cc63](https://github.com/kachnitel/FrdAdminBundle/commit/b9cc63bf05d29c56f7a0cfc0f4be7f247742264e))

### Bug Fixes

* Pre-commit "set -e" ([89f906](https://github.com/kachnitel/FrdAdminBundle/commit/89f906a397b6f97dbd68c6f650165a533d3dbcba))

##### Docs

* Clarify incomplete config features ([f83f11](https://github.com/kachnitel/FrdAdminBundle/commit/f83f11ba522b4c255e998d862a7ecd600a7c424a))

### Code Refactoring

* Extract EntityListQueryService from EntityList ([1092f9](https://github.com/kachnitel/FrdAdminBundle/commit/1092f90a2f32ac9fd2174650bbc1fa0b2ca09108))

### Documentation

* Clean up README ([4c45a6](https://github.com/kachnitel/FrdAdminBundle/commit/4c45a665df7c401f97001c2a41b66fa60f993fe4))


---

## [0.0.1](https://github.com/kachnitel/FrdAdminBundle/compare/v0.0.0...v0.0.1) (2025-12-04)

### ⚠ BREAKING CHANGES

* Complete namespace migration ([84cc0c](https://github.com/kachnitel/FrdAdminBundle/commit/84cc0c64354d35a5ed04cd0b18373b0af402edb3))
* Migrate namespace from frd/ to kachnitel/ ([84cc0c](https://github.com/kachnitel/FrdAdminBundle/commit/84cc0c64354d35a5ed04cd0b18373b0af402edb3)) *[*[*@FrdAdmin*](https://github.com/FrdAdmin), [*@KachnitelAdmin*](https://github.com/KachnitelAdmin)*]*

### Features

* Add automated metrics and badges system ([4267fe](https://github.com/kachnitel/FrdAdminBundle/commit/4267fedf49934e97b1e2d22a28a79c7e2022eafa))
* Add automated release workflow with conventional-changelog ([75426f](https://github.com/kachnitel/FrdAdminBundle/commit/75426f27c796864aab7580b8e5498ba18b950ea7))


---

## [0.0.0](https://github.com/kachnitel/FrdAdminBundle/compare/70d8895d0eb1c4cfe75d27f6b5648badffccff31...v0.0.0) (2025-12-04)

### Features

* Add generic admin controller with YAML configuration ([ec1b4d](https://github.com/kachnitel/FrdAdminBundle/commit/ec1b4de0a17b86e8ea7f0aa3009f40a3806e9060))
* Add LiveComponent entity list with filters and search ([c129ca](https://github.com/kachnitel/FrdAdminBundle/commit/c129ca7a4c9c0669097f319a96bd8f9167d2cd95))
* Add per-column filtering with automatic type detection ([b78aaa](https://github.com/kachnitel/FrdAdminBundle/commit/b78aaa63d9e6f4ba5016d5bd6c88f7a50170a57d))
* Add static analysis and fix type safety issues ([722999](https://github.com/kachnitel/FrdAdminBundle/commit/722999c339b9e9c7545160d0943cad7868d13e07))
* Configurable base template, clickable entity ID ([3fae3b](https://github.com/kachnitel/FrdAdminBundle/commit/3fae3b7463a8a8c36e19e2e8518dc8fc35a1dfb7))
* Recognize per entity columns setting ([911f8f](https://github.com/kachnitel/FrdAdminBundle/commit/911f8f6d85eb345de016161adad1ac0025d6cb96))
* Register LiveComponent namespace in bundle configuration ([46dd35](https://github.com/kachnitel/FrdAdminBundle/commit/46dd35c94e885f49a848da23ccd32b699c6c972f))
* Update URL on filter/sort/page changes ([4cb118](https://github.com/kachnitel/FrdAdminBundle/commit/4cb118ebafd91093719c6b4456e39d3aaac8447f))

##### Breaking

* Configure through #[Admin] attribute ([46c629](https://github.com/kachnitel/FrdAdminBundle/commit/46c6296d4d419b1bee6cead8a19a7f2c66ca8ede))

##### Wip

* Pagination ([d99418](https://github.com/kachnitel/FrdAdminBundle/commit/d99418727163012c52caec25bd108b6a624cae39))

### Bug Fixes

* Add configure() method for AbstractBundle configuration ([e488fa](https://github.com/kachnitel/FrdAdminBundle/commit/e488fa72cbd16ad97fab58525e24a66c4cdfb6e1))
* Add default empty array for entities config ([55af50](https://github.com/kachnitel/FrdAdminBundle/commit/55af50baa4110916dcbf23509bdc660fd7c27836))
* Allow dynamic columnFilters keys in EntityList LiveComponent ([71f637](https://github.com/kachnitel/FrdAdminBundle/commit/71f6379c4433db33b288cf02c9ce6de7d4553420))
* Another go at relationships in index ([b5316b](https://github.com/kachnitel/FrdAdminBundle/commit/b5316b1d7458ca492d90195d1a48c5737ad0eac8))
* Collection column data ([ae3af1](https://github.com/kachnitel/FrdAdminBundle/commit/ae3af1cd89e3e4b4922a9e0ae258168e2519a1ed))
* Ensure enumClass is always set for enum filters ([2fa093](https://github.com/kachnitel/FrdAdminBundle/commit/2fa093c1963be342c233f347288ab6e66739af48))
* Ensure relation filter metadata is always set ([2203ab](https://github.com/kachnitel/FrdAdminBundle/commit/2203abae7f89f5dc46c5e9b6f2c46053e1bff9bd))
* Extend layout.html.twig and use correct block names (headerTitle, headerButtons) ([d71180](https://github.com/kachnitel/FrdAdminBundle/commit/d71180b10f7ba98847af273bd356c5ca156083dd))
* Handle Doctrine proxies correctly in AdminRouteRuntime ([78de97](https://github.com/kachnitel/FrdAdminBundle/commit/78de97c6ccffa4997ae32643f8bac63d1e1e6792))
* Initialize $em in AbstractAdminController ([596a73](https://github.com/kachnitel/FrdAdminBundle/commit/596a73feb91483aba476e34507e7352d46115bd7))
* Inline property rendering in show template to access loop variable ([d6b77e](https://github.com/kachnitel/FrdAdminBundle/commit/d6b77ea1d437071998f4e2aea0b95d7bddb102b4))
* Inline table row and use include for filter blocks ([528702](https://github.com/kachnitel/FrdAdminBundle/commit/5287020c8178105058e4d100dca5df86a39af26b))
* Load services and Twig paths in bundle configuration ([cb3675](https://github.com/kachnitel/FrdAdminBundle/commit/cb36756e219d7b6677aef619f4bcf287eed519c6))
* Make bundle self-contained with admin_ prefixed Twig functions ([d249bc](https://github.com/kachnitel/FrdAdminBundle/commit/d249bc012d888be22638fcc78847ef460c9b6728))
* Object to string conversion in show.html.twig ([aefdc0](https://github.com/kachnitel/FrdAdminBundle/commit/aefdc0a078bbf8df9cd467522fd9354fae72a15a))
* Pass entity, value, and property variables to type templates ([fa497a](https://github.com/kachnitel/FrdAdminBundle/commit/fa497a857d893b18f8407be4742c214cfb1891b7))
* Pass required variables to type templates in EntityList ([657ea2](https://github.com/kachnitel/FrdAdminBundle/commit/657ea2245dcca969197b81883e18b7c821520cfc))
* Pass variables to blocks for nested component compatibility ([8ecc69](https://github.com/kachnitel/FrdAdminBundle/commit/8ecc695936c0a839a06f93621470519bb197567a))
* Process configuration parameters in AbstractBundle ([431ef8](https://github.com/kachnitel/FrdAdminBundle/commit/431ef8a85fe9f8e9f96fba773d08e9595ed14a42))
* Remove manual Twig path registration to allow template overrides ([490aa2](https://github.com/kachnitel/FrdAdminBundle/commit/490aa2d691be262859cc66d4dd5e6e08a314e7a7)) *[*[*@FrdAdmin*](https://github.com/FrdAdmin)*]*
* Remove unused table_row block and add functional tests ([0c16be](https://github.com/kachnitel/FrdAdminBundle/commit/0c16be4f122eefc47f185c4ce23e58108c441a51))
* Replace 'class' with 'entitySlug' in AbstractAdminController ([9b00af](https://github.com/kachnitel/FrdAdminBundle/commit/9b00af8949ae4400bd1211d0dfeca035dd90fc27))
* Resolve duplicate filters and collection memory issues ([bbe22b](https://github.com/kachnitel/FrdAdminBundle/commit/bbe22b8806896d52f9c6f276427863c12f12bf02))
* Resolve entity routing and relation rendering issues ([86e490](https://github.com/kachnitel/FrdAdminBundle/commit/86e4905c12b282c6253fa2f2c879d4f40e8e9eaf))
* Use app's existing Twig functions instead of bundle-specific ones ([7ac1b9](https://github.com/kachnitel/FrdAdminBundle/commit/7ac1b98b8c46f65e191fd889986268bcf60ce587))
* Use attribute() function to safely render Doctrine proxy objects ([81e1a4](https://github.com/kachnitel/FrdAdminBundle/commit/81e1a4035516b3d24568b562755cbfc18eb59742))
* Use bracket notation for LiveComponent array binding ([685603](https://github.com/kachnitel/FrdAdminBundle/commit/685603466dc73171f64149fd5944fa7171f99d21))
* Use lazy loading for filter metadata to avoid hydration issue ([3893a1](https://github.com/kachnitel/FrdAdminBundle/commit/3893a1e2ee6917c6cdcc18c3c3c877298bfc9af7))
* Use this.entityClass in LiveComponent template ([748ad3](https://github.com/kachnitel/FrdAdminBundle/commit/748ad3a04ff4fe4a6785a4ed31f2b9de72426eaa))
* Variable "frd_admin_base_layout" does not exist in index_live ([271c1d](https://github.com/kachnitel/FrdAdminBundle/commit/271c1d64e76ab6230ec32da8381ef9735cde8974))
* Working basic sorting ([b0a7c4](https://github.com/kachnitel/FrdAdminBundle/commit/b0a7c4f84bb9395b6d55949c4b9921356f99972f))
* Working ColumnFilter ([cfb338](https://github.com/kachnitel/FrdAdminBundle/commit/cfb3383c58d70383fdc2a07c5f9fd31d86376bbc))

### Tests

* Add comprehensive test suite for admin bundle ([4c58e9](https://github.com/kachnitel/FrdAdminBundle/commit/4c58e9507f94fcd3ff2e89241a16a4f39c90173e))
* Ensure standard Symfony behaviour of template loading works ([c9999f](https://github.com/kachnitel/FrdAdminBundle/commit/c9999fe0c0c06c85e48a38bacc0afa58e0d24c4b))


---

