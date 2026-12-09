## 0.6.0 (2026-12-09)

- Require PHP 8.5 and update the parser/runtime dependencies for the PHP 8.5 branch.
- Update `nikic/php-parser` to 5.10 and CeusMedia Common and DocCreator to 1.2.
- Upgrade PHPUnit to 12.5 for the PHP 8.5 test runtime and PHPStan to 2.x.

## 0.5.1 (2026-12-07)

- Add parsing support for PHP 8.3 readonly classes, enums and cases, typed class constants, and constructor property promotion.
- Capture readonly class/property modifiers and promoted, readonly, and variadic parameter flags in the regular parser.
- Handle PHP attributes without losing their associated declarations, and split parameters with nested commas correctly.
- Make the reflection parser parse source without executing it.
- Add an AST-based parsing strategy powered by `nikic/php-parser`.
- Preserve PHP attributes, readonly/final modifiers, promoted and variadic parameter details, and by-reference returns in the Structure model.
- Capture trait-use groups with `insteadof` and `as` adaptations, including uses in enums.
- Preserve namespace scopes and class, function, and constant import aliases in the AST Structure.
- Add FQCN indexes and class, function, and constant name resolution; AST references now resolve aliases and namespace-relative names.
- Add a project-wide symbol table that links declarations across files and resolves inheritance, interfaces, trait uses, and structured type references.
- Separate class properties and constants in the Structure while retaining `getMembers()` as a compatibility view.
- Preserve global constants in namespace scopes and expose file-level and FQCN constant lookups.
- Add structured named, nullable, union, intersection, and DNF types alongside recursive expression trees in the AST strategy.
- Expose structured types and expressions for declarations, defaults, constants, enum values, and attribute arguments while retaining string getters.
- Preserve AST source spans with half-open byte offsets, line numbers, and byte columns; expose source-ordered file and namespace declarations.

## 0.5.0 (2025-02-11)

- Require PHP 8.3 and update CeusMedia dependencies.

## 0.4.0 (2024-10-24)

- Require PHP 8.1 or newer and use strict typing.
- Add namespace support and expand the structure model for trait use and class/interface relationships.
- Improve static analysis to PHPStan level 6.

## 0.3.2 (2023-10-30)

- Tighten types and improve static analysis to PHPStan level 4.

## 0.3.1 (2023-06-06)

- Add PHP 8.1 support and update compatibility to CeusMedia Common 0.9.
- Add Composer scripts and syntax testing.

## 0.3 (2023-05-10)

- Add initial PHP 8 compatibility and adopt the namespaced CeusMedia Common 0.9.

## 0.2.1 (2021-03-21)

- Add renderer strategy and update demos.
- Add change log and updated readme.

## 0.2 (2021-03-06)

- Add PHPUnit.
- Improve code after applying unit tests.
- Update make file.
- Update composer file.
- Add PHPStan.
- Improve code to reach PHPStan level 3.

## 0.1 (2020-10-15)

- Initial commit
- Import classes from CeusMedia/Common.
- Add composer file.
- Several small updates.
- Add first demo.
- Rename structure files.
- Extend regular parser by method return type hint.
- Use and support traits.
- Add and apply more classes from original repository.
- Keep source code indents while parsing methods.
- Add prototype and demo of renderer.
- Fix bugs.






