<?php
declare(strict_types=1);

namespace CeusMedia\PhpParser\Structure;

enum TypeKind: string
{
	case NAMED			= 'named';
	case NULLABLE		= 'nullable';
	case UNION			= 'union';
	case INTERSECTION	= 'intersection';
}