<?php
declare( strict_types = 1 );

namespace CeusMedia\PhpParserTest\Parser;

use CeusMedia\PhpParser\Parser;
use CeusMedia\PhpParser\Structure\Class_;
use CeusMedia\PhpParser\Structure\Constant_;
use CeusMedia\PhpParser\Structure\Enum_;
use CeusMedia\PhpParser\Structure\Expression_;
use CeusMedia\PhpParser\Structure\Function_;
use CeusMedia\PhpParser\Structure\Import_;
use CeusMedia\PhpParser\Structure\Property_;
use CeusMedia\PhpParser\Structure\SourceSpan;
use CeusMedia\PhpParser\Structure\TypeKind;
use PHPUnit\Framework\TestCase;

class AstTest extends TestCase
{
	public function testMapsAttributesModifiersAndTraitAdaptations(): void
	{
		$fileName	= tempnam( sys_get_temp_dir(), 'php-parser-source-' );
		$source		= <<<'PHP'
<?php
#[Metadata('class', flags: ['fast', 2])]
readonly class Flagged
{
	#[Metadata('property')]
	public readonly string $id;

	public function __construct(
		#[Metadata('promoted')]
		public readonly string $name,
		public string ...$labels
	) {
	}

	#[Metadata('method')]
	public function &reference(): mixed
	{
		static $value;
		return $value;
	}

}

trait FirstTrait
{
	public function run(): void {}
}

trait SecondTrait
{
	public function run(): void {}
}

class UsesTraits
{
	use FirstTrait, SecondTrait {
		FirstTrait::run insteadof SecondTrait;
		FirstTrait::run as protected runFirst;
	}
}

enum State
{
	#[Metadata('case')]
	case Ready;
	use FirstTrait;
}
PHP;
		file_put_contents( $fileName, $source );

		try{
			$file		= ( new Parser() )->setStrategy( Parser::STRATEGY_AST )->parseFile( $fileName );
			$flagged	= $file->getClasses()['Flagged'];
			$constructor	= $flagged->getMethod( '__construct' );
			$parameter	= $constructor->getParameters()['name'];
			$traitUse	= $file->getClasses()['UsesTraits']->getTraitUses()[0];

			$this->assertTrue( $flagged->isReadonly() );
			$this->assertSame( 'Metadata', $flagged->getAttributes()[0]->getName() );
			$this->assertSame( [0 => "'class'", 'flags' => "['fast', 2]"], $flagged->getAttributes()[0]->getArguments() );
			$this->assertTrue( $flagged->getMembers()['id']->isReadonly() );
			$this->assertSame( 'id', $flagged->getProperties()['id']->getName() );
			$this->assertSame( 'Metadata', $flagged->getMembers()['id']->getAttributes()[0]->getName() );
			$this->assertTrue( $parameter->isPromoted() );
			$this->assertSame( 'public', $parameter->getAccess() );
			$this->assertTrue( $parameter->isReadonly() );
			$this->assertSame( 'Metadata', $parameter->getAttributes()[0]->getName() );
			$this->assertTrue( $flagged->getProperties()['name']->isPromoted() );
			$this->assertSame( 'Metadata', $flagged->getProperties()['name']->getAttributes()[0]->getName() );
			$this->assertTrue( $constructor->getParameters()['labels']->isVariadic() );
			$this->assertTrue( $flagged->getMethod( 'reference' )->isReference() );
			$this->assertSame( 'Metadata', $flagged->getMethod( 'reference' )->getAttributes()[0]->getName() );
			$this->assertSame( ['FirstTrait', 'SecondTrait'], $traitUse->getTraits() );
			$this->assertSame( ['SecondTrait'], $traitUse->getAdaptations()[0]->getInsteadOf() );
			$this->assertSame( 'runFirst', $traitUse->getAdaptations()[1]->getAlias() );
			$this->assertSame( 'protected', $traitUse->getAdaptations()[1]->getVisibility() );
			$state	= $file->getClasses()['State'];
			$this->assertInstanceOf( Enum_::class, $state );
			$this->assertSame( 'Metadata', $state->getCaseObjects()['Ready']->getAttributes()[0]->getName() );
			$this->assertSame( ['FirstTrait' => 'FirstTrait'], $state->getUsedTraits() );
		}
		finally{
			unlink( $fileName );
		}
	}

