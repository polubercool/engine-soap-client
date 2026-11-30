<?php

namespace Engine\Api\Soap\Structure;

use Engine\Api\Enum\ContentTypeEnum;
use Engine\Api\Enum\RequestMethodEnum;
use Engine\Api\Soap\Contract\SoapApiClientRequestInterface;
use Engine\Core\Dto\NameValueDtoCollection;

readonly class SoapApiClientRequest implements SoapApiClientRequestInterface
{
    public function __construct(
        public string $url,
        public string $operation,
        public array|object $params = [],
        public RequestMethodEnum $requestMethod = RequestMethodEnum::POST,
        public ContentTypeEnum $contentType = ContentTypeEnum::xml,
        public NameValueDtoCollection $headers = new NameValueDtoCollection(),
        public NameValueDtoCollection $soapOptions = new NameValueDtoCollection(),
        public SoapHeaderCollection $inputHeaders = new SoapHeaderCollection(),
        public ?int $timeoutSeconds = 60,
    )
    {
    }
}
