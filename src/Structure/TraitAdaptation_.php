<?php
declare(strict_types=1);

namespace CeusMedia\PhpParser\Structure;

class TraitAdaptation_
{
	/** @var list<string> */
	protected array $insteadOf;

	/**
	 *	@param list<string> $insteadOf
	 */
	public function __construct(
		protected string $method,
		protected ?string $trait = NULL,
		array $insteadOf = [],
		protected ?string $alias = NULL,
		protected ?string $visibility = NULL
	)
	{
		$this->insteadOf	= $insteadOf;
	}

	public function getAlias(): ?string
	{
		return $this->alias;
	}

	/** @return list<string> */
	public function getInsteadOf(): array
	{
		return $this->insteadOf;
	}

	public function getMethod(): string
	{
		return $this->method;
	}

	public function getTrait(): ?string
	{
		return $this->trait;
	}

	public function getVisibility(): ?string
	{
		return $this->visibility;
	}
}