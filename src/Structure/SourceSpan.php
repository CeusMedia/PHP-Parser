<?php
declare(strict_types=1);

namespace CeusMedia\PhpParser\Structure;

use InvalidArgumentException;

/**
 * A source location using zero-based, half-open byte offsets and one-based lines and byte columns.
 */
final readonly class SourceSpan
{
	public function __construct(
		public int $startOffset,
		public int $endOffset,
		public int $startLine,
		public int $endLine,
		public int $startColumn,
		public int $endColumn,
	){
		if( $startOffset < 0 || $endOffset < $startOffset )
			throw new InvalidArgumentException( 'Source span offsets must be non-negative and ordered' );
		if( $startLine < 1 || $endLine < $startLine || $startColumn < 1 || $endColumn < 1 )
			throw new InvalidArgumentException( 'Source span lines and columns must be positive and ordered' );
		if( $startLine === $endLine && $endColumn < $startColumn )
			throw new InvalidArgumentException( 'Source span columns must be ordered on a single line' );
	}

	public function getStartOffset(): int
	{
		return $this->startOffset;
	}

	public function getEndOffset(): int
	{
		return $this->endOffset;
	}

	public function getStartLine(): int
	{
		return $this->startLine;
	}

	public function getEndLine(): int
	{
		return $this->endLine;
	}

	public function getStartColumn(): int
	{
		return $this->startColumn;
	}

	public function getEndColumn(): int
	{
		return $this->endColumn;
	}
}