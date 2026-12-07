<?php
declare(strict_types=1);

namespace CeusMedia\PhpParser\Structure\Traits;

Trait MaybeReadonly
{
	protected bool $readonly	= FALSE;

	public function isReadonly(): bool
	{
		return $this->readonly;
	}

	public function setReadonly( bool $readonly ): static
	{
		$this->readonly	= $readonly;
		return $this;
	}
}