	public function testMapsNamespacesAndImportAliases(): void
	{
		$fileName	= tempnam( sys_get_temp_dir(), 'php-parser-source-' );
		$source		= <<<'PHP'
<?php
namespace Alpha {
	use Vendor\BaseClass as BaseAlias;
	use Vendor\Package\{Thing as ThingAlias, function helper as helperAlias, const VALUE as VALUE_ALIAS};

 class Shared extends BaseAlias {}
 function utility( ThingAlias $thing ): BaseAlias {}
}

namespace Beta {
	use function Vendor\Tools\run as execute;
	use const Vendor\Config\MODE;

	class Shared {}
	function utility(): void {}
}

namespace Reused {
	use First\Dependency as DependencyAlias;
	class FirstClass {}
}

namespace Reused {
	use Second\Dependency as DependencyAlias;
	class SecondClass {}
}
PHP;
		file_put_contents( $fileName, $source );

		try{
			$file		= ( new Parser() )->setStrategy( Parser::STRATEGY_AST )->parseFile( $fileName );
			$namespaces	= $file->getNamespaces();
			$alpha		= $namespaces[0];
			$beta		= $namespaces[1];
			$reusedFirst	= $namespaces[2];
			$reusedSecond	= $namespaces[3];
			$imports	= array_map(
				static fn( Import_ $import ): array => [$import->getName(), $import->getAlias(), $import->getType()],
				$alpha->getImports()
			);

			$this->assertCount( 4, $namespaces );
			$this->assertSame( 'Alpha', $alpha->getName() );
			$this->assertSame( 'Beta', $beta->getName() );
			$this->assertSame( [
				['Vendor\\BaseClass', 'BaseAlias', Import_::TYPE_CLASS],
				['Vendor\\Package\\Thing', 'ThingAlias', Import_::TYPE_CLASS],
				['Vendor\\Package\\helper', 'helperAlias', Import_::TYPE_FUNCTION],
				['Vendor\\Package\\VALUE', 'VALUE_ALIAS', Import_::TYPE_CONSTANT],
			], $imports );
			$this->assertSame( ['Shared'], array_keys( $alpha->getClasses() ) );
			$this->assertSame( ['Shared'], array_keys( $beta->getClasses() ) );
			$this->assertSame( 'Alpha\\Shared', $alpha->getClasses()['Shared']->getNamespacedName() );
			$this->assertSame( 'Beta\\Shared', $beta->getClasses()['Shared']->getNamespacedName() );
			$this->assertSame( 'Alpha', $alpha->getFunctions()['utility']->getNamespace() );
			$this->assertSame( 'Beta', $beta->getFunctions()['utility']->getNamespace() );
			$this->assertSame( 'Alpha\\utility', $alpha->getFunctions()['utility']->getNamespacedName() );
			$this->assertSame( 'Vendor\\Tools\\run', $beta->getImports()[0]->getName() );
			$this->assertSame( 'execute', $beta->getImports()[0]->getAlias() );
			$this->assertSame( Import_::TYPE_FUNCTION, $beta->getImports()[0]->getType() );
			$this->assertSame( 'MODE', $beta->getImports()[1]->getAlias() );
			$this->assertSame( Import_::TYPE_CONSTANT, $beta->getImports()[1]->getType() );
			$this->assertSame( 'Reused', $reusedFirst->getName() );
			$this->assertSame( 'First\\Dependency', $reusedFirst->getImports()[0]->getName() );
			$this->assertSame( ['FirstClass'], array_keys( $reusedFirst->getClasses() ) );
			$this->assertSame( 'Reused', $reusedSecond->getName() );
			$this->assertSame( 'Second\\Dependency', $reusedSecond->getImports()[0]->getName() );
			$this->assertSame( ['SecondClass'], array_keys( $reusedSecond->getClasses() ) );
			$this->assertSame( 'Alpha\\Shared', $file->getClass( 'Alpha\\Shared' )->getNamespacedName() );
			$this->assertSame( 'Beta\\Shared', $file->getClass( 'Beta\\Shared' )->getNamespacedName() );
			$this->assertSame( 'Alpha\\utility', $file->getFunction( 'Alpha\\utility' )->getNamespacedName() );
			$this->assertSame( ['Alpha\\Shared', 'Beta\\Shared', 'Reused\\FirstClass', 'Reused\\SecondClass'], array_keys( $file->getClassesByNamespacedName() ) );
			$this->assertSame( 'Vendor\\BaseClass', $file->getClass( 'Alpha\\Shared' )->getExtendedClass() );
			$this->assertSame( 'Vendor\\Package\\Thing', $alpha->getFunctions()['utility']->getParameters()['thing']->getCast() );
			$return	= $alpha->getFunctions()['utility']->getReturn();
			$this->assertNotNull( $return );
			$this->assertSame( 'Vendor\\BaseClass', $return->getType() );
			$this->assertSame( 'Vendor\\BaseClass', $alpha->resolveClassName( 'BaseAlias' ) );
			$this->assertSame( 'Vendor\\Package\\Thing\\Child', $alpha->resolveClassName( 'ThingAlias\\Child' ) );
			$this->assertSame( 'Vendor\\BaseClass', $alpha->resolveClassName( '\\Vendor\\BaseClass' ) );
			$this->assertSame( 'Alpha\\LocalClass', $alpha->resolveClassName( 'namespace\\LocalClass' ) );
			$this->assertSame( 'Vendor\\Package\\helper', $alpha->resolveFunctionName( 'helperAlias' ) );
			$this->assertSame( 'Alpha\\utility', $alpha->resolveFunctionName( 'utility' ) );
			$this->assertSame( 'Vendor\\Package\\VALUE', $alpha->resolveConstantName( 'VALUE_ALIAS' ) );
			$this->assertSame( 'Alpha\\value_alias', $alpha->resolveConstantName( 'value_alias' ) );
			$this->assertSame( 'Vendor\\Config\\MODE', $beta->resolveConstantName( 'MODE' ) );
			$this->assertSame( 'Beta\\FLAG', $beta->resolveConstantName( 'FLAG' ) );
		}
		finally{
			unlink( $fileName );
		}
	}

