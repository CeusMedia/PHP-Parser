<?php
declare(strict_types=1);

namespace CeusMedia\PhpParser\Structure;

class Constant_ extends Member_
{
	public function getValueExpression(): ?Expression_
	{
		return $this->getDefaultExpression();
	}

	public function getValue(): ?string
	{
		return $this->getDefault();
	}

	public function setValue( ?string $value ): self
	{
		$this->setDefault( $value );
		return $this;
	}

	public function setValueExpression( ?Expression_ $expression ): self
	{
		$this->setDefaultExpression( $expression );
		return $this;
	}
}