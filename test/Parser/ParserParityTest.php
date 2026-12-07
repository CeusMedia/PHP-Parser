<?php
declare( strict_types = 1 );

namespace CeusMedia\PhpParserTest\Parser;

use CeusMedia\PhpParser\Parser;
use CeusMedia\PhpParser\Structure\Class_;
use CeusMedia\PhpParser\Structure\Constant_;
use CeusMedia\PhpParser\Structure\Enum_;
use CeusMedia\PhpParser\Structure\File_;
use CeusMedia\PhpParser\Structure\Function_;
use CeusMedia\PhpParser\Structure\Interface_;
use CeusMedia\PhpParser\Structure\Method_;
use CeusMedia\PhpParser\Structure\Parameter_;
use CeusMedia\PhpParser\Structure\Property_;
use CeusMedia\PhpParser\Structure\Trait_;
use PHPUnit\Framework\TestCase;
use UnexpectedValueException;

class ParserParityTest extends TestCase
{
	public function testRegularAndAstParsersMapSharedDeclarationsEqually(): void
	{
		$fileName	= tempnam( sys_get_temp_dir(), 'php-parser-source-' );
		if( FALSE === $fileName )
			$this->fail( 'Could not create a temporary source file.' );

		file_put_contents( $fileName, <<<'PHP'
<?php
interface ParityContract
{
	public function identify( string $id ): ?string;
}

	trait ParityTrait
	{
		protected function format( int $id = 1 ): string
		{
			return (string) $id;
		}
	}

	abstract class ParityBase implements ParityContract
	{
		public const int LIMIT = 7;
		protected static ?string $label = null;

		abstract public function identify( string $id ): ?string;
	}

	final class ParityExample extends ParityBase
	{
		use ParityTrait;

		private int $count = 0;

		public function __construct( public readonly string $name, private int $initialCount = 0 ): void
		{
		}

		public static function create( string $name = 'guest' ): self
		{
			return new self( $name );
		}

		public function identify( string $id ): ?string
		{
			return $id;
		}
}

	enum ParityState: string
{
	case Ready = 'ready';

	public function label(): string
	{
		return $this->value;
	}
}

function parityHelper( array $items = [], int ...$ids ): int
{
	return count( $items ) + count( $ids );
}
PHP );

		try{
			$regularFile	= ( new Parser() )
				->setStrategy( Parser::STRATEGY_REGULAR )
				->parseFile( $fileName );
			$astFile	= ( new Parser() )
				->setStrategy( Parser::STRATEGY_AST )
				->parseFile( $fileName );

			$expected	= [
				'classes' => [
					'ParityBase' => [
						'abstract' => TRUE,
						'parent' => NULL,
						'interfaces' => ['ParityContract'],
						'properties' => [
							'label' => [
								'type' => '?string', 'default' => 'null', 'access' => 'protected',
								'static' => TRUE, 'readonly' => FALSE, 'promoted' => FALSE,
							],
						],
						'constants' => [
							'LIMIT' => [
								'type' => 'int', 'value' => '7', 'access' => 'public', 'final' => FALSE,
							],
						],
						'methods' => [
							'identify' => [
								'access' => 'public', 'abstract' => TRUE, 'final' => FALSE, 'static' => FALSE,
								'parameters' => [
									'id' => [
										'type' => 'string', 'default' => NULL, 'reference' => FALSE,
										'variadic' => FALSE, 'promoted' => FALSE, 'readonly' => FALSE,
										'access' => NULL,
									],
								],
								'returnType' => '?string',
							],
						],
					],
					'ParityExample' => [
						'final' => TRUE,
						'parent' => 'ParityBase',
						'interfaces' => [],
						'usedTraits' => ['ParityTrait'],
						'properties' => [
							'count' => [
								'type' => 'int', 'default' => '0', 'access' => 'private',
								'static' => FALSE, 'readonly' => FALSE, 'promoted' => FALSE,
							],
							'name' => [
								'type' => 'string', 'default' => NULL, 'access' => 'public',
								'static' => FALSE, 'readonly' => TRUE, 'promoted' => TRUE,
							],
							'initialCount' => [
								'type' => 'int', 'default' => '0', 'access' => 'private',
								'static' => FALSE, 'readonly' => FALSE, 'promoted' => TRUE,
							],
						],
						'methods' => [
							'__construct' => [
								'access' => 'public', 'abstract' => FALSE, 'final' => FALSE, 'static' => FALSE,
								'parameters' => [
									'name' => [
										'type' => 'string', 'default' => NULL, 'reference' => FALSE,
										'variadic' => FALSE, 'promoted' => TRUE, 'readonly' => TRUE,
										'access' => 'public',
									],
									'initialCount' => [
										'type' => 'int', 'default' => '0', 'reference' => FALSE,
										'variadic' => FALSE, 'promoted' => TRUE, 'readonly' => FALSE,
										'access' => 'private',
									],
								],
								'returnType' => 'void',
							],
							'create' => [
								'access' => 'public', 'abstract' => FALSE, 'final' => FALSE, 'static' => TRUE,
								'parameters' => [
									'name' => [
										'type' => 'string', 'default' => "'guest'", 'reference' => FALSE,
										'variadic' => FALSE, 'promoted' => FALSE, 'readonly' => FALSE,
										'access' => NULL,
									],
								],
								'returnType' => 'self',
							],
							'identify' => [
								'access' => 'public', 'abstract' => FALSE, 'final' => FALSE, 'static' => FALSE,
								'parameters' => [
									'id' => [
										'type' => 'string', 'default' => NULL, 'reference' => FALSE,
										'variadic' => FALSE, 'promoted' => FALSE, 'readonly' => FALSE,
										'access' => NULL,
									],
								],
								'returnType' => '?string',
							],
						],
					],
				],
				'interfaces' => [
					'ParityContract' => [
						'methods' => [
							'identify' => [
								'access' => 'public', 'abstract' => FALSE, 'final' => FALSE, 'static' => FALSE,
								'parameters' => [
									'id' => [
										'type' => 'string', 'default' => NULL, 'reference' => FALSE,
										'variadic' => FALSE, 'promoted' => FALSE, 'readonly' => FALSE,
										'access' => NULL,
									],
								],
								'returnType' => '?string',
							],
						],
					],
				],
				'traits' => [
					'ParityTrait' => [
						'methods' => [
							'format' => [
								'access' => 'protected', 'abstract' => FALSE, 'final' => FALSE, 'static' => FALSE,
								'parameters' => [
									'id' => [
										'type' => 'int', 'default' => '1', 'reference' => FALSE,
										'variadic' => FALSE, 'promoted' => FALSE, 'readonly' => FALSE,
										'access' => NULL,
									],
								],
								'returnType' => 'string',
							],
						],
					],
				],
				'enums' => [
					'ParityState' => [
						'backingType' => 'string',
						'cases' => ['Ready' => "'ready'"],
						'methods' => [
							'label' => [
								'access' => 'public', 'abstract' => FALSE, 'final' => FALSE, 'static' => FALSE,
								'parameters' => [],
								'returnType' => 'string',
							],
						],
					],
				],
				'functions' => [
					'parityHelper' => [
						'parameters' => [
							'items' => [
								'type' => 'array', 'default' => '[]', 'reference' => FALSE,
								'variadic' => FALSE, 'promoted' => FALSE, 'readonly' => FALSE,
								'access' => NULL,
							],
							'ids' => [
								'type' => 'int', 'default' => NULL, 'reference' => FALSE,
								'variadic' => TRUE, 'promoted' => FALSE, 'readonly' => FALSE,
								'access' => NULL,
							],
						],
						'returnType' => 'int',
					],
				],
			];
			$this->assertSame( $expected, $this->getSharedStructure( $regularFile ) );
			$this->assertSame( $expected, $this->getSharedStructure( $astFile ) );
		}
		finally{
			unlink( $fileName );
		}
	}

