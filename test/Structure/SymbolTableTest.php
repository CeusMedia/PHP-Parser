<?php
declare(strict_types=1);

namespace CeusMedia\PhpParserTest\Structure;

use CeusMedia\PhpParser\Parser;
use CeusMedia\PhpParser\Structure\Class_;
use CeusMedia\PhpParser\Structure\Constant_;
use CeusMedia\PhpParser\Structure\File_;
use CeusMedia\PhpParser\Structure\Function_;
use CeusMedia\PhpParser\Structure\Interface_;
use CeusMedia\PhpParser\Structure\SymbolTable;
use CeusMedia\PhpParser\Structure\Trait_;
use PHPUnit\Framework\TestCase;
use RuntimeException;

class SymbolTableTest extends TestCase
{
	public function testResolvesProjectSymbolsAndRelationshipsAcrossFiles(): void
	{
		$dependencyFile	= tempnam( sys_get_temp_dir(), 'php-parser-dependency-' );
		$consumerFile	= tempnam( sys_get_temp_dir(), 'php-parser-consumer-' );
		if( !is_string( $dependencyFile ) || !is_string( $consumerFile ) )
			throw new RuntimeException( 'Cannot create temporary PHP source files' );

		file_put_contents( $dependencyFile, <<<'PHP'
<?php
namespace Vendor\Base;
class Base {}

namespace Vendor\Contracts;
interface Contract {}

namespace Vendor\Concerns;
trait Logs {}

namespace Vendor\Support;
class Result {}
class AlternateResult {}
function helper(): void {}
const FEATURE = true;
PHP );
		file_put_contents( $consumerFile, <<<'PHP'
<?php
namespace App;
use Vendor\Base\Base as BaseAlias;
use Vendor\Contracts\Contract as ContractAlias;
use Vendor\Concerns\Logs;
use Vendor\Support\Result as ResultAlias;
use Vendor\Support\AlternateResult as AlternateAlias;
use function Vendor\Support\helper as helperAlias;
use const Vendor\Support\FEATURE as FEATURE_ALIAS;

class Service extends BaseAlias implements ContractAlias
{
	use Logs;
	public function result(): ResultAlias|AlternateAlias { return new ResultAlias(); }
}
PHP );

		try{
			$parser		= ( new Parser() )->setStrategy( Parser::STRATEGY_AST );
			$dependency	= $parser->parseFile( $dependencyFile );
			$consumer	= $parser->parseFile( $consumerFile );
			$table		= new SymbolTable( $dependency, $consumer );
			$namespace	= $consumer->getNamespaces()[0];
			$service	= $consumer->getClass( 'App\\Service' );
			$base		= $dependency->getClass( 'Vendor\\Base\\Base' );
			$contract	= $dependency->getInterface( 'Vendor\\Contracts\\Contract' );
			$trait		= $dependency->getTrait( 'Vendor\\Concerns\\Logs' );
			$result		= $dependency->getClass( 'Vendor\\Support\\Result' );
			$alternate	= $dependency->getClass( 'Vendor\\Support\\AlternateResult' );

			self::assertSame( $base, $table->getParentClass( $service ) );
			self::assertSame( [$contract], $table->getImplementedInterfaces( $service ) );
			self::assertSame( [$trait], $table->getUsedTraits( $service ) );
			self::assertSame( $result, $table->resolveClass( 'ResultAlias', $namespace ) );
			self::assertSame( $result, $table->resolveClass( strtolower( $result->getNamespacedName() ) ) );
			self::assertSame( $service, $table->resolveClass( 'self', $namespace, $service ) );
			self::assertSame( $service, $table->resolveClass( 'static', $namespace, $service ) );
			self::assertSame( $base, $table->resolveClass( 'parent', $namespace, $service ) );

			$returnType	= $service->getMethod( 'result' )->getReturn()?->getStructuredType();
			self::assertNotNull( $returnType );
			self::assertSame( [$result, $alternate], $table->resolveTypeSymbols( $returnType, $namespace, $service ) );
			self::assertInstanceOf( Function_::class, $table->resolveFunction( 'helperAlias', $namespace ) );
			self::assertInstanceOf( Constant_::class, $table->resolveConstant( 'FEATURE_ALIAS', $namespace ) );
			self::assertNull( $table->resolveConstant( 'feature_alias', $namespace ) );
			self::assertNull( $table->resolveConstant( 'Vendor\\Support\\feature' ) );
			self::assertInstanceOf( Interface_::class, $table->resolveInterface( 'ContractAlias', $namespace ) );
			self::assertInstanceOf( Trait_::class, $table->resolveTrait( 'Logs', $namespace ) );
			self::assertSame( [$dependency, $consumer], $table->getFiles() );
		}
		finally{
			unlink( $dependencyFile );
			unlink( $consumerFile );
		}
	}

	public function testUnresolvedAndAmbiguousNamesReturnNull(): void
	{
		$first	= new Class_( 'Duplicate' );
		$first->setNamespace( 'One' );
		$firstFile	= new File_();
		$firstFile->addClass( $first );

		$second	= new Class_( 'Duplicate' );
		$second->setNamespace( 'One' );
		$secondFile	= new File_();
		$secondFile->addClass( $second );

		$table	= new SymbolTable( $firstFile, $secondFile );
		self::assertNull( $table->resolveClass( 'One\\Duplicate' ) );
		self::assertNull( $table->resolveClass( 'Unknown' ) );
	}
}