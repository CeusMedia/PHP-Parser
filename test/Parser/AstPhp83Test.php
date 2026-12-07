<?php
declare( strict_types = 1 );

namespace CeusMedia\PhpParserTest\Parser;

use CeusMedia\PhpParser\Parser;
use CeusMedia\PhpParser\Structure\Class_;
use PHPUnit\Framework\TestCase;

class AstPhp83Test extends TestCase
{
	public function testParsesTypedConstantsWithoutExecutingSource(): void
	{
		$marker		= tempnam( sys_get_temp_dir(), 'php-parser-marker-' );
		$fileName	= tempnam( sys_get_temp_dir(), 'php-parser-source-' );
		$source		= <<<'PHP'
<?php
file_put_contents( MARKER, 'executed' );

interface Contract
{
	public const int LIMIT = 3;
}

class ExampleClass
{
	final public const string VERSION = '1.0';
}
PHP;
		$source		= str_replace( 'MARKER', var_export( $marker, TRUE ), $source );
		file_put_contents( $fileName, $source );
		unlink( $marker );

		try{
			$file		= ( new Parser() )->setStrategy( Parser::STRATEGY_AST )->parseFile( $fileName );
			$classes	= $file->getClasses();

			$this->assertArrayHasKey( 'ExampleClass', $classes );
			$this->assertInstanceOf( Class_::class, $classes['ExampleClass'] );
			$this->assertTrue( $classes['ExampleClass']->getMembers()['VERSION']->isFinal() );
			$this->assertSame( 'int', $file->getInterfaces()['Contract']->getMembers()['LIMIT']->getType() );
			$this->assertSame( '3', $file->getInterfaces()['Contract']->getMembers()['LIMIT']->getDefault() );
			$this->assertFileDoesNotExist( $marker );
		}
		finally{
			unlink( $fileName );
			if( file_exists( $marker ) )
				unlink( $marker );
		}
	}
}