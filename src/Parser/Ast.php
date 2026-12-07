<?php
declare( strict_types = 1 );

/**
 *	Parses PHP files into the existing structure model using nikic/php-parser.
 *
 *	Copyright (c) 2025 Christian Würker (ceusmedia.de)
 *
 *	This program is free software: you can redistribute it and/or modify
 *	it under the terms of the GNU General Public License as published by
 *	the Free Software Foundation, either version 3 of the License, or
 *	(at your option) any later version.
 *
 *	This program is distributed in the hope that it will be useful,
 *	but WITHOUT ANY WARRANTY; without even the implied warranty of
 *	MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
 *	GNU General Public License for more details.
 *
 *	You should have received a copy of the GNU General Public License
 *	along with this program.  If not, see <http://www.gnu.org/licenses/>.
 */
namespace CeusMedia\PhpParser\Parser;

use CeusMedia\Common\FS\File\Reader as FileReader;
use CeusMedia\PhpParser\Parser\Doc\Decorator as DocDecorator;
use CeusMedia\PhpParser\Parser\Doc\Regular as DocParser;
use CeusMedia\PhpParser\Structure\Class_;
use CeusMedia\PhpParser\Structure\Attribute_;
use CeusMedia\PhpParser\Structure\Constant_;
use CeusMedia\PhpParser\Structure\Enum_;
use CeusMedia\PhpParser\Structure\EnumCase_;
use CeusMedia\PhpParser\Structure\Expression_;
use CeusMedia\PhpParser\Structure\File_;
use CeusMedia\PhpParser\Structure\Function_;
use CeusMedia\PhpParser\Structure\Interface_;
use CeusMedia\PhpParser\Structure\Import_ as StructureImport;
use CeusMedia\PhpParser\Structure\Member_;
use CeusMedia\PhpParser\Structure\Method_;
use CeusMedia\PhpParser\Structure\Namespace_ as StructureNamespace;
use CeusMedia\PhpParser\Structure\Parameter_;
use CeusMedia\PhpParser\Structure\Property_;
use CeusMedia\PhpParser\Structure\Return_;
use CeusMedia\PhpParser\Structure\SourceSpan;
use CeusMedia\PhpParser\Structure\Trait_;
use CeusMedia\PhpParser\Structure\TraitAdaptation_;
use CeusMedia\PhpParser\Structure\TraitUse_;
use CeusMedia\PhpParser\Structure\Type_ as StructureType;
use CeusMedia\PhpParser\Structure\TypeKind;
use PhpParser\Comment\Doc;
use PhpParser\Node;
use PhpParser\Node\Expr;
use PhpParser\Node\Identifier;
use PhpParser\Node\Name;
use PhpParser\Node\Stmt;
use PhpParser\Node\Stmt\Class_ as ClassNode;
use PhpParser\Node\Stmt\ClassLike;
use PhpParser\Node\Stmt\Enum_ as EnumNode;
use PhpParser\Node\Stmt\Function_ as FunctionNode;
use PhpParser\Node\Stmt\Interface_ as InterfaceNode;
use PhpParser\Node\Stmt\Trait_ as TraitNode;
use PhpParser\ParserFactory;
use PhpParser\PrettyPrinter\Standard;
use InvalidArgumentException;
use RuntimeException;

class Ast
{
	protected DocParser $docParser;
	protected DocDecorator $docDecorator;
	protected Standard $prettyPrinter;
	protected string $sourceCode	= '';
	/** @var list<int> */
	protected array $sourceLineStarts	= [0];

	public function __construct()
	{
		$this->docParser		= new DocParser();
		$this->docDecorator	= new DocDecorator();
		$this->prettyPrinter	= new Standard();
	}

