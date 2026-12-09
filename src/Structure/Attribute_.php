<?php
declare(strict_types=1);

namespace CeusMedia\PhpParser\Structure;

use CeusMedia\PhpParser\Structure\Traits\HasLineInFile;

class Attribute_
{
	use HasLineInFile;

	/** @var array<int|string, Expression_> */
	protected array $argumentExpressions	= [];

	/** @var array<int|string, string> */
	protected array $arguments;

	/** @param array<int|string,string> $arguments */
	public function __construct( protected string $name, array $arguments = [] )
	{
		$this->arguments	= $arguments;
	}

	/** @return array<int|string, string> */
	public function getArguments(): array
	{
		return $this->arguments;
	}

	/** @return array<int|string, Expression_> */
	public function getArgumentExpressions(): array
	{
		return $this->argumentExpressions;
	}

	public function setArgumentExpression( int|string $key, Expression_ $expression ): self
	{
		$this->argumentExpressions[$key]	= $expression;
		return $this;
	}

	public function getName(): string
	{
		return $this->name;
	}
}