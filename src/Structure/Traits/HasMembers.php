<?php
declare(strict_types=1);

/**
 *	...
 *
 *	Copyright (c) 2020-2025 Christian Würker (ceusmedia.de)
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
 *	@package		CeusMedia_PHP-Parser_Structure_Traits
 *	@author			Christian Würker <christian.wuerker@ceusmedia.de>
 *	@copyright		2020-2025 Christian Würker
 *	@license		http://www.gnu.org/licenses/gpl-3.0.txt GPL 3
 */
namespace CeusMedia\PhpParser\Structure\Traits;

use CeusMedia\PhpParser\Structure\Member_;
use CeusMedia\PhpParser\Structure\Constant_;
use CeusMedia\PhpParser\Structure\Property_;
use DomainException;

/**
 *	...
 *	@category		Library
 *	@package		CeusMedia_PHP-Parser_Structure_Traits
 *	@author			Christian Würker <christian.wuerker@ceusmedia.de>
 *	@copyright		2020-2025 Christian Würker
 *	@license		http://www.gnu.org/licenses/gpl-3.0.txt GPL 3
 */
Trait HasMembers
{
	/** @var array<string, Member_> */
	protected array $members		= [];

	/** @var array<string, Property_> */
	protected array $properties		= [];

	/** @var array<string, Constant_> */
	protected array $constants		= [];

	/**
	 *	Returns a member data object by its name.
	 *	@access		public
	 *	@param		string			$name		Member name
	 *	@return		Member_			Member data object
	 */
	public function & getMemberByName( $name )
	{
		if( isset( $this->members[$name] ) )
			return $this->members[$name];
		throw new DomainException( "Member '$name' is unknown" );
	}

	/**
	 *	Returns a list of member data objects.
	 *	@access		public
	 *	@return		array<string, Member_>	List of member data objects
	 */
	public function getMembers(): array
	{
		return $this->members;
	}

	/** @return array<string, Property_> */
	public function getProperties(): array
	{
		return $this->properties;
	}

	/** @return array<string, Constant_> */
	public function getConstants(): array
	{
		return $this->constants;
	}

	/**
	 *	Sets a member.
	 *	@access		public
	 *	@param		Member_			$member		Member data object to set
	 *	@return		self
	 */
	public function setMember( Member_ $member ): self
	{
		if( $member instanceof Property_ )
			return $this->setProperty( $member );
		if( $member instanceof Constant_ )
			return $this->setConstant( $member );
		$name	= $member->getName() ?? '';
		unset( $this->properties[$name], $this->constants[$name] );
		$this->members[$name]	= $member;
		return $this;
	}

	public function setProperty( Property_ $property ): self
	{
		$name	= $property->getName() ?? '';
		unset( $this->constants[$name] );
		$this->properties[$name]	= $property;
		$this->members[$name]		= $property;
		return $this;
	}

	public function setConstant( Constant_ $constant ): self
	{
		$name	= $constant->getName() ?? '';
		unset( $this->properties[$name] );
		$this->constants[$name]	= $constant;
		$this->members[$name]		= $constant;
		return $this;
	}
}
