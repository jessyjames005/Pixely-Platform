# Integration Hub V2 — Core & HTTP/REST Gateway Architecture

## 1. Internal Architecture

The Integration Hub V2 extension (`app/Extensions/IntegrationHub/`) implements the concrete capabilities defined by the framework-agnostic SDK (`Pixely\SDK\IntegrationHub\Contracts`).

- **Extension Lifecycle**: Managed by `IntegrationHubExtension`, registering `IntegrationHubServiceProvider`.
- **Client Implementation**: `IntegrationHubClient` implements `IntegrationHubClientInterface`, bridging SDK requests to concrete connector dispatchers based on the target connection's configuration.
- **Lifecycle Activation**: Automatically hooks into the Core `IntegrationHubLifecycleManager` when enabled.

## 2. HTTP/REST Connector Contract & Capabilities

The `HttpRestConnector` provides a robust transport layer supporting:
- **Methods**: GET, POST, PUT, PATCH, DELETE.
- **Parameters**: Custom headers, query parameters, and JSON payloads.
- **Authentication**: API Key (custom header/query), Bearer Token, and HTTP Basic Authentication.
- **Safety Limits**: Capped timeouts (1 to 60 seconds) and maximum response size enforcement (default 5MB).
- **Secure Logging**: Automatically redacts sensitive credentials and authorization headers from logs and error payloads.

## 3. Connection Model & Secret Storage

Connections are persisted via the `IntegrationConnection` Eloquent model (`integration_connections` table):
- **Stable Identifiers**: UUID v4 identifiers.
- **Encrypted Credentials**: Sensitive credentials (`credentials` JSON attribute) are encrypted at rest using Laravel's built-in `'encrypted:array'` Eloquent cast (AES-256-CBC via `APP_KEY`). Note: This is an explicit temporary storage mechanism pending a dedicated Credential Vault module with RBAC and rotation. Credentials are strictly excluded from all API responses, logs, exception messages, and execution metadata.
- **State Control**: Active/inactive flags allowing graceful disconnection or maintenance.

## 4. SSRF Security Model & DNS Pinning

To prevent Server-Side Request Forgery (SSRF) and DNS rebinding vulnerabilities, every outgoing HTTP request undergoes strict pre-dispatch validation via `SsrfProtector` and transport-level pinning:
- **Scheme Validation**: Only `http` and `https` protocols are permitted.
- **IP & Range Blocking**: Resolves all A and AAAA records for hostnames. Rejects the request if *any* resolved address falls within loopback, private networks (RFC 1918), link-local, cloud metadata services (e.g. `169.254.169.254`), CGNAT, test ranges, multicast, or broadcast addresses (defense against DNS rebinding and split-horizon attacks).
- **Port Blocking**: Prohibits sensitive and infrastructure ports (SSH, SMTP, database ports).
- **DNS Pinning**: Enforces connection pinning using Guzzle's `resolve` option (`CURLOPT_RESOLVE`), mapping the target hostname and port to the pre-validated IP address. This prevents independent transport DNS lookups while preserving the original `Host` header, TLS SNI, and strict SSL certificate verification (`verify => true`).
- **Redirect Disabling**: Automatic HTTP redirects are disabled (`follow_location => false`) to prevent redirect-based SSRF bypasses.

## 5. Error Handling & Results

All operations return structured `IntegrationDispatchResult` value objects:
- **Accepted**: Contains a valid `ExecutionReference` with correlation ID preservation and response metadata.
- **Refused**: Contains an explicit `IntegrationError` with structured error codes (e.g. `SSRF_VALIDATION_FAILED`, `CONNECTION_NOT_FOUND`, `CONNECTION_INACTIVE`, `RESPONSE_TOO_LARGE`, `NETWORK_EXCEPTION`) without leaking internal transport details.

## 6. Known Limitations & Technical Decisions

- **Credential Vault**: Uses Laravel's native encrypted attribute casting pending a dedicated enterprise Vault module.
- **Asynchronous Execution**: Executes synchronously in IH2; asynchronous queue processing is deferred to future asynchronous workflow lots.