	public function parseFile( string $fileName, string $innerPath ): File_
	{
		$source		= FileReader::load( $fileName );
		if( !is_string( $source ) )
			throw new RuntimeException( 'Cannot read PHP source file: '.$fileName );
		$this->sourceCode	= $source;
		$this->sourceLineStarts	= [0];
		$sourceLength	= strlen( $source );
		for( $offset = 0; $offset < $sourceLength; $offset++ ){
			if( "\r" === $source[$offset] ){
				if( "\n" === ( $source[$offset + 1] ?? NULL ) )
					$offset++;
				$this->sourceLineStarts[]	= $offset + 1;
			}
			else if( "\n" === $source[$offset] )
				$this->sourceLineStarts[]	= $offset + 1;
		}
		$parser		= ( new ParserFactory() )->createForNewestSupportedVersion();
		$statements	= $parser->parse( $source ) ?? [];
		$file		= new File_();
		$file->setBasename( basename( $fileName ) );
		$file->setPathname( substr( str_replace( "\\", "/", $fileName ), strlen( $innerPath ) ) );
		$file->setUri( str_replace( "\\", "/", $fileName ) );
		$file->setSourceCode( $source );
		$file->setSourceSpan( new SourceSpan( 0, $sourceLength, 1, count( $this->sourceLineStarts ), 1, $this->columnAt( $sourceLength ) ) );

		$globalNamespace	= NULL;
		foreach( $statements as $statement ){
			if( $statement instanceof Stmt\Namespace_ ){
				$namespace	= $statement->name?->toString();
				$namespaceData	= new StructureNamespace( $namespace );
				$namespaceData->setLine( $this->lineRange( $statement ) );
				$namespaceData->setSourceSpan( $this->sourceSpan( $statement ) );
				$file->addNamespace( $namespaceData );
				if( NULL !== $namespace && NULL === $file->getNamespace() )
					$file->setNamespace( $namespace );
				$this->parseStatements( $statement->stmts, $namespaceData, $file );
			}
			else{
				$namespaceData	= NULL;
				if( $this->requiresNamespaceContext( $statement ) ){
					if( NULL === $globalNamespace ){
						$globalNamespace	= new StructureNamespace();
						$file->addNamespace( $globalNamespace );
					}
					$namespaceData	= $globalNamespace;
				}
				$this->parseStatement( $statement, $namespaceData, $file );
			}
		}
		return $file;
	}

	protected function requiresNamespaceContext( Node\Stmt $statement ): bool
	{
		return $statement instanceof ClassLike
			|| $statement instanceof FunctionNode
			|| $statement instanceof Stmt\Const_
			|| $statement instanceof Stmt\Use_
			|| $statement instanceof Stmt\GroupUse;
	}

	/**
	 *	@param	array<Node\Stmt> $statements
	 */
	protected function parseStatements( array $statements, StructureNamespace $namespace, File_ $file ): void
	{
		foreach( $statements as $statement )
			$this->parseStatement( $statement, $namespace, $file );
	}

	protected function parseStatement( Node\Stmt $statement, ?StructureNamespace $namespace, File_ $file ): void
	{
		if( ( $statement instanceof Stmt\Use_ || $statement instanceof Stmt\GroupUse ) && NULL !== $namespace ){
			$this->parseImports( $statement, $namespace, $file );
			return;
		}
		if( $statement instanceof Stmt\Const_ && NULL !== $namespace ){
			$this->parseGlobalConstants( $statement, $namespace, $file );
			return;
		}
		if( $statement instanceof ClassLike && NULL !== $statement->name ){
			$structure	= $this->parseClassLike( $statement, $namespace, $file );
			if( $structure instanceof Interface_ ){
				$file->addInterface( $structure );
				$namespace?->addInterface( $structure );
			}
			else if( $structure instanceof Trait_ ){
				$file->addTrait( $structure );
				$namespace?->addTrait( $structure );
			}
			else{
				$file->addClass( $structure );
				$namespace?->addClass( $structure );
			}
		}
		else if( $statement instanceof FunctionNode ){
			$function	= $this->parseFunction( $statement, $file, $namespace );
			$file->setFunction( $function );
			$namespace?->addFunction( $function );
		}
	}

	protected function parseGlobalConstants( Stmt\Const_ $node, StructureNamespace $namespace, File_ $file ): void
	{
		foreach( $node->consts as $constantNode ){
			$constant	= new Constant_( $constantNode->name->toString() );
			$constant->setParent( $namespace );
			$constant->setValue( $this->expressionToString( $constantNode->value ) );
			$constant->setValueExpression( $this->expressionToStructure( $constantNode->value ) );
			$constant->setLine( $this->lineRange( $constantNode ) );
			$constant->setSourceSpan( $this->sourceSpan( $constantNode ) );
			$this->applyAttributes( $constant, $node->attrGroups, $namespace );
			$namespace->addConstant( $constant );
			$file->addConstant( $constant, $namespace->getName() );
		}
	}

