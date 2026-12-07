<?php
declare(strict_types=1);

namespace CeusMedia\PhpParser\Structure;

use CeusMedia\PhpParser\Structure\Traits\HasLineInFile;

class TraitUse_
{
	use HasLineInFile;

	/** @var list<string> */
	protected array $traits;

	/** @var list<TraitAdaptation_> */
	protected array $adaptations;

	/**
	 *	@param list<string> $traits
	 *	@param list<TraitAdaptation_> $adaptations
	 */
	public function __construct( array $traits, array $adaptations = [] )
	{
		$this->traits		= $traits;
		$this->adaptations	= $adaptations;
	}

	/** @return list<TraitAdaptation_> */
	public function getAdaptations(): array
	{
		return $this->adaptations;
	}

	/** @return list<string> */
	public function getTraits(): array
	{
		return $this->traits;
	}
}