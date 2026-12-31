# ADR-0092 – Integration Hub V2 SDK & Core Foundation Architecture

## Status

Accepted

## Context

Pixely Platform requires a robust, decoupled Integration Hub infrastructure to support enterprise connectors, asynchronous message processing, webhooks, and third-party integrations (such as Tuleap, CRM systems, webhooks, and future enterprise synchronization modules).

To avoid tight framework coupling and ensure that third-party extensions can interact with integration capabilities without depending directly on Laravel internals or specific HTTP transport mechanics, a clean architectural separation is required between:
1. **The Public SDK (`Pixely\SDK\IntegrationHub\Contracts`)**: Pure PHP, strictly typed, framework-agnostic contracts and value objects.
2. **The Core Composition Layer (`App\Core\IntegrationHub`)**: Singleton proxying (`DelegatingIntegrationHubClient`), Null Object fallback (`NullIntegrationHubClient`), and lifecycle orchestration (`IntegrationHubLifecycleManager`).
3. **The Concrete Integration Hub Extension (deferred)**: Implements concrete client behavior when installed and enabled.

## Decision

The Pixely Platform adopts the Integration Hub V2 architecture governed by the following decisions:

1. **Framework-Agnostic SDK Contracts (`Pixely\SDK\IntegrationHub\Contracts`)**:
   - `IntegrationHubClientInterface`
   - `ConnectionReference`
   - `ExecutionReference`
   - `IntegrationAction`
   - `IntegrationRequest`
   - `IntegrationResultInterface`
   - `IntegrationDispatchResult`
   - `IntegrationError`
   - `IntegrationAvailability`
   - Zero dependency on Laravel, Eloquent, Guzzle, or HTTP transport libraries.
   - Mandatory UUID v4 `correlationId`, optional `idempotencyKey`.
   - Strict `IntegrationDispatchResult` invariants (accepted = execution reference + no error; refused = error + no execution reference).

2. **Core Composition & Singleton Proxy Pattern (`App\Core\IntegrationHub`)**:
   - `DelegatingIntegrationHubClient` acts as a singleton proxy implementing `IntegrationHubClientInterface`.
   - Defaults to `NullIntegrationHubClient` when the Integration Hub extension is not installed or disabled.
   - Transparently switches to the concrete extension client upon activation and reverts to `NullIntegrationHubClient` upon deactivation.
   - Preserves references already injected into extensions and manages active call tracking and graceful draining without abrupt interruption.

3. **Lifecycle Integration**:
   - `IntegrationHubLifecycleManager` coordinates hub activation and deactivation without direct Core → Integration Hub extension coupling.

4. **Testing & Validation**:
   - Comprehensive unit test suites covering autoloading, SDK independence, singleton proxying, null/concrete switches, invariants, request validation, and fallback behavior.

## Consequences

### Advantages
- **Decoupled Architecture**: Extensions and SDK consumers remain independent of framework implementation details.
- **Graceful Fallback**: Core modules function normally without the Integration Hub extension via the Null Object pattern.
- **Robust Invariants**: Strongly typed value objects and constructors enforce business invariants at runtime.

### Constraints
- **Explicit Activation**: Concrete integration execution requires explicit activation via the lifecycle manager when the Integration Hub extension is enabled.