	protected function parseImports( Stmt\Use_|Stmt\GroupUse $statement, StructureNamespace $namespace, File_ $file ): void
	{
		$prefix	= $statement instanceof Stmt\GroupUse ? $statement->prefix->toString().'\\' : '';
		foreach( $statement->uses as $use ){
			$type	= $use->type !== Stmt\Use_::TYPE_UNKNOWN ? $use->type : $statement->type;
			$type	= match( $type ){
				Stmt\Use_::TYPE_FUNCTION	=> StructureImport::TYPE_FUNCTION,
				Stmt\Use_::TYPE_CONSTANT	=> StructureImport::TYPE_CONSTANT,
				default						=> StructureImport::TYPE_CLASS,
			};
			$name	= $prefix.$use->name->toString();
			$import	= new StructureImport( $name, $use->getAlias()->toString(), $type );
			$import->setLine( $this->lineRange( $use ) );
			$import->setSourceSpan( $this->sourceSpan( $use ) );
			$namespace->addImport( $import );
			$file->addImport( $import );
		}
	}

	protected function parseClassLike( ClassLike $node, ?StructureNamespace $namespace, File_ $parent ): Class_|Interface_|Trait_
	{
		if( NULL === $node->name )
			throw new InvalidArgumentException( 'Anonymous class declarations cannot be added to the file structure' );
		$name		= $node->name->toString();
		$structure	= match( TRUE ){
			$node instanceof EnumNode			=> new Enum_( $name, $node->scalarType?->toString() ),
			$node instanceof InterfaceNode	=> new Interface_( $name ),
			$node instanceof TraitNode			=> new Trait_( $name ),
			default										=> new Class_( $name ),
		};
		if( $node instanceof EnumNode && NULL !== $node->scalarType && $structure instanceof Enum_ )
			$structure->setBackingTypeStructure( $this->typeToStructure( $node->scalarType, $namespace ) );
		$structure->setNamespace( $namespace?->getName() );
		$structure->setParent( $parent );
		$structure->setLine( $this->lineRange( $node ) );
		$structure->setSourceSpan( $this->sourceSpan( $node ) );
		$this->decorate( $structure, $node );
		$this->applyAttributes( $structure, $node->attrGroups, $namespace );

		if( $node instanceof ClassNode && $structure instanceof Class_ ){
			$structure->setFinal( ( $node->flags & ClassNode::MODIFIER_FINAL ) !== 0 );
			$structure->setAbstract( ( $node->flags & ClassNode::MODIFIER_ABSTRACT ) !== 0 );
			$structure->setReadonly( ( $node->flags & ClassNode::MODIFIER_READONLY ) !== 0 );
			if( NULL !== $node->extends )
				$structure->setExtendedClassName( $this->resolveNodeName( $node->extends, $namespace ) );
			foreach( $node->implements as $interface )
				$structure->setImplementedInterfaceName( $this->resolveNodeName( $interface, $namespace ) );
		}
		else if( $node instanceof InterfaceNode && $structure instanceof Interface_ ){
			foreach( $node->extends as $interface )
				$structure->setExtendedInterfaceName( $this->resolveNodeName( $interface, $namespace ) );
		}
		else if( $node instanceof EnumNode && $structure instanceof Enum_ ){
			foreach( $node->implements as $interface )
				$structure->setImplementedInterfaceName( $this->resolveNodeName( $interface, $namespace ) );
		}

		foreach( $node->stmts as $member ){
			if( $member instanceof Stmt\ClassMethod )
				$structure->setMethod( $this->parseMethod( $member, $structure, $namespace ) );
			else if( $member instanceof Stmt\TraitUse ){
				if( $structure instanceof Class_ || $structure instanceof Trait_ ){
					$traitNames	= [];
					foreach( $member->traits as $trait ){
						$traitName	= $this->resolveNodeName( $trait, $namespace );
						$traitNames[]	= $traitName;
						$structure->setUsedTraitName( $traitName );
					}
					$adaptations	= [];
					foreach( $member->adaptations as $adaptation ){
						$traitName	= NULL !== $adaptation->trait ? $this->resolveNodeName( $adaptation->trait, $namespace ) : NULL;
						$methodName	= $adaptation->method->toString();
						if( $adaptation instanceof Stmt\TraitUseAdaptation\Precedence ){
							$insteadOf	= [];
							foreach( $adaptation->insteadof as $trait )
								$insteadOf[]	= $this->resolveNodeName( $trait, $namespace );
							$adaptations[]	= new TraitAdaptation_( $methodName, $traitName, $insteadOf );
						}
						else if( $adaptation instanceof Stmt\TraitUseAdaptation\Alias ){
							$visibility	= NULL === $adaptation->newModifier
								? NULL
								: $this->accessFromFlags( $adaptation->newModifier );
							$adaptations[]	= new TraitAdaptation_(
								$methodName,
								$traitName,
								[],
								$adaptation->newName?->toString(),
								$visibility
							);
						}
					}
					$traitUse	= new TraitUse_( $traitNames, $adaptations );
					$traitUse->setLine( $this->lineRange( $member ) );
					$traitUse->setSourceSpan( $this->sourceSpan( $member ) );
					$structure->addTraitUse( $traitUse );
				}
			}
			else if( $member instanceof Stmt\Property ){
				if( $structure instanceof Class_ || $structure instanceof Trait_ )
					$this->parseProperties( $member, $structure, $namespace );
			}
			else if( $member instanceof Stmt\ClassConst )
				$this->parseConstants( $member, $structure, $namespace );
			else if( $member instanceof Stmt\EnumCase && $structure instanceof Enum_ )
				$this->parseEnumCase( $member, $structure, $namespace );
		}
		return $structure;
	}