	public function testMapsPropertiesAndConstantsToSeparateStructures(): void
	{
		$fileName	= tempnam( sys_get_temp_dir(), 'php-parser-source-' );
		file_put_contents( $fileName, <<<'PHP'
<?php
class Example
{
	public string $name = 'example';
	public const VERSION = 1;
}

interface Contract
{
	public const LABEL = 'contract';
}

trait HasValue
{
	protected int $value;
	private const LIMIT = 10;
}
PHP );

		try{
			$file		= ( new Parser() )->setStrategy( Parser::STRATEGY_AST )->parseFile( $fileName );
			$class		= $file->getClasses()['Example'];
			$interface	= $file->getInterfaces()['Contract'];
			$trait		= $file->getTraits()['HasValue'];

			$this->assertInstanceOf( Property_::class, $class->getProperties()['name'] );
			$this->assertInstanceOf( Constant_::class, $class->getConstants()['VERSION'] );
			$this->assertSame( $class->getProperties()['name'], $class->getMembers()['name'] );
			$this->assertSame( $class->getConstants()['VERSION'], $class->getMembers()['VERSION'] );
			$this->assertSame( ['LABEL'], array_keys( $interface->getConstants() ) );
			$this->assertSame( ['value'], array_keys( $trait->getProperties() ) );
			$this->assertSame( ['LIMIT'], array_keys( $trait->getConstants() ) );
		}
		finally{
			unlink( $fileName );
		}
	}

