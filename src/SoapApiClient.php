<?php

namespace Engine\Api\Soap;

use DateMalformedStringException;
use DateTimeImmutable;
use Engine\Api\Enum\ContentTypeEnum;
use Engine\Api\Enum\ResponseCodeEnum;
use Engine\Api\Exception\CoreApiException;
use Engine\Api\Soap\Contract\SoapApiClientInterface;
use Engine\Api\Soap\Contract\SoapApiClientResponseInterface;
use Engine\Api\Soap\Structure\SoapApiClientRequest;
use Engine\Api\Soap\Structure\SoapApiClientResponse;
use Engine\Core\Collection\Exception\CollectionIntegrityException;
use Engine\Core\Dto\NameValueDtoCollection;
use Engine\Logger\Contract\LoggerInterface;
use Engine\Logger\Structure\LogMessage;
use SoapClient;
use SoapFault;

class SoapApiClient implements SoapApiClientInterface
{
    /** @var array<string, array{options: array, client: SoapClient}> */
    private array $clients = [];
    private ?CoreApiException $lastError = null;

    public function __construct(
        private LoggerInterface $logger,
        private readonly NameValueDtoCollection $defaultOptions = new NameValueDtoCollection(),
        private ?bool $logRequests = false,
    ) {}

    /**
     * @param SoapApiClientRequest $request
     *
     * @return SoapApiClientResponseInterface|null
     *
     * @throws CoreApiException
     * @throws DateMalformedStringException
     * @throws CollectionIntegrityException
     */
    public function sendRequest(SoapApiClientRequest $request): ?SoapApiClientResponseInterface
    {
        $client = null;
        $start = microtime(true);
        try {
            $callOptions = [];
            foreach ($request->soapOptions as $option) {
                $callOptions[$option->name] = $option->value;
            }

            $client = $this->getClient($request, $callOptions);
            $result = $client->__soapCall(
                name: $request->operation,
                args: [$request->params],
                options: $callOptions ?: null,
                inputHeaders: !$request->inputHeaders->isEmpty()
                    ? $request->inputHeaders->getElements()
                    : null,
                outputHeaders: $outputHeaders,
            );

            $duration = (int) ((microtime(true) - $start) * 1000);

            if ($this->logRequests) {
                $this->logger->log(
                    new LogMessage(
                        message: 'SOAP request',
                        dataBag: [
                            'operation' => $request->operation,
                            'wsdl' => $request->url,
                            'durationMs' => $duration,
                            'requestHeaders' => $request->inputHeaders,
                            'soapOptions' => $request->soapOptions,

                            'soapRequest' => mb_strlen(
                                (string) $client->__getLastRequest(),
                            ) > 4096
                                ? mb_substr(
                                    (string) $client->__getLastRequest(),
                                    0,
                                    4096,
                                ) . '...'
                                : (string) $client->__getLastRequest(),

                            'soapResponse' => mb_strlen(
                                (string) $client->__getLastResponse(),
                            ) > 4096
                                ? mb_substr(
                                    (string) $client->__getLastResponse(),
                                    0,
                                    4096,
                                ) . '...'
                                : (string) $client->__getLastResponse(),
                        ],
                    ),
                );
            }

            return new SoapApiClientResponse(
                httpCode: ResponseCodeEnum::OK,
                rawRequest: (string) $client->__getLastRequest(),
                rawResponse: (string) $client->__getLastResponse(),
                contentType: ContentTypeEnum::xml,
                duration: new DateTimeImmutable('@0')
                    ->modify("+{$duration} milliseconds"),
                parsedBody: $result,
                outputHeaders: $outputHeaders
                    ? NameValueDtoCollection::fromArray($outputHeaders)
                    : new NameValueDtoCollection(),
            );
        } catch (SoapFault $e) {
            $duration = (int) ((microtime(true) - $start) * 1000);

            if ($this->logRequests) {
                $this->logger->log(
                    new LogMessage(
                        message: 'SOAP request failed',
                        dataBag: [
                            'operation' => $request->operation,
                            'wsdl' => $request->url,
                            'durationMs' => $duration,
                            'soapRequest' => $client?->__getLastRequest(),
                            'soapResponse' => $client?->__getLastResponse(),
                            'exceptionMessage' => $e->getMessage(),
                        ],
                    ),
                );
            }

            $this->lastError = new CoreApiException(
                message: 'Soap client request failed',
                sourceClass: self::class,
                previous: $e,
                context: [
                    'operation' => $request->operation,
                    'soapRequest' => $client?->__getLastRequest(),
                    'soapResponse' => $client?->__getLastResponse(),
                ],
            );

            throw $this->lastError;
        }
    }

    /**
     * @return CoreApiException|null
     */
    public function getLastError(): ?CoreApiException
    {
        return $this->lastError;
    }

    /**
     * @throws SoapFault
     */
    private function getClient(SoapApiClientRequest $request, array $callOptions): SoapClient
    {
        $options = [];
        foreach ($this->defaultOptions as $option) {
            $options[$option->name] = $option->value;
        }

        $options = array_replace($options, $callOptions);
        $options['connection_timeout'] = $request->timeoutSeconds ?? 30;
        $options['trace'] = true;
        $options['exceptions'] = true;
        ksort($options);

        if (($this->clients[$request->url]['options'] ?? null) !== $options) {
            $this->clients[$request->url] = [
                'options' => $options,
                'client' => new SoapClient($request->url, $options),
            ];
        }

        return $this->clients[$request->url]['client'];
    }
}
