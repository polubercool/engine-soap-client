# engine-soap-client

SOAP client for Engine applications with typed requests and responses.

Requires PHP 8.4 or later and `ext-soap`.

From your application directory, add the GitHub repositories and install the package.

```sh
composer config repositories.engine-core vcs https://github.com/ubercool-tech/engine-core.git
composer config repositories.engine-soap-client vcs https://github.com/ubercool-tech/engine-soap-client.git
composer require ubercool-tech/engine-soap-client:^2.0.1
```

Version 2 uses `SoapHeaderCollection` of native PHP `SoapHeader` objects for request headers.

Licensed under the [MIT License](LICENSE).