	public function testMapsGlobalConstantsToNamespaceAndFileStructures(): void
	{
		$fileName	= tempnam( sys_get_temp_dir(), 'php-parser-source-' );
		file_put_contents( $fileName, <<<'PHP'
<?php
namespace {
	const ROOT_FLAG = true;
}

namespace Alpha {
	use const Vendor\Config\MODE as MODE_ALIAS;
	const VALUE = ['items' => [1, 2]], FROM_ALIAS = MODE_ALIAS;
}

namespace Beta {
	const VALUE = 'beta';
}
PHP );

		try{
			$file		= ( new Parser() )->setStrategy( Parser::STRATEGY_AST )->parseFile( $fileName );
			$namespaces	= $file->getNamespaces();
			$root		= $namespaces[0];
			$alpha		= $namespaces[1];
			$beta		= $namespaces[2];

			$this->assertSame( ['ROOT_FLAG'], array_keys( $root->getConstants() ) );
			$this->assertSame( 'true', $root->getConstants()['ROOT_FLAG']->getValue() );
			$this->assertSame( $root, $root->getConstants()['ROOT_FLAG']->getParent() );
			$this->assertSame( ['VALUE', 'FROM_ALIAS'], array_keys( $alpha->getConstants() ) );
			$this->assertSame( "['items' => [1, 2]]", $alpha->getConstants()['VALUE']->getValue() );
			$this->assertSame( 'MODE_ALIAS', $alpha->getConstants()['FROM_ALIAS']->getValue() );
			$this->assertSame( ['VALUE'], array_keys( $beta->getConstants() ) );
			$this->assertSame( "'beta'", $beta->getConstants()['VALUE']->getValue() );
			$this->assertSame( 'true', $file->getConstant( 'ROOT_FLAG' )->getValue() );
			$this->assertSame( "['items' => [1, 2]]", $file->getConstant( 'Alpha\\VALUE' )->getValue() );
			$this->assertSame( "'beta'", $file->getConstant( 'Beta\\VALUE' )->getValue() );
			$this->assertSame( ['ROOT_FLAG', 'Alpha\\VALUE', 'Alpha\\FROM_ALIAS', 'Beta\\VALUE'], array_keys( $file->getConstantsByNamespacedName() ) );
		}
		finally{
			unlink( $fileName );
		}
	}

	public function testMapsStructuredTypesAndExpressions(): void
	{
		$fileName	= tempnam( sys_get_temp_dir(), 'php-parser-source-' );
		file_put_contents( $fileName, <<<'PHP'
<?php
namespace Structured {
use Vendor\Model as ModelAlias;

interface FirstContract {}
interface SecondContract {}

#[Metadata(value: ['nested' => 1 + 2])]
class Example
{
	public ModelAlias|(FirstContract&SecondContract)|null $value = ['sum' => 1 + 2, 'model' => new ModelAlias()];
	public const string TOKEN = ModelAlias::TOKEN;

	public function convert((FirstContract&SecondContract)|null $value = null, ?ModelAlias $model = new ModelAlias()): ?ModelAlias
	{
		return $model;
	}
}

enum State: string
{
	case Active = 'active';
}
}
PHP );

		try{
			$file		= ( new Parser() )->setStrategy( Parser::STRATEGY_AST )->parseFile( $fileName );
			$class		= $file->getClass( 'Structured\\Example' );
			$property	= $class->getProperties()['value'];
			$type		= $property->getStructuredType();
			$expression	= $property->getDefaultExpression();

			$this->assertNotNull( $type );
			$this->assertSame( TypeKind::UNION, $type->kind );
			$this->assertSame( 'Vendor\\Model', $type->types[0]->name );
			$this->assertSame( TypeKind::INTERSECTION, $type->types[1]->kind );
			$this->assertSame( 'Vendor\\Model|(Structured\\FirstContract&Structured\\SecondContract)|null', $type->toString() );
			$this->assertSame( 'Vendor\\Model|(Structured\\FirstContract&Structured\\SecondContract)|null', $property->getType() );
			$this->assertNotNull( $expression );
			$this->assertSame( 'PhpParser\\Node\\Expr\\Array_', $expression->getKind() );
			$items	= $expression->getChildren()['items'];
			$this->assertIsArray( $items );
			$this->assertInstanceOf( Expression_::class, $items[0] );
			$sum	= $items[0]->getChildren()['value'];
			$this->assertInstanceOf( Expression_::class, $sum );
			$this->assertSame( 'PhpParser\\Node\\Expr\\BinaryOp\\Plus', $sum->getKind() );

			$attribute	= $class->getAttributes()[0];
			$this->assertSame( 'PhpParser\\Node\\Expr\\Array_', $attribute->getArgumentExpressions()['value']->getKind() );
			$this->assertSame( 'PhpParser\\Node\\Expr\\ClassConstFetch', $class->getConstants()['TOKEN']->getValueExpression()?->getKind() );
			$method		= $class->getMethod( 'convert' );
			$this->assertSame( TypeKind::UNION, $method->getParameters()['value']->getStructuredCast()?->kind );
			$this->assertSame( 'PhpParser\\Node\\Expr\\ConstFetch', $method->getParameters()['value']->getDefaultExpression()?->getKind() );
			$this->assertSame( 'PhpParser\\Node\\Expr\\New_', $method->getParameters()['model']->getDefaultExpression()?->getKind() );
			$this->assertSame( TypeKind::NULLABLE, $method->getReturn()?->getStructuredType()?->kind );
			$state	= $file->getClass( 'Structured\\State' );
			$this->assertInstanceOf( Enum_::class, $state );
			if( !$state instanceof Enum_ )
				return;
			$this->assertSame( TypeKind::NAMED, $state->getBackingTypeStructure()?->kind );
			$this->assertSame( 'PhpParser\\Node\\Scalar\\String_', $state->getCaseObjects()['Active']->getValueExpression()?->getKind() );
		}
		finally{
			unlink( $fileName );
		}
	}

