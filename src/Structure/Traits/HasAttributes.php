<?php
declare(strict_types=1);

namespace CeusMedia\PhpParser\Structure\Traits;

use CeusMedia\PhpParser\Structure\Attribute_;

Trait HasAttributes
{
	/** @var list<Attribute_> */
	protected array $attributes	= [];

	/** @return list<Attribute_> */
	public function getAttributes(): array
	{
		return $this->attributes;
	}

	public function addAttribute( Attribute_ $attribute ): static
	{
		$this->attributes[]	= $attribute;
		return $this;
	}
}