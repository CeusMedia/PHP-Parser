<?php
declare(strict_types=1);

namespace CeusMedia\PhpParser\Structure;

class Enum_ extends Class_
{
	protected ?string $backingType;
	protected ?Type_ $backingTypeStructure	= NULL;

	/** @var array<string, string|null> */
	protected array $cases	= [];

	/** @var array<string, EnumCase_> */
	protected array $caseObjects	= [];

	public function __construct( string $name, ?string $backingType = NULL )
	{
		parent::__construct( $name );
		$this->backingType	= $backingType;
	}

	public function getBackingType(): ?string
	{
		return $this->backingType;
	}

	public function getBackingTypeStructure(): ?Type_
	{
		return $this->backingTypeStructure;
	}

	public function setBackingTypeStructure( ?Type_ $type ): self
	{
		$this->backingTypeStructure	= $type;
		return $this;
	}

	/** @return array<string, string|null> */
	public function getCases(): array
	{
		return $this->cases;
	}

	/** @return array<string, EnumCase_> */
	public function getCaseObjects(): array
	{
		return $this->caseObjects;
	}

	public function setCase( string $name, ?string $value = NULL ): self
	{
		$this->cases[$name]	= $value;
		return $this;
	}

	public function setCaseObject( EnumCase_ $case ): self
	{
		$name	= $case->getName();
		if( NULL === $name )
			return $this;
		$this->caseObjects[$name]	= $case;
		$this->cases[$name]			= $case->getValue();
		return $this;
	}
}