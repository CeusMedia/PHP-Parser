<?php /** @noinspection PhpUnused */
declare(strict_types=1);

/**
 *	...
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

use ArrayIterator;
use CeusMedia\Common\FS\File\Arc\Gzip;
use CeusMedia\Common\FS\File\Reader as FileReader;
use DomainException;
use RuntimeException;

/**
 *	...
 *	@category		Library
 *	@package		CeusMedia_PHP-Parser_Structure
 *	@uses			Category_
 *	@uses			Package_
 *	@author			Christian Würker <christian.wuerker@ceusmedia.de>
 *	@copyright		2015-2025 Christian Würker
 *	@license		http://www.gnu.org/licenses/gpl-3.0.txt GPL 3
 */
class Container_
{
	/** @var	array<string,File_>		$files  */
	protected array $files					= [];
	/** @var array<string,Class_> */
	protected array $classIdList			= [];
	/** @var array<string,array<string,array<string,Class_>>> */
	protected array $classNameList			= [];
	/** @var array<string,Interface_> */
	protected array $interfaceIdList		= [];
	/** @var array<string,array<string,array<string,Interface_>>> */
	protected array $interfacesNameList		= [];

	/**
	 *	Searches for a Class by its Name in same Category and Package.
	 *	Otherwise, searches in different Packages and finally in different Categories.
	 *	@access		public
	 *	@param		string		$className			Name of Class to find Data Object for
	 *	@param		Class_		$relatedArtefact	A related Class or Interface (for Package and Category Information)
	 *	@return		Class_
	 *	@throws		DomainException		if Class is not known
	 */
	public function getClassFromClassName( string $className, Class_ $relatedArtefact ): Class_
	{
		if( !isset( $this->classNameList[$className] ) )
			throw new DomainException( 'Unknown class "'.$className.'"' );
		$list	= $this->classNameList[$className];
		$category	= $relatedArtefact->getCategory() ?? '';
		$package	= $relatedArtefact->getPackage() ?? '';

		//  found Class in same Category same PackageADT_PHP_
		if( isset( $list[$category][$package] ) )
			//  return Data Object of Class
			return $list[$category][$package];

		//  found Class in same Category but different Package
		if( isset( $list[$category] ) )
			foreach( $list[$category] as $class )
				return $class;

		foreach( $list as $classes )
			foreach( $classes as $class )
				return $class;
		throw new DomainException( 'No class candidates for "'.$className.'"' );
	}

	public function & getClassFromId( string $id ): Class_
	{
		if( !isset( $this->classIdList[$id] ) )
			throw new DomainException( 'Class with ID '.$id.' is unknown' );
		return $this->classIdList[$id];
	}

	public function & getFile( string $name ): File_
	{
		if( isset( $this->files[$name] ) )
			return $this->files[$name];
		throw new DomainException( "File '$name' is unADT_PHP_known" );
	}

	/**
	 * @return ArrayIterator
	 */
	public function getFileIterator(): ArrayIterator
	{
		return new ArrayIterator( $this->files );
	}

	public function & getFiles(): array
	{
		return $this->files;
	}

	public function & getInterfaceFromId( string $id ): Interface_
	{
		if( !isset( $this->interfaceIdList[$id] ) )
			throw new DomainException( 'Interface with ID '.$id.' is unknown' );
		return $this->interfaceIdList[$id];
	}

	/**
	 *	Searches for an Interface by its Name in same Category and Package.
	 *	Otherwise, is searches in different Packages and finally in different Categories.
	 *	@access		public
	 *	@param		string				$interfaceName		Name of Interface to find Data Object for
	 *	@param		Class_|Interface_|Trait_	$relatedArtefact	A related Class, Interface or Trait (for Package and Category Information)
	 *	@return		Interface_
	 *	@throws		DomainException		if Interface is not known
	 */
	public function getInterfaceFromInterfaceName( string $interfaceName, Class_|Interface_|Trait_ $relatedArtefact ): Interface_
	{
		if( !isset( $this->interfacesNameList[$interfaceName] ) )
			throw new DomainException( 'Unknown interface "'.$interfaceName.'"' );
		$list		= $this->interfacesNameList[$interfaceName];
		$category	= $relatedArtefact->getCategory() ?? '';
		$package	= $relatedArtefact->getPackage() ?? '';

		//  found Interface in same Category same Package
		if( isset( $list[$category][$package] ) )
			//  return Data Object of Interface
			return $list[$category][$package];

		//  found Interface in same Category but different Package
		if( isset( $list[$category] ) )
			foreach( $list[$category] as $interface )
				return $interface;

		foreach( $list as $interfaces )
			foreach( $interfaces as $interface )
				return $interface;
		throw new DomainException( 'No interface candidates for "'.$interfaceName.'"' );
	}