	/**
	 * @return array<string, array<string, mixed>>
	 */
	private function getSharedStructure( File_ $file ): array
	{
		$enum	= $file->getClass( 'ParityState' );
		if( !$enum instanceof Enum_ )
			throw new UnexpectedValueException( 'The parsed enum has an unexpected structure.' );
		return [
			'classes' => [
				'ParityBase' => [
					'abstract' => $file->getClass( 'ParityBase' )->isAbstract(),
					'parent' => $this->referenceName( $file->getClass( 'ParityBase' )->getExtendedClass() ),
					'interfaces' => $this->referenceNames( $file->getClass( 'ParityBase' )->getImplementedInterfaces() ),
					'properties' => $this->properties( $file->getClass( 'ParityBase' )->getProperties() ),
					'constants' => $this->constants( $file->getClass( 'ParityBase' )->getConstants() ),
					'methods' => $this->methods( $file->getClass( 'ParityBase' )->getMethods() ),
				],
				'ParityExample' => [
					'final' => $file->getClass( 'ParityExample' )->isFinal(),
					'parent' => $this->referenceName( $file->getClass( 'ParityExample' )->getExtendedClass() ),
					'interfaces' => $this->referenceNames( $file->getClass( 'ParityExample' )->getImplementedInterfaces() ),
					'usedTraits' => $this->referenceNames( $file->getClass( 'ParityExample' )->getUsedTraits() ),
					'properties' => $this->properties( $file->getClass( 'ParityExample' )->getProperties() ),
					'methods' => $this->methods( $file->getClass( 'ParityExample' )->getMethods() ),
				],
			],
			'interfaces' => [
				'ParityContract' => [
					'methods' => $this->methods( $file->getInterface( 'ParityContract' )->getMethods() ),
				],
			],
			'traits' => [
				'ParityTrait' => [
					'methods' => $this->methods( $file->getTrait( 'ParityTrait' )->getMethods() ),
				],
			],
			'enums' => [
				'ParityState' => [
					'backingType' => $enum->getBackingType(),
					'cases' => $enum->getCases(),
					'methods' => $this->methods( $enum->getMethods() ),
				],
			],
			'functions' => [
				'parityHelper' => $this->functionStructure( $file->getFunction( 'parityHelper' ) ),
			],
		];
	}

