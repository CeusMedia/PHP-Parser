<?php
declare(strict_types=1);

/**
 *	File Data Class.
 *
 *	Copyright (c) 2008-2025 Christian Würker (ceusmedia.de)
 *
 *	This program is free software: you can redistribute it and/or modify
 *	it under the terms of the GNU General Public License as published by
 *	the Free Software Foundation, either version 3 of the License, or
 *	(at your option) any later version.
 *
 *	This program is distributed in the hope that it will be useful,
 *	but WITHOUT ANY WARRANTY; without even the implied warranty of
 *	MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
 *	GNU General Public License for more details.
 *
 *	You should have received a copy of the GNU General Public License
 *	along with this program.  If not, see <http://www.gnu.org/licenses/>.
 *
 *	@category		Library
 *	@package		CeusMedia_PHP-Parser_Structure
 *	@author			Christian Würker <christian.wuerker@ceusmedia.de>
 *	@copyright		2015-2025 Christian Würker
 *	@license		http://www.gnu.org/licenses/gpl-3.0.txt GPL 3
 */
namespace CeusMedia\PhpParser\Structure;

use CeusMedia\PhpParser\Structure\Traits\HasAuthors;
use CeusMedia\PhpParser\Structure\Traits\HasCopyright;
use CeusMedia\PhpParser\Structure\Traits\HasDescription;
use CeusMedia\PhpParser\Structure\Traits\HasLineInFile;
use CeusMedia\PhpParser\Structure\Traits\HasLinks;
use CeusMedia\PhpParser\Structure\Traits\HasLicense;
use CeusMedia\PhpParser\Structure\Traits\HasNamespace;
use CeusMedia\PhpParser\Structure\Traits\HasVersion;
use CeusMedia\PhpParser\Structure\Traits\HasTodos;
use CeusMedia\PhpParser\Structure\Traits\MaybeDeprecated;
use RuntimeException;

/**
 *	File Data Class.
 *	@category		Library
 *	@package		CeusMedia_PHP-Parser_Structure
 *	@author			Christian Würker <christian.wuerker@ceusmedia.de>
 *	@copyright		2015-2025 Christian Würker
 *	@license		http://www.gnu.org/licenses/gpl-3.0.txt GPL 3
 */
class File_
{
	use HasNamespace, HasAuthors, HasDescription, HasLinks, HasLicense, HasCopyright, HasLineInFile, HasVersion, HasTodos, MaybeDeprecated;

	/** @var	string|NULL		$unicode		... */
	public ?string $unicode;

	/** @var	string|NULL		$basename		... */
	protected ?string $basename		= NULL;

	/** @var	string|NULL		$pathname		... */
	protected ?string $pathname		= NULL;

	/** @var	string|NULL		$uri			... */
	protected ?string $uri			= NULL;

	/** @var	string|NULL		$category		... */
	protected ?string $category		= NULL;

	/** @var	string|NULL		$package		... */
	protected ?string $package		= NULL;

	/** @var	string|NULL		$subpackage		... */
	protected ?string $subpackage	= NULL;

/*	protected $usedClasses	= [];*/

	/** @var array<string,Function_> */
	protected array $functions		= [];

	/** @var array<string,Class_> */
	protected array $classes		= [];

	/** @var array<string, Class_> */
	protected array $classesByNamespacedName	= [];

	/** @var array<string,Interface_> */
	protected array $interfaces		= [];

	/** @var array<string, Interface_> */
	protected array $interfacesByNamespacedName	= [];

	/** @var array<string,Trait_> */
	protected array $traits			= [];

	/** @var array<string, Trait_> */
	protected array $traitsByNamespacedName	= [];

	/** @var array<string, Function_> */
	protected array $functionsByNamespacedName	= [];

	/** @var array<string, Constant_> */
	protected array $constants		= [];

	/** @var array<string, Constant_> */
	protected array $constantsByNamespacedName	= [];

	/** @var list<Namespace_> */
	protected array $namespaces		= [];

	/** @var list<Import_|Class_|Interface_|Trait_|Function_|Constant_> */
	protected array $declarations	= [];

	/** @var	string		$sourceCode		... */
	protected string $sourceCode	= '';


	public function addClass( Class_ $class ): self
	{
		$this->classes[$class->getName() ?? '']	= $class;
		$this->classesByNamespacedName[$class->getNamespacedName()]	= $class;
		$this->declarations[]	= $class;
		return $this;
	}

	public function addInterface( Interface_ $interface ): self
	{
		$this->interfaces[$interface->getName() ?? '']	= $interface;
		$this->interfacesByNamespacedName[$interface->getNamespacedName()]	= $interface;
		$this->declarations[]	= $interface;
		return $this;
	}

	public function addTrait( Trait_ $trait ): self
	{
		$this->traits[$trait->getName() ?? '']	= $trait;
		$this->traitsByNamespacedName[$trait->getNamespacedName()]	= $trait;
		$this->declarations[]	= $trait;
		return $this;
	}

	public function addImport( Import_ $import ): self
	{
		$this->declarations[]	= $import;
		return $this;
	}

	public function getBasename(): ?string
	{
		return $this->basename;
	}

	public function getCategory(): ?string
	{
		return $this->category;
	}

	public function & getClass( string $name ): Class_
	{
		$name	= ltrim( $name, '\\' );
		if( isset( $this->classesByNamespacedName[$name] ) )
			return $this->classesByNamespacedName[$name];
		if( isset( $this->classes[$name] ) )
			return $this->classes[$name];
		throw new RuntimeException( 'Class "'.$name.'" is unknown' );
	}

	/** @return array<string, Class_> */
	public function getClassesByNamespacedName(): array
	{
		return $this->classesByNamespacedName;
	}

