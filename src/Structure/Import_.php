<?php
declare(strict_types=1);

namespace CeusMedia\PhpParser\Structure;

use CeusMedia\PhpParser\Structure\Traits\HasLineInFile;

class Import_
{
	use HasLineInFile;

	public const TYPE_CLASS		= 'class';
	public const TYPE_FUNCTION	= 'function';
	public const TYPE_CONSTANT	= 'constant';

	protected string $name;
	protected string $alias;
	/** @var self::TYPE_* */
	protected string $type;

	/**
	 *	@param self::TYPE_* $type
	 */
	public function __construct( string $name, ?string $alias = NULL, string $type = self::TYPE_CLASS )
	{
		$this->name	= ltrim( $name, '\\' );
		$position	= strrpos( $this->name, '\\' );
		$this->alias	= $alias ?? ( FALSE === $position ? $this->name : substr( $this->name, $position + 1 ) );
		$this->type	= $type;
	}

	public function getAlias(): string
	{
		return $this->alias;
	}

	public function getName(): string
	{
		return $this->name;
	}

	/**
	 *	@return self::TYPE_*
	 */
	public function getType(): string
	{
		return $this->type;
	}
}