	/** @param array<string, Property_> $properties */
	private function properties( array $properties ): array
	{
		$data	= [];
		foreach( $properties as $name => $property )
			$data[$name] = [
				'type' => $this->nullableString( $property->getType(), 'property type' ),
				'default' => $this->nullableString( $property->getDefault(), 'property default' ),
				'access' => $property->getAccess(),
				'static' => $property->isStatic(),
				'readonly' => $property->isReadonly(),
				'promoted' => $property->isPromoted(),
			];
		return $data;
	}

	/** @param array<string, Constant_> $constants */
	private function constants( array $constants ): array
	{
		$data	= [];
		foreach( $constants as $name => $constant )
			$data[$name] = [
				'type' => $this->nullableString( $constant->getType(), 'constant type' ),
				'value' => $constant->getValue(),
				'access' => $constant->getAccess(),
				'final' => $constant->isFinal(),
			];
		return $data;
	}

	/** @param array<string, Method_> $methods */
	private function methods( array $methods ): array
	{
		$data	= [];
		foreach( $methods as $name => $method )
			$data[$name] = [
				'access' => $method->getAccess(),
				'abstract' => $method->isAbstract(),
				'final' => $method->isFinal(),
				'static' => $method->isStatic(),
			] + $this->functionStructure( $method );
		return $data;
	}

	private function functionStructure( Function_ $function ): array
	{
		$parameters	= [];
		foreach( $function->getParameters() as $parameter ){
			if( !$parameter instanceof Parameter_ )
				continue;
			$name	= $parameter->getName();
			if( NULL === $name )
				throw new UnexpectedValueException( 'The parsed parameter has no name.' );
			$parameters[$name] = [
				'type' => $this->nullableString( $parameter->getCast(), 'parameter type' ),
				'default' => $this->nullableString( $parameter->getDefault(), 'parameter default' ),
				'reference' => $parameter->isReference(),
				'variadic' => $parameter->isVariadic(),
				'promoted' => $parameter->isPromoted(),
				'readonly' => $parameter->isReadonly(),
				'access' => $parameter->getAccess(),
			];
		}
		return [
			'parameters' => $parameters,
			'returnType' => $this->nullableString( $function->getReturn()?->getType(), 'return type' ),
		];
	}

	private function referenceName( Class_|Interface_|Trait_|string|null $reference ): ?string
	{
		if( NULL === $reference )
			return NULL;
		if( is_string( $reference ) )
			return $reference;
		$name	= $reference->getName();
		if( NULL === $name )
			throw new UnexpectedValueException( 'The parsed reference has no name.' );
		return $name;
	}

	/** @param array<string, Class_|Interface_|Trait_|string> $references */
	private function referenceNames( array $references ): array
	{
		$names	= [];
		foreach( $references as $reference ){
			$name	= $this->referenceName( $reference );
			if( NULL !== $name )
				$names[] = $name;
		}
		return $names;
	}

	/**
	 * Structure getters expose some values as mixed; this test only compares string or null metadata.
	 */
	private function nullableString( mixed $value, string $field ): ?string
	{
		if( NULL !== $value && !is_string( $value ) )
			throw new UnexpectedValueException( 'The parsed '.$field.' is not a string.' );
		return $value;
	}

}