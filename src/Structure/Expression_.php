<?php
declare(strict_types=1);

namespace CeusMedia\PhpParser\Structure;

final readonly class Expression_
{
	/** @var array<string, mixed> Converted AST subnodes: nested Expression_ objects, arrays, and scalar values. */
	public array $children;

	/** @param array<string, mixed> $children */
	public function __construct( public string $kind, array $children = [] )
	{
		$this->children	= $children;
	}

	/** @return array<string, mixed> */
	public function getChildren(): array
	{
		return $this->children;
	}

	public function getKind(): string
	{
		return $this->kind;
	}
}