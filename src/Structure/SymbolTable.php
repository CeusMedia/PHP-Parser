<?php
declare(strict_types=1);

namespace CeusMedia\PhpParser\Structure;

class SymbolTable
{
	/** @var list<File_> */
	protected array $files			= [];

	/** @var array<int, true> */
	protected array $fileIds		= [];

	/** @var array<string, list<Class_>> */
	protected array $classes		= [];

	/** @var array<string, list<Interface_>> */
	protected array $interfaces	= [];

	/** @var array<string, list<Trait_>> */
	protected array $traits		= [];

	/** @var array<string, list<Function_>> */
	protected array $functions	= [];

	/** @var array<string, list<Constant_>> */
	protected array $constants	= [];

	/** @var array<int, Namespace_> */
	protected array $namespacesByDeclaration	= [];

	public function __construct( File_ ...$files )
	{
		foreach( $files as $file )
			$this->addFile( $file );
	}

	public function addFile( File_ $file ): self
	{
		$fileId	= spl_object_id( $file );
		if( isset( $this->fileIds[$fileId] ) )
			return $this;
		$this->fileIds[$fileId]	= TRUE;
		$this->files[]				= $file;

		foreach( $file->getNamespaces() as $namespace ){
			foreach( $namespace->getDeclarations() as $declaration )
				$this->namespacesByDeclaration[spl_object_id( $declaration )]	= $namespace;
		}

		foreach( $file->getClassesByNamespacedName() as $name => $class )
			$this->addSymbol( $this->classes, $name, $class );
		foreach( $file->getInterfacesByNamespacedName() as $name => $interface )
			$this->addSymbol( $this->interfaces, $name, $interface );
		foreach( $file->getTraitsByNamespacedName() as $name => $trait )
			$this->addSymbol( $this->traits, $name, $trait );
		foreach( $file->getFunctionsByNamespacedName() as $name => $function )
			$this->addSymbol( $this->functions, $name, $function );
		foreach( $file->getConstantsByNamespacedName() as $name => $constant )
			$this->addExactSymbol( $this->constants, $name, $constant );

		return $this;
	}

	/** @return list<File_> */
	public function getFiles(): array
	{
		return $this->files;
	}

	public function getNamespaceFor( object $declaration ): ?Namespace_
	{
		return $this->namespacesByDeclaration[spl_object_id( $declaration )] ?? NULL;
	}

	public function resolveClass(
		string $name,
		?Namespace_ $namespace = NULL,
		Class_|Interface_|Trait_|NULL $context = NULL
	): Class_|Interface_|Trait_|NULL
	{
		$specialName	= strtolower( trim( $name ) );
		if( in_array( $specialName, ['self', 'static'], TRUE ) && NULL !== $context )
			return $context;
		if( 'parent' === $specialName && NULL !== $context ){
			if( $context instanceof Class_ ){
				$parent	= $context->getExtendedClass();
				if( $parent instanceof Class_ )
					return $parent;
				if( is_string( $parent ) )
					return $this->resolveClassReference( $parent, $namespace ?? $this->scopeForDeclaration( $context ) );
			}
			if( $context instanceof Interface_ ){
				$parent	= $context->getExtendedInterface();
				if( $parent instanceof Interface_ )
					return $parent;
				if( is_string( $parent ) )
					return $this->resolveInterfaceReference( $parent, $namespace ?? $this->scopeForDeclaration( $context ) );
			}
			return NULL;
		}

		$namespace	??= NULL !== $context ? $this->getNamespaceFor( $context ) : NULL;
		if( NULL === $namespace && NULL !== $context )
			$namespace	= new Namespace_( $context->getNamespace() );
		$resolvedName	= NULL !== $namespace ? $namespace->resolveClassName( $name ) : ltrim( trim( $name ), '\\' );
		$matches	= [];
		$key		= $this->normalizePhpName( $resolvedName );
		foreach( [$this->classes, $this->interfaces, $this->traits] as $symbols )
			foreach( $symbols[$key] ?? [] as $symbol )
				$matches[spl_object_id( $symbol )]	= $symbol;
		foreach( $matches as $match )
			return 1 === count( $matches ) ? $match : NULL;
		return NULL;
	}

	public function resolveInterface( string $name, ?Namespace_ $namespace = NULL ): ?Interface_
	{
		$resolvedName	= NULL !== $namespace ? $namespace->resolveClassName( $name ) : ltrim( trim( $name ), '\\' );
		return $this->getUniqueSymbol( $this->interfaces, $this->normalizePhpName( $resolvedName ) );
	}