	public function hasFile( string $fileName ): bool
	{
		return isset( $this->files[$fileName] );
	}

	/**
	 *	Builds internal index of Classes for direct access bypassing the tree.
	 *	Afterward, the methods getClassFromClassName() and getClassFromId() can be used.
	 *	@access		public
	 *	@param		string		$defaultCategory		Default Category Name
	 *	@param		string		$defaultPackage			Default Package Name
	 *	@return		void
	 *	@todo		move to Environment
	 */
	public function indexClasses( string $defaultCategory = 'default', string $defaultPackage = 'default' ): void
	{
		foreach( $this->files as /*$fileName => */$file ){
			foreach( $file->getClasses() as $class ){
				$category	= $class->getCategory() ?? $defaultCategory;
				$package	= $class->getPackage() ?? $defaultPackage;
				$name		= $class->getName();
				$this->classNameList[$name ?? ''][$category][$package]	= $class;
				$this->classIdList[$class->getId()]	= $class;
			}
		}
	}

	/**
	 *	Builds internal index of Interfaces for direct access bypassing the tree.
	 *	Afterward, the methods getInterfaceFromInterfaceName() and getInterfaceFromId() can be used.
	 *	@access		public
	 *	@param		string		$defaultCategory		Default Category Name
	 *	@param		string		$defaultPackage			Default Package Name
	 *	@return		void
	 *	@todo		move to Environment
	 */
	public function indexInterfaces( string $defaultCategory = 'default', string $defaultPackage = 'default' ): void
	{
		foreach( $this->files as /*$fileName => */$file ){
			foreach( $file->getInterfaces() as $interface ){
				$category	= $interface->getCategory() ?? $defaultCategory;
				$package	= $interface->getPackage() ?? $defaultPackage;
				$name		= $interface->getName();
				$this->interfacesNameList[$name ?? ''][$category][$package]	= $interface;
				$this->interfaceIdList[$interface->getId()]	= $interface;
			}
		}
	}

	/** @param array<string,string> $config */
	public function load( array $config ): self
	{
		if( '' !== ( $config['creator.file.data.archive'] ?? '' ) ){
			$uri	= $config['doc.path'].$config['creator.file.data.archive'];

			/* new implementation, @todo test it and replace older one below */
//			$reader	= new Gzip( $uri );
//			if( $reader->exists() ){
//				/** @var Container_ $data */
//				$data	= unserialize( $reader->readString() );
//				return $data;
//			}

			if( file_exists( $uri ) ){
				$serial	= '';
				$fp		= gzopen( $uri, 'r' );
				if( FALSE === $fp )
					throw new RuntimeException( 'Could not write compressed file' );
				while( !gzeof( $fp ) )
					$serial	.= gzgets( $fp, 4096 );
				/** @var Container_ $data */
				$data	= unserialize( $serial );
				gzclose( $fp );
				return $data;
			}
		}
		if( '' !== ( $config['creator.file.data.serial'] ?? '' ) ){
			$uri	= $config['doc.path'].$config['creator.file.data.serial'];
			$reader	= new FileReader( $uri );
			if( $reader->exists() ){
				/** @var Container_ $data */
				$data	= unserialize( $reader->readString() );
				return $data;
			}
		}
		throw new RuntimeException( 'No data file existing' );
	}

	/**
	 *	Stores collected File/Class Data as Serial File or Archive File.
	 *	@access		protected
	 *	@param		array<string,string>	$config	Collected File / Class Data
	 *	@return		void
	 *	@todo		refactor, extract config
	 */
	public function save( array $config ): void
	{
		$serial	= serialize( $this );
		if( !file_exists( $config['doc.path'] ) )
			mkdir( $config['doc.path'], 0777, TRUE );
		if( '' !== ( $config['creator.file.data.archive'] ?? '' ) ){
			$uri	= $config['doc.path'].$config['creator.file.data.archive'];

			/* new implementation, @todo test it and replace older one below */
//			$writer	= new Gzip( $uri );
//			$writer->writeString( $serial );

			$gz		= gzopen( $uri, 'w9' );
			if( FALSE === $gz )
				throw new RuntimeException( 'Could not write compressed file' );
			gzwrite( $gz, $serial );
			gzclose( $gz );
		}
		else if( '' !== ( $config['creator.file.data.serial'] ?? '' ) ){
			$uri	= $config['doc.path'].$config['creator.file.data.serial'];
			file_put_contents( $uri, $serial );
		}
	}

	public function setFile( string $name, File_ $file ): self
	{
		$this->files[$name]	= $file;
		return $this;
	}
}
