<?php

namespace Engine\Api\Soap\Contract;

use Engine\Api\Contract\ApiClientInterface;
use Engine\Api\Soap\Structure\SoapApiClientRequest;

interface SoapApiClientInterface extends ApiClientInterface
{
    public function sendRequest(SoapApiClientRequest $request): ?SoapApiClientResponseInterface;
}
