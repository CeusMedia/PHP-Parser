<?php
declare(strict_types=1);

namespace CeusMedia\PhpParser\Structure\Traits;

use CeusMedia\PhpParser\Structure\Expression_;

Trait HasDefaultExpression
{
	protected ?Expression_ $defaultExpression	= NULL;

	public function getDefaultExpression(): ?Expression_
	{
		return $this->defaultExpression;
	}

	public function setDefaultExpression( ?Expression_ $expression ): static
	{
		$this->defaultExpression	= $expression;
		return $this;
	}
}