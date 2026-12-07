<?php
declare( strict_types = 1 );

namespace CeusMedia\PhpParserTest\Parser;

use CeusMedia\PhpParser\Parser\Regular as RegularParser;
use CeusMedia\PhpParser\Structure\Class_;
use CeusMedia\PhpParser\Structure\Constant_;
use CeusMedia\PhpParser\Structure\Property_;
use PHPUnit\Framework\TestCase;

class RegularPhp83Test extends TestCase
{
	public function testParsesPhp83SpecificRegularFeatures(): void
	{
		$fileName	= $this->createSourceFile( <<<'PHP'
<?php
#[\Attribute]
class Marker {}
class Legacy
{
	public $label = 'legacy';
	readonly public string $name;
}
#[Marker] readonly class ReadonlyExample
{
	public const string VERSION = '1.0';
	public function __construct(array $options = ['keys' => [1, 2]])
	{
	}
}
PHP );

		try{
			$file		= ( new RegularParser() )->parseFile( $fileName, '' );
			$classes	= $file->getClasses();
			$this->assertArrayHasKey( 'ReadonlyExample', $classes );
			$this->assertInstanceOf( Class_::class, $classes['ReadonlyExample'] );
			$this->assertTrue( $classes['ReadonlyExample']->isReadonly() );
			$this->assertInstanceOf( Property_::class, $classes['Legacy']->getProperties()['label'] );
			$this->assertSame( "'legacy'", $classes['Legacy']->getProperties()['label']->getDefault() );
			$this->assertTrue( $classes['Legacy']->getProperties()['name']->isReadonly() );

			$members	= $classes['ReadonlyExample']->getMembers();
			$this->assertArrayHasKey( 'VERSION', $members );
			$this->assertInstanceOf( Constant_::class, $classes['ReadonlyExample']->getConstants()['VERSION'] );
			$parameters	= $classes['ReadonlyExample']->getMethod( '__construct' )->getParameters();
			$this->assertSame( "['keys' => [1, 2]]", $parameters['options']->getDefault() );
		}
		finally{
			unlink( $fileName );
		}
	}

	protected function createSourceFile( string $source ): string
	{
		$fileName	= tempnam( sys_get_temp_dir(), 'php-parser-source-' );
		file_put_contents( $fileName, $source );
		return $fileName;
	}
}