	protected function parseProperties( Stmt\Property $node, Class_|Trait_ $structure, ?StructureNamespace $namespace ): void
	{
		foreach( $node->props as $property ){
			$member	= new Property_( $property->name->toString() );
			$member->setParent( $structure );
			$member->setAccess( $this->accessFromFlags( $node->flags ) );
			$member->setStatic( ( $node->flags & Stmt\Class_::MODIFIER_STATIC ) !== 0 );
			$member->setReadonly( ( $node->flags & Stmt\Class_::MODIFIER_READONLY ) !== 0 );
			if( NULL !== $node->type )
				$member->setType( $this->typeToString( $node->type, $namespace ) );
			if( NULL !== $node->type )
				$member->setStructuredType( $this->typeToStructure( $node->type, $namespace ) );
			if( NULL !== $property->default ){
				$member->setDefault( $this->expressionToString( $property->default ) );
				$member->setDefaultExpression( $this->expressionToStructure( $property->default ) );
			}
			$member->setLine( $this->lineRange( $node ) );
			$member->setSourceSpan( $this->sourceSpan( $property ) );
			$this->applyAttributes( $member, $node->attrGroups, $namespace );
			$structure->setProperty( $member );
		}
	}

	protected function parseConstants( Stmt\ClassConst $node, Class_|Trait_|Interface_ $structure, ?StructureNamespace $namespace ): void
	{
		foreach( $node->consts as $constant ){
			$member	= new Constant_( $constant->name->toString() );
			$member->setParent( $structure );
			$member->setAccess( $this->accessFromFlags( $node->flags ) );
			$member->setFinal( ( $node->flags & Stmt\Class_::MODIFIER_FINAL ) !== 0 );
			if( NULL !== $node->type )
				$member->setType( $this->typeToString( $node->type, $namespace ) );
			if( NULL !== $node->type )
				$member->setStructuredType( $this->typeToStructure( $node->type, $namespace ) );
			$member->setValue( $this->expressionToString( $constant->value ) );
			$member->setValueExpression( $this->expressionToStructure( $constant->value ) );
			$member->setLine( $this->lineRange( $node ) );
			$member->setSourceSpan( $this->sourceSpan( $constant ) );
			$this->applyAttributes( $member, $node->attrGroups, $namespace );
			$structure->setConstant( $member );
		}
	}