	/**
	 * @return array<string,Class_>
	 */
	public function getClasses(): array
	{
		return $this->classes;
	}

	public function & getConstant( string $name ): Constant_
	{
		$name	= ltrim( $name, '\\' );
		if( isset( $this->constantsByNamespacedName[$name] ) )
			return $this->constantsByNamespacedName[$name];
		if( isset( $this->constants[$name] ) )
			return $this->constants[$name];
		throw new RuntimeException( 'Constant "'.$name.'" is unknown' );
	}

	/** @return array<string, Constant_> */
	public function getConstants(): array
	{
		return $this->constants;
	}

	/** @return array<string, Constant_> */
	public function getConstantsByNamespacedName(): array
	{
		return $this->constantsByNamespacedName;
	}

	/** @return list<Import_|Class_|Interface_|Trait_|Function_|Constant_> */
	public function getDeclarations(): array
	{
		return $this->declarations;
	}

	public function & getFunction( string $name ): Function_
	{
		$name	= ltrim( $name, '\\' );
		if( isset( $this->functionsByNamespacedName[$name] ) )
			return $this->functionsByNamespacedName[$name];
		if( isset( $this->functions[$name] ) )
			return $this->functions[$name];
		throw new RuntimeException( 'Function "'.$name.'" is unknown' );
	}

	/** @return array<string, Function_> */
	public function getFunctionsByNamespacedName(): array
	{
		return $this->functionsByNamespacedName;
	}

	/** @return array<string,Function_> */
	public function getFunctions(): array
	{
		return $this->functions;
	}

	public function getId(): string
	{
		$parts	= [];
		if( NULL !== $this->category )
			$parts[]	= $this->category;
		if( NULL !== $this->package )
			$parts[]	= $this->package;
		$parts[]	= $this->basename;
		return implode( "-", $parts );
	}

	public function & getInterface( string $name ): Interface_
	{
		$name	= ltrim( $name, '\\' );
		if( isset( $this->interfacesByNamespacedName[$name] ) )
			return $this->interfacesByNamespacedName[$name];
		if( isset( $this->interfaces[$name] ) )
			return $this->interfaces[$name];
		throw new RuntimeException( 'Interface "'.$name.'" is unknown' );
	}

	/** @return array<string, Interface_> */
	public function getInterfacesByNamespacedName(): array
	{
		return $this->interfacesByNamespacedName;
	}

	/**
	 *	Returns a list of interfaces within this file.
	 *	@return		array<string,Interface_>
	 */
	public function getInterfaces(): array
	{
		return $this->interfaces;
	}

	public function getPackage(): ?string
	{
		return $this->package;
	}

	/** @return list<Namespace_> */
	public function getNamespaces(): array
	{
		return $this->namespaces;
	}

	public function getPathname(): ?string
	{
		return $this->pathname;
	}

	public function getSourceCode(): string
	{
		return $this->sourceCode;
	}

	public function getSubpackage(): ?string
	{
		return $this->subpackage;
	}

	/**
	 *	Returns a list of traits within this file.
	 *	@return		array<string,Trait_>
	 */
	public function getTraits(): array
	{
		return $this->traits;
	}

	public function & getTrait( string $name ): Trait_
	{
		$name	= ltrim( $name, '\\' );
		if( isset( $this->traitsByNamespacedName[$name] ) )
			return $this->traitsByNamespacedName[$name];
		if( isset( $this->traits[$name] ) )
			return $this->traits[$name];
		throw new RuntimeException( 'Trait "'.$name.'" is unknown' );
	}

	/** @return array<string, Trait_> */
	public function getTraitsByNamespacedName(): array
	{
		return $this->traitsByNamespacedName;
	}

	public function getUri(): ?string
	{
		return $this->uri;
	}

	public function hasClasses(): bool
	{
		return 0 !== count( $this->classes );
	}

	public function hasConstants(): bool
	{
		return 0 !== count( $this->constants );
	}

	public function hasFunctions(): bool
	{
		return 0 !== count( $this->functions );
	}

	public function hasInterfaces(): bool
	{
		return 0 !== count( $this->interfaces );
	}

	public function hasTraits(): bool
	{
		return 0 !== count( $this->traits );
	}

	public function setBasename( string $string ): self
	{
		$this->basename	= $string;
		return $this;
	}

	public function setCategory( string $string ): self
	{
		$this->category	= trim( $string );
		return $this;
	}

	public function setFunction( Function_ $function ): self
	{
		$this->functions[$function->getName() ?? '']	= $function;
		$this->functionsByNamespacedName[$function->getNamespacedName()]	= $function;
		$this->declarations[]	= $function;
		return $this;
	}

	public function addConstant( Constant_ $constant, ?string $namespace = NULL ): self
	{
		$name	= $constant->getName() ?? '';
		$namespacedName	= NULL !== $namespace && '' !== $namespace ? $namespace.'\\'.$name : $name;
		$this->constants[$name]	= $constant;
		$this->constantsByNamespacedName[$namespacedName]	= $constant;
		$this->declarations[]	= $constant;
		return $this;
	}

	public function addNamespace( Namespace_ $namespace ): self
	{
		$this->namespaces[]	= $namespace;
		return $this;
	}

	public function setPackage( string $string ): self
	{
		$this->package	= $string;
		return $this;
	}

	public function setPathname( string $string ): self
	{
		$this->pathname		= $string;
		return $this;
	}

	public function setSourceCode( string $string ): self
	{
		$this->sourceCode	= $string;
		return $this;
	}

	public function setSubpackage( string $string ): self
	{
		$this->subpackage	= $string;
		return $this;
	}

	public function setUri( string $uri ): self
	{
		$this->uri	= $uri;
		return $this;
	}
}
