# PHP-Parser

![Branch](https://img.shields.io/badge/Branch-0.6.x-blue?style=flat-square)
![Release](https://img.shields.io/badge/Release-0.6.0-blue?style=flat-square)
![PHP version](https://img.shields.io/badge/PHP-%5E8.5-blue?style=flat-square&color=777BB4)
![PHPStan level](https://img.shields.io/badge/PHPStan_level-6-darkgreen?style=flat-square)
[![License](https://img.shields.io/packagist/l/ceus-media/php-parser.svg?style=flat-square)](https://packagist.org/packages/ceus-media/php-parser)

PHP parser (and renderer) written in PHP

- collection of Classes for PHP language concepts, like:
	- variables, global constants, class properties and constants
	- functions and class methods
	- parameters of functions and methods
	- return types of functions and methods
	- accessibility of variables, members and methods
	- abstraction of classes and methods
	- class modifiers and relationships like final, extends, implements
	- enums and enum cases, including case attributes
	- PHP attributes and declaration modifiers such as `readonly`
	- trait-use adaptations (`insteadof` and `as`) in the AST strategy
	- namespace scopes with global constants and class, function, and constant import aliases
	- FQCN indexes and namespace-aware name resolution for imports and AST references
	- project-wide `SymbolTable` resolution across files for classes, interfaces, traits, functions, and constants
	- resolved inheritance, interface, trait-use, and structured type references without rewriting the original names
	- structured named, nullable, union, intersection, and DNF types
	- structured expression trees for defaults, constant values, enum cases, and attribute arguments in the AST strategy
	- AST source spans with half-open byte offsets, 1-based line numbers, and 1-based byte columns
	- ordered declarations through `File_::getDeclarations()` and `Namespace_::getDeclarations()`
	- plus a file which holds variables, functions and classes
- a parser to read PHP
	- as string or file into a tree structure
	- offers two parsing strategies that both build the `Structure` model and do not execute the source:
		- **AST (`Parser::STRATEGY_AST`, recommended):** uses `nikic/php-parser` 5.10 to parse PHP 8.5 syntax and map named classes, interfaces, traits, enums, functions, methods, properties, and constants. It preserves namespace scopes and imports (including grouped imports and aliases), attributes, declaration modifiers, trait-use adaptations, structured types and expressions, source spans, and declaration order. Its output supports FQCN lookups and project-wide linking with `SymbolTable`. It maps declarations rather than arbitrary statements: function and method bodies are not exposed as structured statement trees, and closures and anonymous classes are not collected as declarations.
		- **Regular (`Parser::STRATEGY_REGULAR`, default):** the legacy line- and regular-expression-based parser for common class-like declarations, functions, methods, properties, constants, and parameters. It handles selected PHP 8.3 features, including enums and cases, typed class constants, `readonly` class/property modifiers, and constructor property-promotion flags. It is a partial parser: it does not preserve attributes, namespace scopes/import aliases, trait-use adaptations, structured types/expressions, or AST source spans and should not be treated as feature-equivalent to the AST strategy.
	- `Parser::STRATEGY_REFLECTION` is retained for compatibility; `parseFile()` delegates to the regular parser rather than loading or executing the source file
	- existing type and value string getters remain available alongside structured accessors where the AST strategy provides them
- a renderer to build PHP
	- from a defined or parsed tree structure

### Examples

The following `Example` class is used in both parser examples:

```php
<?php
namespace App;

final readonly class Example
{
	public function __construct(
		public string $message,
	) {}

	public function greet(string $name): string
	{
		return $this->message . ', ' . $name;
	}
}
```

Parse with the AST strategy and inspect the resulting structure objects:

```php
use CeusMedia\PhpParser\Parser;

$file = (new Parser())
	->setStrategy(Parser::STRATEGY_AST)
	->parseFile(__DIR__ . '/Example.php');

$example = $file->getClass('App\\Example');
$greet = $example->getMethod('greet');
$name = $greet->getParameters()['name'];

var_dump([
	'class' => $example->getNamespacedName(),
	'final' => $example->isFinal(),
	'readonly' => $example->isReadonly(),
	'properties' => array_map(
		static fn($property) => [
			'type' => $property->getStructuredType()?->toString(),
			'access' => $property->getAccess(),
			'promoted' => $property->isPromoted(),
		],
		$example->getProperties(),
	),
	'greet' => [
		'parameter' => $name->getName(),
		'parameterType' => $name->getStructuredCast()?->toString(),
		'returnType' => $greet->getReturn()?->getStructuredType()?->toString(),
	],
]);
```

This reads the parsed class modifiers, its promoted constructor property, and the `greet()` method's parameter and return types from their data objects.

The regular strategy is the default; it keeps the legacy short-name lookup:

```php
use CeusMedia\PhpParser\Parser;

$file = (new Parser())->parseFile(__DIR__ . '/Example.php');
$example = $file->getClasses()['Example'];
```

### Development setup

On the `0.6.x` branch, install development dependencies with `composer run-script dev:install-quiet`. The script sets the Composer root version expected by the development-only DocCreator dependency.

`SymbolTable` accepts parsed `File_` objects and resolves names to the corresponding structure objects. Its lookup methods return `null` for missing or duplicate fully qualified declarations; contextual `self` and `parent` resolve against their declaration, while `static` denotes the lexical class in this model.
