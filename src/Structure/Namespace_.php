<?php
declare(strict_types=1);

namespace CeusMedia\PhpParser\Structure;

use CeusMedia\PhpParser\Structure\Traits\HasLineInFile;

class Namespace_
{
	use HasLineInFile;

	/** @var list<Import_> */
	protected array $imports	= [];

	/** @var array<string, Class_> */
	protected array $classes	= [];

	/** @var array<string, Interface_> */
	protected array $interfaces	= [];

	/** @var array<string, Trait_> */
	protected array $traits	= [];

	/** @var array<string, Function_> */
	protected array $functions	= [];

	/** @var array<string, Constant_> */
	protected array $constants	= [];

	/** @var list<Import_|Class_|Interface_|Trait_|Function_|Constant_> */
	protected array $declarations	= [];

	public function __construct( protected ?string $name = NULL )
	{
	}

	public function addClass( Class_ $class ): self
	{
		$this->classes[$class->getName() ?? $class->getNamespacedName()]	= $class;
		$this->declarations[]	= $class;
		return $this;
	}

	public function addConstant( Constant_ $constant ): self
	{
		$this->constants[$constant->getName() ?? '']	= $constant;
		$this->declarations[]	= $constant;
		return $this;
	}

	public function addFunction( Function_ $function ): self
	{
		$this->functions[$function->getName() ?? $function->getNamespacedName()]	= $function;
		$this->declarations[]	= $function;
		return $this;
	}

	public function addImport( Import_ $import ): self
	{
		$this->imports[]	= $import;
		$this->declarations[]	= $import;
		return $this;
	}

	public function addInterface( Interface_ $interface ): self
	{
		$this->interfaces[$interface->getName() ?? $interface->getNamespacedName()]	= $interface;
		$this->declarations[]	= $interface;
		return $this;
	}

	public function addTrait( Trait_ $trait ): self
	{
		$this->traits[$trait->getName() ?? $trait->getNamespacedName()]	= $trait;
		$this->declarations[]	= $trait;
		return $this;
	}

	/** @return array<string, Class_> */
	public function getClasses(): array
	{
		return $this->classes;
	}

	/** @return array<string, Constant_> */
	public function getConstants(): array
	{
		return $this->constants;
	}

	/** @return list<Import_|Class_|Interface_|Trait_|Function_|Constant_> */
	public function getDeclarations(): array
	{
		return $this->declarations;
	}

	/** @return array<string, Function_> */
	public function getFunctions(): array
	{
		return $this->functions;
	}

	/** @return list<Import_> */
	public function getImports(): array
	{
		return $this->imports;
	}

	/** @return array<string, Interface_> */
	public function getInterfaces(): array
	{
		return $this->interfaces;
	}

	public function getName(): ?string
	{
		return $this->name;
	}

	/** @return array<string, Trait_> */
	public function getTraits(): array
	{
		return $this->traits;
	}

	public function resolveClassName( string $name ): string
	{
		return $this->resolveImportedName( $name, Import_::TYPE_CLASS );
	}

	public function resolveFunctionName( string $name ): string
	{
		return $this->resolveImportedName( $name, Import_::TYPE_FUNCTION );
	}

	public function resolveConstantName( string $name ): string
	{
		return $this->resolveImportedName( $name, Import_::TYPE_CONSTANT );
	}

	protected function resolveImportedName( string $name, string $type ): string
	{
		$name	= trim( $name );
		if( str_starts_with( $name, '\\' ) )
			return ltrim( $name, '\\' );

		if( 0 === strncasecmp( $name, 'namespace\\', 10 ) )
			return $this->prependNamespace( substr( $name, 10 ) );

		$parts	= explode( '\\', $name, 2 );
		$alias	= $parts[0];
		foreach( $this->imports as $import ){
			$aliasMatches	= $type === Import_::TYPE_CONSTANT
				? $import->getAlias() === $alias
				: 0 === strcasecmp( $import->getAlias(), $alias );
			if( $import->getType() !== $type || !$aliasMatches )
				continue;
			$suffix	= $parts[1] ?? '';
			return $import->getName().( '' !== $suffix ? '\\'.$suffix : '' );
		}
		return $this->prependNamespace( $name );
	}

	protected function prependNamespace( string $name ): string
	{
		return NULL !== $this->name && '' !== $this->name ? $this->name.'\\'.$name : $name;
	}
}