<?php
declare( strict_types = 1 );

namespace CeusMedia\PhpParserTest\Parser;

use CeusMedia\PhpParser\Parser\Reflection as ReflectionParser;
use PHPUnit\Framework\TestCase;

class ReflectionTest extends TestCase
{
	public function testReflectionParserDoesNotExecuteSource(): void
	{
		$marker		= tempnam( sys_get_temp_dir(), 'php-parser-marker-' );
		$fileName	= $this->createSourceFile( '<?php'.PHP_EOL.'file_put_contents('.var_export( $marker, TRUE ).', "executed");'.PHP_EOL.'class Safe {}' );
		unlink( $marker );

		try{
			$file	= ( new ReflectionParser() )->parseFile( $fileName, '' );
			$this->assertArrayHasKey( 'Safe', $file->getClasses() );
			$this->assertFileDoesNotExist( $marker );
		}
		finally{
			unlink( $fileName );
			if( file_exists( $marker ) )
				unlink( $marker );
		}
	}

	protected function createSourceFile( string $source ): string
	{
		$fileName	= tempnam( sys_get_temp_dir(), 'php-parser-source-' );
		file_put_contents( $fileName, $source );
		return $fileName;
	}
}