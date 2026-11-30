<?php

namespace Engine\Api\Soap\Structure;

use Engine\Core\Collection\AbstractCollection;
use Engine\Core\Collection\Exception\CollectionIntegrityException;
use SoapHeader;

/** @extends AbstractCollection<SoapHeader> */
class SoapHeaderCollection extends AbstractCollection
{
    /**
     * @throws CollectionIntegrityException
     */
    public function __construct(SoapHeader ...$elements)
    {
        parent::__construct(...$elements);
    }
}