	protected function parseEnumCase( Stmt\EnumCase $node, Enum_ $structure, ?StructureNamespace $namespace ): void
	{
		$case	= new EnumCase_( $node->name->toString(), $this->expressionToString( $node->expr ) );
		$case->setValueExpression( $this->expressionToStructure( $node->expr ) );
		$case->setLine( $this->lineRange( $node ) );
		$case->setSourceSpan( $this->sourceSpan( $node ) );
		$this->applyAttributes( $case, $node->attrGroups, $namespace );
		$structure->setCaseObject( $case );
	}

	protected function parseFunction( FunctionNode $node, File_ $parent, ?StructureNamespace $namespace ): Function_
	{
		$function	= new Function_( $node->name->toString() );
		$function->setNamespace( $namespace?->getName() );
		$this->setFunctionDetails( $function, $node, $parent, $namespace );
		return $function;
	}

	protected function parseMethod( Stmt\ClassMethod $node, Class_|Interface_|Trait_ $parent, ?StructureNamespace $namespace ): Method_
	{
		$method	= new Method_( $node->name->toString() );
		$method->setParent( $parent );
		$method->setAccess( $this->accessFromFlags( $node->flags ) );
		$method->setStatic( ( $node->flags & Stmt\Class_::MODIFIER_STATIC ) !== 0 );
		$method->setFinal( ( $node->flags & Stmt\Class_::MODIFIER_FINAL ) !== 0 );
		$method->setAbstract( ( $node->flags & Stmt\Class_::MODIFIER_ABSTRACT ) !== 0 );
		$this->setFunctionDetails( $method, $node, $parent, $namespace );
		return $method;
	}

	protected function setFunctionDetails( Function_ $function, FunctionNode|Stmt\ClassMethod $node, File_|Class_|Interface_|Trait_ $parent, ?StructureNamespace $namespace ): void
	{
		$function->setParent( $parent );
		$function->setLine( $this->lineRange( $node ) );
		$function->setSourceSpan( $this->sourceSpan( $node ) );
		$function->setSourceCode( $this->sourceLines( $node ) );
		$function->setReference( $node->byRef );
		$this->decorate( $function, $node );
		$this->applyAttributes( $function, $node->getAttrGroups(), $namespace );
		foreach( $node->params as $parameter ){
			$parameterData	= $this->parseParameter( $parameter, $namespace );
			if( NULL !== $parameterData ){
				$parameterData->setParent( $function );
				$function->setParameter( $parameterData );
				if( $parameterData->isPromoted() && ( $parent instanceof Class_ || $parent instanceof Trait_ ) )
					$this->parsePromotedProperty( $parameter, $parent, $namespace );
			}
		}
		if( NULL !== $node->returnType ){
			$return	= new Return_( $this->typeToString( $node->returnType, $namespace ) );
			$return->setStructuredType( $this->typeToStructure( $node->returnType, $namespace ) );
			$return->setParent( $function );
			$function->setReturn( $return );
		}
	}

	protected function parseParameter( Node\Param $node, ?StructureNamespace $namespace ): ?Parameter_
	{
		if( !$node->var instanceof Expr\Variable || !is_string( $node->var->name ) )
			return NULL;
		$parameter	= new Parameter_( $node->var->name );
		$parameter->setReference( $node->byRef );
		$parameter->setVariadic( $node->variadic );
		$parameter->setPromoted( ( $node->flags & ( Stmt\Class_::MODIFIER_PUBLIC | Stmt\Class_::MODIFIER_PROTECTED | Stmt\Class_::MODIFIER_PRIVATE ) ) !== 0 );
		$parameter->setReadonly( ( $node->flags & Stmt\Class_::MODIFIER_READONLY ) !== 0 );
		if( $parameter->isPromoted() )
			$parameter->setAccess( $this->accessFromFlags( $node->flags ) );
		$parameter->setLine( $this->lineRange( $node ) );
		$parameter->setSourceSpan( $this->sourceSpan( $node ) );
		$this->applyAttributes( $parameter, $node->attrGroups, $namespace );
		if( NULL !== $node->type )
			$parameter->setCast( $this->typeToString( $node->type, $namespace ) );
		if( NULL !== $node->type )
			$parameter->setStructuredCast( $this->typeToStructure( $node->type, $namespace ) );
		if( NULL !== $node->default ){
			$parameter->setDefault( $this->expressionToString( $node->default ) );
			$parameter->setDefaultExpression( $this->expressionToStructure( $node->default ) );
		}
		return $parameter;
	}

