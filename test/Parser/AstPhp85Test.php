<?php
declare( strict_types = 1 );

namespace CeusMedia\PhpParserTest\Parser;

use CeusMedia\PhpParser\Parser;
use CeusMedia\PhpParser\Structure\File_;
use PHPUnit\Framework\TestCase;

class AstPhp85Test extends TestCase
{
	public function testParsesPhp85CloneAndPipeSyntax(): void
	{
		$fileName	= tempnam( sys_get_temp_dir(), 'php-parser-php85-' );
		if( FALSE === $fileName )
			throw new \RuntimeException( 'Could not create temporary source file' );
		$source		= <<<'PHP'
<?php
function copyWith( object $source ): object
{
	return clone( $source, ['name' => 'new'] );
}

function normalize( string $value ): string
{
	return $value |> trim( ... );
}
PHP;
		file_put_contents( $fileName, $source );

		try{
			$file	= ( new Parser() )->setStrategy( Parser::STRATEGY_AST )->parseFile( $fileName );

			$this->assertInstanceOf( File_::class, $file );
			$this->assertArrayHasKey( 'copyWith', $file->getFunctions() );
			$this->assertArrayHasKey( 'normalize', $file->getFunctions() );
		}
		finally{
			unlink( $fileName );
		}
	}
}