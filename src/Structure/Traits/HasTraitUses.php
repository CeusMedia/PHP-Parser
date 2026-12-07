<?php
declare(strict_types=1);

namespace CeusMedia\PhpParser\Structure\Traits;

use CeusMedia\PhpParser\Structure\TraitUse_;

Trait HasTraitUses
{
	/** @var list<TraitUse_> */
	protected array $traitUses	= [];

	/** @return list<TraitUse_> */
	public function getTraitUses(): array
	{
		return $this->traitUses;
	}

	public function addTraitUse( TraitUse_ $traitUse ): static
	{
		$this->traitUses[]	= $traitUse;
		return $this;
	}
}