	public function resolveTrait( string $name, ?Namespace_ $namespace = NULL ): ?Trait_
	{
		$resolvedName	= NULL !== $namespace ? $namespace->resolveClassName( $name ) : ltrim( trim( $name ), '\\' );
		return $this->getUniqueSymbol( $this->traits, $this->normalizePhpName( $resolvedName ) );
	}

	public function resolveFunction( string $name, ?Namespace_ $namespace = NULL ): ?Function_
	{
		$resolvedName	= NULL !== $namespace ? $namespace->resolveFunctionName( $name ) : ltrim( trim( $name ), '\\' );
		return $this->getUniqueSymbol( $this->functions, $this->normalizePhpName( $resolvedName ) );
	}

	public function resolveConstant( string $name, ?Namespace_ $namespace = NULL ): ?Constant_
	{
		$resolvedName	= NULL !== $namespace ? $namespace->resolveConstantName( $name ) : ltrim( trim( $name ), '\\' );
		return $this->getUniqueSymbol( $this->constants, $resolvedName );
	}

	public function getParentClass( Class_ $class ): ?Class_
	{
		$parent	= $class->getExtendedClass();
		if( $parent instanceof Class_ )
			return $parent;
		if( !is_string( $parent ) )
			return NULL;
		$resolved	= $this->resolveClassReference( $parent, $this->scopeForDeclaration( $class ), $class );
		return $resolved instanceof Class_ ? $resolved : NULL;
	}

	/** @return list<Interface_> */
	public function getImplementedInterfaces( Class_ $class ): array
	{
		$interfaces	= [];
		$namespace	= $this->scopeForDeclaration( $class );
		foreach( $class->getImplementedInterfaces() as $interface ){
			if( $interface instanceof Interface_ )
				$interfaces[spl_object_id( $interface )]	= $interface;
			else if( is_string( $interface ) ){
				$resolved	= $this->resolveInterfaceReference( $interface, $namespace );
				if( NULL !== $resolved )
					$interfaces[spl_object_id( $resolved )]	= $resolved;
			}
		}
		return array_values( $interfaces );
	}

	/** @return list<Interface_> */
	public function getExtendedInterfaces( Interface_ $interface ): array
	{
		$parent	= $interface->getExtendedInterface();
		if( $parent instanceof Interface_ )
			return [$parent];
		if( is_string( $parent ) ){
			$resolved	= $this->resolveInterfaceReference( $parent, $this->scopeForDeclaration( $interface ) );
			return NULL !== $resolved ? [$resolved] : [];
		}
		return [];
	}

	/** @return list<Trait_> */
	public function getUsedTraits( Class_|Trait_ $declaration ): array
	{
		$traits		= [];
		$namespace	= $this->scopeForDeclaration( $declaration );
		foreach( $declaration->getUsedTraits() as $trait ){
			if( $trait instanceof Trait_ )
				$traits[spl_object_id( $trait )]	= $trait;
			else if( is_string( $trait ) ){
				$resolved	= $this->resolveTraitReference( $trait, $namespace );
				if( NULL !== $resolved )
					$traits[spl_object_id( $resolved )]	= $resolved;
			}
		}
		return array_values( $traits );
	}

	/** @return list<Class_|Interface_|Trait_> */
	public function resolveTypeSymbols(
		Type_ $type,
		?Namespace_ $namespace = NULL,
		Class_|Interface_|Trait_|NULL $context = NULL
	): array
	{
		if( TypeKind::NAMED === $type->kind ){
			$symbol	= $this->resolveClassReference( $type->name ?? '', $namespace, $context );
			return NULL !== $symbol ? [$symbol] : [];
		}

		$symbols	= [];
		foreach( $type->types as $child )
			foreach( $this->resolveTypeSymbols( $child, $namespace, $context ) as $symbol )
				$symbols[spl_object_id( $symbol )]	= $symbol;
		return array_values( $symbols );
	}

	/** @template T of object
	 * @param array<string, list<T>> $symbols
	 * @param T $symbol
	 */
	protected function addSymbol( array &$symbols, string $name, object $symbol ): void
	{
		$key	= $this->normalizePhpName( $name );
		foreach( $symbols[$key] ?? [] as $registered )
			if( $registered === $symbol )
				return;
		$symbols[$key][]	= $symbol;
	}

	/** @template T of object
	 * @param array<string, list<T>> $symbols
	 * @param T $symbol
	 */
	protected function addExactSymbol( array &$symbols, string $name, object $symbol ): void
	{
		$key	= ltrim( trim( $name ), '\\' );
		foreach( $symbols[$key] ?? [] as $registered )
			if( $registered === $symbol )
				return;
		$symbols[$key][]	= $symbol;
	}

	/** @template T of object
	 * @param array<string, list<T>> $symbols
	 * @return T|null
	 */
	protected function getUniqueSymbol( array $symbols, string $name ): ?object
	{
		$matches	= $symbols[$name] ?? [];
		return 1 === count( $matches ) ? $matches[0] : NULL;
	}