	protected function parsePromotedProperty( Node\Param $node, Class_|Trait_ $parent, ?StructureNamespace $namespace ): void
	{
		if( !$node->var instanceof Expr\Variable || !is_string( $node->var->name ) )
			return;
		$property	= new Property_( $node->var->name );
		$property->setParent( $parent );
		$property->setPromoted();
		$property->setAccess( $this->accessFromFlags( $node->flags ) );
		$property->setReadonly( ( $node->flags & Stmt\Class_::MODIFIER_READONLY ) !== 0 );
		if( NULL !== $node->type )
			$property->setType( $this->typeToString( $node->type, $namespace ) );
		if( NULL !== $node->type )
			$property->setStructuredType( $this->typeToStructure( $node->type, $namespace ) );
		if( NULL !== $node->default ){
			$property->setDefault( $this->expressionToString( $node->default ) );
			$property->setDefaultExpression( $this->expressionToStructure( $node->default ) );
		}
		$property->setLine( $this->lineRange( $node ) );
		$property->setSourceSpan( $this->sourceSpan( $node ) );
		$this->applyAttributes( $property, $node->attrGroups, $namespace );
		$parent->setProperty( $property );
	}

	protected function decorate( File_|Interface_|Class_|Trait_|Function_|Method_ $structure, Node $node ): void
	{
		$comment	= $node->getDocComment();
		if( $comment instanceof Doc )
			$this->docDecorator->decorateCodeDataWithDocData( $structure, $this->docParser->parseBlock( $comment->getText() ) );
	}

	/**
	 *	@param array<Node\AttributeGroup> $groups
	 */
	protected function applyAttributes( Class_|Interface_|Trait_|Function_|Method_|Member_|Parameter_|EnumCase_ $structure, array $groups, ?StructureNamespace $namespace = NULL ): void
	{
		foreach( $groups as $group ){
			foreach( $group->attrs as $attribute ){
				$arguments	= [];
				$argumentExpressions	= [];
				foreach( $attribute->args as $argument ){
					$key	= $argument->name?->toString() ?? count( $arguments );
					$arguments[$key]	= $this->expressionToString( $argument->value ) ?? '';
					$dataExpression	= $this->expressionToStructure( $argument->value );
					if( NULL !== $dataExpression )
						$argumentExpressions[$key]	= $dataExpression;
				}
				$data	= new Attribute_( $this->resolveNodeName( $attribute->name, $namespace ), $arguments );
				foreach( $argumentExpressions as $key => $expression )
					$data->setArgumentExpression( $key, $expression );
				$data->setLine( $this->lineRange( $attribute ) );
				$data->setSourceSpan( $this->sourceSpan( $attribute ) );
				$structure->addAttribute( $data );
			}
		}
	}

	protected function typeToString( Node $type, ?StructureNamespace $namespace = NULL ): string
	{
		return $this->typeToStructure( $type, $namespace )->toString();
	}

	protected function typeToStructure( Node $type, ?StructureNamespace $namespace = NULL ): StructureType
	{
		if( $type instanceof Identifier || $type instanceof Name ){
			$name	= $type instanceof Name ? $this->resolveTypeName( $type, $namespace ) : $type->toString();
			return new StructureType( TypeKind::NAMED, $name );
		}
		if( $type instanceof Node\NullableType )
			return new StructureType( TypeKind::NULLABLE, NULL, [$this->typeToStructure( $type->type, $namespace )] );
		if( $type instanceof Node\UnionType ){
			$types	= [];
			foreach( $type->types as $part )
				$types[]	= $this->typeToStructure( $part, $namespace );
			return new StructureType( TypeKind::UNION, NULL, $types );
		}
		if( $type instanceof Node\IntersectionType ){
			$types	= [];
			foreach( $type->types as $part )
				$types[]	= $this->typeToStructure( $part, $namespace );
			return new StructureType( TypeKind::INTERSECTION, NULL, $types );
		}
		throw new InvalidArgumentException( 'Unsupported type node: '.get_class( $type ) );
	}

