<?php
declare(strict_types=1);

namespace CeusMedia\PhpParser\Structure;

class Property_ extends Member_
{
	protected bool $promoted	= FALSE;

	public function isPromoted(): bool
	{
		return $this->promoted;
	}

	public function setPromoted( bool $promoted = TRUE ): self
	{
		$this->promoted	= $promoted;
		return $this;
	}
}