	protected function normalizePhpName( string $name ): string
	{
		return strtolower( ltrim( trim( $name ), '\\' ) );
	}

	protected function resolveClassReference(
		string $name,
		?Namespace_ $namespace,
		Class_|Interface_|Trait_|NULL $context = NULL
	): Class_|Interface_|Trait_|NULL
	{
		if( str_contains( ltrim( $name, '\\' ), '\\' ) ){
			$resolved	= $this->findClassLike( $name );
			if( NULL !== $resolved )
				return $resolved;
		}
		if( NULL !== $namespace ){
			foreach( $namespace->getImports() as $import )
				if( Import_::TYPE_CLASS === $import->getType() && 0 === strcasecmp( $import->getName(), $name ) )
					return $this->findClassLike( $name );
			$scopedName	= $namespace->resolveClassName( $name );
			$scopedKey	= $this->normalizePhpName( $scopedName );
			$scoped		= $this->findClassLike( $scopedName );
			if( NULL !== $scoped || $this->hasClassLikeName( $scopedKey ) )
				return $scoped;
		}
		$resolved	= $this->findClassLike( $name );
		if( NULL !== $resolved )
			return $resolved;
		return $this->resolveClass( $name, $namespace, $context );
	}

	protected function resolveInterfaceReference( string $name, ?Namespace_ $namespace ): ?Interface_
	{
		if( str_contains( ltrim( $name, '\\' ), '\\' ) ){
			$resolved	= $this->getUniqueSymbol( $this->interfaces, $this->normalizePhpName( $name ) );
			if( NULL !== $resolved )
				return $resolved;
		}
		if( NULL !== $namespace ){
			foreach( $namespace->getImports() as $import )
				if( Import_::TYPE_CLASS === $import->getType() && 0 === strcasecmp( $import->getName(), $name ) )
					return $this->getUniqueSymbol( $this->interfaces, $this->normalizePhpName( $name ) );
			$scopedName	= $namespace->resolveClassName( $name );
			$scoped		= $this->getUniqueSymbol( $this->interfaces, $this->normalizePhpName( $scopedName ) );
			if( NULL !== $scoped || isset( $this->interfaces[$this->normalizePhpName( $scopedName )] ) )
				return $scoped;
		}
		$resolved	= $this->getUniqueSymbol( $this->interfaces, $this->normalizePhpName( $name ) );
		if( NULL !== $resolved )
			return $resolved;
		return $this->resolveInterface( $name, $namespace );
	}

	protected function resolveTraitReference( string $name, ?Namespace_ $namespace ): ?Trait_
	{
		if( str_contains( ltrim( $name, '\\' ), '\\' ) ){
			$resolved	= $this->getUniqueSymbol( $this->traits, $this->normalizePhpName( $name ) );
			if( NULL !== $resolved )
				return $resolved;
		}
		if( NULL !== $namespace ){
			foreach( $namespace->getImports() as $import )
				if( Import_::TYPE_CLASS === $import->getType() && 0 === strcasecmp( $import->getName(), $name ) )
					return $this->getUniqueSymbol( $this->traits, $this->normalizePhpName( $name ) );
			$scopedName	= $namespace->resolveClassName( $name );
			$scoped		= $this->getUniqueSymbol( $this->traits, $this->normalizePhpName( $scopedName ) );
			if( NULL !== $scoped || isset( $this->traits[$this->normalizePhpName( $scopedName )] ) )
				return $scoped;
		}
		$resolved	= $this->getUniqueSymbol( $this->traits, $this->normalizePhpName( $name ) );
		if( NULL !== $resolved )
			return $resolved;
		return $this->resolveTrait( $name, $namespace );
	}

	protected function findClassLike( string $name ): Class_|Interface_|Trait_|NULL
	{
		$key	= $this->normalizePhpName( $name );
		$matches	= [];
		foreach( [$this->classes, $this->interfaces, $this->traits] as $symbols )
			foreach( $symbols[$key] ?? [] as $symbol )
				$matches[spl_object_id( $symbol )]	= $symbol;
		foreach( $matches as $match )
			return 1 === count( $matches ) ? $match : NULL;
		return NULL;
	}

	protected function hasClassLikeName( string $name ): bool
	{
		return isset( $this->classes[$name] ) || isset( $this->interfaces[$name] ) || isset( $this->traits[$name] );
	}

	protected function scopeForDeclaration( Class_|Interface_|Trait_ $declaration ): ?Namespace_
	{
		return $this->getNamespaceFor( $declaration ) ?? new Namespace_( $declaration->getNamespace() );
	}
}