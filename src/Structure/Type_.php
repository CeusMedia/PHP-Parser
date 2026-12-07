<?php
declare(strict_types=1);

namespace CeusMedia\PhpParser\Structure;

use InvalidArgumentException;

final readonly class Type_
{
	/** @param list<Type_> $types */
	public function __construct(
		public TypeKind $kind,
		public ?string $name = NULL,
		public array $types = [],
	){
		if( !array_is_list( $types ) )
			throw new InvalidArgumentException( 'Type components must be a list' );
		foreach( $types as $type ){
			if( !$type instanceof self )
				throw new InvalidArgumentException( 'Type components must be Type_ instances' );
		}
		$valid	= match( $kind ){
			TypeKind::NAMED			=> NULL !== $name && [] === $types,
			TypeKind::NULLABLE		=> NULL === $name && 1 === count( $types ),
			TypeKind::UNION,
			TypeKind::INTERSECTION	=> NULL === $name && count( $types ) >= 2,
		};
		if( !$valid )
			throw new InvalidArgumentException( 'Invalid structure for '.$kind->value.' type' );
	}

	public function toString(): string
	{
		return match( $this->kind ){
			TypeKind::NAMED			=> $this->name ?? '',
			TypeKind::NULLABLE		=> '?'.$this->types[0]->toString(),
			TypeKind::UNION			=> implode( '|', array_map( fn( Type_ $type ): string =>
				TypeKind::INTERSECTION === $type->kind ? '('.$type->toString().')' : $type->toString(), $this->types ) ),
			TypeKind::INTERSECTION	=> implode( '&', array_map( static fn( Type_ $type ): string => $type->toString(), $this->types ) ),
		};
	}
}