	protected function resolveTypeName( Name $name, ?StructureNamespace $namespace ): string
	{
		$typeName	= $name->toString();
		if( in_array( strtolower( $typeName ), ['self', 'static', 'parent'], TRUE ) )
			return $typeName;
		return $this->resolveNodeName( $name, $namespace );
	}

	protected function expressionToStructure( ?Expr $expression ): ?Expression_
	{
		return NULL === $expression ? NULL : $this->nodeToExpression( $expression );
	}

	protected function nodeToExpression( Node $node ): Expression_
	{
		$children	= [];
		foreach( $node->getSubNodeNames() as $name )
			$children[$name]	= $this->convertNodeValue( $node->$name );
		return new Expression_( $node::class, $children );
	}

	/**
	 * Converts the heterogeneous subnode payload defined by nikic/php-parser.
	 *
	 * @return mixed Node payloads can be nested nodes, arrays, scalar literals, or null.
	 */
	protected function convertNodeValue( mixed $value ): mixed
	{
		if( $value instanceof Node )
			return $this->nodeToExpression( $value );
		if( is_array( $value ) ){
			$converted	= [];
			foreach( $value as $key => $item )
				$converted[$key]	= $this->convertNodeValue( $item );
			return $converted;
		}
		if( is_scalar( $value ) || NULL === $value )
			return $value;
		throw new InvalidArgumentException( 'Unsupported AST subnode value: '.get_debug_type( $value ) );
	}

	protected function resolveNodeName( Name $name, ?StructureNamespace $namespace ): string
	{
		if( $name->isFullyQualified() )
			return $name->toString();
		if( $name->isRelative() )
			return $namespace?->resolveClassName( 'namespace\\'.$name->toString() ) ?? $name->toString();
		return $namespace?->resolveClassName( $name->toString() ) ?? $name->toString();
	}

	protected function expressionToString( ?Expr $expression ): ?string
	{
		return NULL === $expression ? NULL : $this->prettyPrinter->prettyPrintExpr( $expression );
	}

	protected function lineRange( Node $node ): string
	{
		return $node->getStartLine().'-'.$node->getEndLine();
	}

	protected function sourceSpan( Node $node ): ?SourceSpan
	{
		$startOffset	= $node->getStartFilePos();
		$lastOffset	= $node->getEndFilePos();
		if( $startOffset < 0 || $lastOffset < $startOffset )
			return NULL;
		$endOffset	= $lastOffset + 1;
		return new SourceSpan(
			$startOffset,
			$endOffset,
			$node->getStartLine(),
			$node->getEndLine(),
			$this->columnAt( $startOffset ),
			$this->columnAt( $endOffset )
		);
	}

	protected function columnAt( int $offset ): int
	{
		$lower	= 0;
		$upper	= count( $this->sourceLineStarts ) - 1;
		while( $lower < $upper ){
			$middle	= intdiv( $lower + $upper + 1, 2 );
			if( $this->sourceLineStarts[$middle] <= $offset )
				$lower	= $middle;
			else
				$upper	= $middle - 1;
		}
		return $offset - $this->sourceLineStarts[$lower] + 1;
	}

	/** @return array<string> */
	protected function sourceLines( Node $node ): array
	{
		$start	= $node->getStartFilePos();
		$length	= $node->getEndFilePos() - $start + 1;
		$source	= substr( $this->sourceCode, $start, $length );
		return explode( "\n", str_replace( "\r\n", "\n", $source ) );
	}

	protected function accessFromFlags( int $flags ): string
	{
		if( ( $flags & Stmt\Class_::MODIFIER_PRIVATE ) !== 0 )
			return 'private';
		if( ( $flags & Stmt\Class_::MODIFIER_PROTECTED ) !== 0 )
			return 'protected';
		return 'public';
	}
}