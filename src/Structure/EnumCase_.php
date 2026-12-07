<?php
declare(strict_types=1);

namespace CeusMedia\PhpParser\Structure;

use CeusMedia\PhpParser\Structure\Traits\HasAttributes;
use CeusMedia\PhpParser\Structure\Traits\HasLineInFile;
use CeusMedia\PhpParser\Structure\Traits\HasName;

class EnumCase_
{
	use HasAttributes;
	use HasLineInFile;
	use HasName;

	protected ?Expression_ $valueExpression	= NULL;

	public function __construct( string $name, protected ?string $value = NULL )
	{
		$this->setName( $name );
	}

	public function getValue(): ?string
	{
		return $this->value;
	}

	public function getValueExpression(): ?Expression_
	{
		return $this->valueExpression;
	}

	public function setValueExpression( ?Expression_ $expression ): self
	{
		$this->valueExpression	= $expression;
		return $this;
	}
}