	public function testMapsSourceSpansAndDeclarationOrder(): void
	{
		$fileName	= tempnam( sys_get_temp_dir(), 'php-parser-source-' );
		$source		= <<<'PHP'
<?php
namespace Ordered;
use Vendor\Thing;
const FIRST = 1, SECOND = 2;
class Sample { public int $value = 1; }
function helper(): void {}
namespace Later;
class LaterSample {}
PHP;
		$source		= str_replace( "\n", "\r\n", $source );
		file_put_contents( $fileName, $source );

		try{
			$file			= ( new Parser() )->setStrategy( Parser::STRATEGY_AST )->parseFile( $fileName );
			$namespace		= $file->getNamespaces()[0];
			$declarations	= $namespace->getDeclarations();

			$this->assertSame( [
				Import_::class,
				Constant_::class,
				Constant_::class,
				Class_::class,
				Function_::class,
			], array_map( static fn( object $declaration ): string => $declaration::class, $declarations ) );
		$this->assertSame( [
				Import_::class,
				Constant_::class,
				Constant_::class,
				Class_::class,
				Function_::class,
				Class_::class,
			], array_map( static fn( object $declaration ): string => $declaration::class, $file->getDeclarations() ) );
		$this->assertSame( $file->getClass( 'Later\\LaterSample' ), $file->getDeclarations()[5] );

		$classSpan	= $file->getClass( 'Ordered\\Sample' )->getSourceSpan();
			$this->assertInstanceOf( SourceSpan::class, $classSpan );
			$this->assertSame( 'class Sample { public int $value = 1; }', substr( $source, $classSpan->startOffset, $classSpan->endOffset - $classSpan->startOffset ) );
 		$this->assertSame( 5, $classSpan->startLine );
 		$this->assertSame( 1, $classSpan->startColumn );
 		$this->assertSame( strlen( $source ), $file->getSourceSpan()?->endOffset );

 		$importSpan	= $declarations[0]->getSourceSpan();
 		$this->assertNotNull( $importSpan );
 		$this->assertSame( 'Vendor\\Thing', substr( $source, $importSpan->startOffset, $importSpan->endOffset - $importSpan->startOffset ) );

			$propertySpan	= $file->getClass( 'Ordered\\Sample' )->getProperties()['value']->getSourceSpan();
			$this->assertNotNull( $propertySpan );
			$this->assertSame( '$value = 1', substr( $source, $propertySpan->startOffset, $propertySpan->endOffset - $propertySpan->startOffset ) );
			$this->assertSame( 27, $propertySpan->startColumn );
		}
		finally{
			unlink( $fileName );
		}
	}
}