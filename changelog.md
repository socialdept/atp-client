# Changelog

All notable changes to `AtpClient` will be documented in this file.

## Version 0.3.17

### Fixed
- Array query parameters repeat their key once per value (`others=a&others=b`), as XRPC expects. They were sent as `others[0]=a`, which servers ignore, so calls such as `bsky->graph->getRelationships()` and `bsky->actor->getProfiles()` returned nothing.

## Version 0.3.16

### Added
- **Password sessions without storage.** `Atp::password()` signs in with a password (`createSession`), refreshes (`refreshSession`) and signs out (`deleteSession`), handing back an `AccessToken` and storing nothing. `Atp::withToken($token)` is a client for a token you hold, with nothing written to the credential provider or the key store.
- **Second factor.** `Atp::login($actor, $password, $authFactorToken)` and `createSession()` send the code the PDS emails to accounts with an email second factor.
- **`PasswordAuthException`**, a subclass of `AuthenticationException`, carries the PDS's error name and status, with `needsAuthFactor()`, `invalidCredentials()`, `takenDown()`, `rateLimited()` and `sessionEnded()`.
- **Account management calls** on `atproto->server`: `createAppPassword`, `listAppPasswords`, `revokeAppPassword`, `requestEmailConfirmation`, `confirmEmail`, `requestEmailUpdate`, `updateEmail` (with `emailAuthFactor`), `requestAccountDelete`, `deleteAccount`, `requestPasswordReset` and `resetPassword`, with their NSIDs on `AtprotoServer`.

### Fixed
- A procedure that takes no input is sent with no body. An empty JSON body was sent before, which the reference PDS refuses with `A request body was provided when none was expected`. This also fixes `chat->actor->deleteAccount()`. Pass `body: null` to `post()` for such a procedure.
- Password sessions no longer write a DPoP key to the key store. They never use one.

## Version 0.3.15

### Added
- **Signing out.** `Atp::oauth()->revoke($did)` revokes a stored session at the server and forgets it. OAuth sessions post the refresh token to the authorization server's `revocation_endpoint` (RFC 7009) with the DPoP proof and client assertion a refresh uses, falling back to the access token if the refresh token is refused. App password sessions call `com.atproto.server.deleteSession`. The credentials, DPoP key and cached session are forgotten whatever the server answers.
- `RevocationResult` reports the outcome: `revoked`, and a `RevocationFailure` (`NoSession`, `NoEndpoint`, `MissingDpopKey`, `Refused`, `Unreachable`) with the HTTP status and error when it was not. Revocation failures never throw unless you call `throw()` on the result.
- `SessionManager::revoke($did)` and `TokenRevoker`, which `revoke()` is built on.
- `FakeOAuthEngine::revoke()`, recorded like the other calls.

## Version 0.3.14

### Fixed
- **Sign-in honors `ATP_OAUTH_SCOPE`.** Authorization requests read the fixed `client.scopes` list while the client metadata document advertised `ATP_OAUTH_SCOPE`, so adding scopes to the env changed nothing at sign-in, and the two could disagree. `ClientMetadataManager::getScopes()` is now the one source for the authorization request, the metadata document, the localhost client id and `atp-client:dev-client`.

### Changed
- `client.scopes` reads `ATP_OAUTH_SCOPE` (space-separated, default `atproto transition:generic`), and the separate `oauth.scope` key is gone from the shipped config. Published configs that still have it keep working: an `oauth.scope` other than the default, meaning the env is set, wins over a fixed `client.scopes` list. `client.scopes` may also be a space-separated string.

## Version 0.3.13

### Changed
- Allows Guzzle 8 alongside Guzzle 7 (`guzzlehttp/guzzle` `^7.0|^8.0`), so the package installs in a fresh Laravel app without downgrading Guzzle. With atp-support 0.3.5 and atp-schema 0.4.12 or later, the whole tree resolves to Guzzle 8.

## Version 0.3.12

### Added
- **Lexicon publishing commands.** `lexicon:publish` writes local lexicons to your repo as `com.atproto.lexicon.schema` records, `lexicon:unpublish` removes them, and `lexicon:status` compares local files with what the network publishes. Publishing refuses a lexicon with lint errors, requires the `_lexicon` DNS record to name the publishing account, skips identical schemas, needs `--update` to replace one, and refuses breaking changes unless `--allow-breaking`. Sign in with `--as` and an app password, or a session the app holds.

### Changed
- Requires `socialdept/atp-schema` `^0.4.9`, for its lexicon authoring tools.

## Version 0.3.11

### Fixed
- **`Atp::fake()` can fake repo writes.** `createRecord`, `putRecord`, `deleteRecord`, `applyWrites` and the record helpers built on them (`bsky->post`, `like`, `follow`, `profile`) read the repo from the session, which the fake does not have, so they crashed under the fake although the testing docs show stubbing `createRecord`. They now ask the client for the repo through `Client::repoDid()`, which the fake answers with the account it acts as, and the fake skips the scope check, having no scopes.

### Added
- `Client::repoDid()` and `Client::authorizeRepoWrite($collection, $action)`.

## Version 0.3.10

### Fixed
- **The OAuth callback checks the account.** `callback()` trusted whichever DID the token response named. Any authorization server could name any DID, so it now checks, before storing the DPoP key or firing `SessionAuthenticated`, that the DID's PDS uses the issuing server, and that a flow started from a handle landed on that handle's DID. A failure throws `AuthenticationException`.
- **The redirect's issuer is checked.** `callback()` takes the `iss` parameter from the redirect and refuses one that differs from the server the flow started at (RFC 9207), before exchanging the code.

### Added
- `OAuthEngine::authorizeAt($server, $scopes, $prompt)`: start at an authorization server without naming an account, for a "Log in with" button.
- `OAuthEngine::verifyAccount($did, $issuer, $handle)`, for callers exchanging the code themselves after `callbackWithoutExchange()`.
- `authorize()` sends the identifier as `login_hint`, and takes a `prompt`, such as `create` to open on account creation.
- `AuthorizationServerDiscovery::forAuthorizationServer($url)`.
- `FakeOAuthEngine::authorizeAt()`.

### Changed
- `authorize()` gains a fourth optional parameter, `$prompt`, and `callback()` a fourth, `$issuer`. Calls are unaffected, but a subclass overriding either method must add the parameter to its signature.

## Version 0.3.9

### Fixed
- **Service auth lookups are throttled.** A token whose signature failed against the cached DID document caused an uncached refetch every time, and a DID that failed to resolve was looked up again on every request. Anyone can send a token naming any DID, so each forged token cost a fetch from the DID's host and up to the resolver timeout of request time. The refetch now happens at most once a minute per DID, and a failed resolution is remembered for a minute, through the cache the service provider passes to `ServiceAuth`. Key rotation still works: the first token after a rotation refetches.

## Version 0.3.3

### Added
- **Inbound service auth**: `ServiceAuth` verifies the short-lived JWT one atproto service signs to call another: `alg` allowlist (`ES256K`/`ES256`, so `none` never reaches the signature check), 64-byte compact signature, `iss` as a DID, `exp` with 30s clock skew, constant-time `aud` comparison, `lxm` method binding, then the signature against the key the issuer publishes at `#atproto` (or the `kid` fragment). A failure against a cached DID document is retried uncached, so a key rotation does not refuse a valid token.
- `atp.service-auth:<nsid>` route middleware: refuses in XRPC error shape (`AuthMissing`, `BadJwt`, `JwtExpired`, `BadJwtAudience`, `BadJwtLexiconMethod`, `BadJwtIss`, `BadJwtSignature`) and attaches the verified `ServiceAuthToken` to the request under `VerifyServiceAuthMiddleware::ATTRIBUTE`.
- `ServiceAuthToken` DTO (`did()`, `authorizes()`, `secondsRemaining()`, `claim()`) and `ServiceAuthException` carrying the XRPC `error` code and HTTP status.
- `ServiceAuth::mint()` for the calling side, taking a signing callback so the package never holds repo keys.
- `config('atp-client.service_auth.audience')` (`ATP_SERVICE_AUTH_AUDIENCE`): the service identifier this app answers to. Unset skips the audience check.
- `docs/service-auth.md` documenting the verification order, error responses, key rotation, minting, and the trust model.

## Version 0.3.2

### Added
- `SessionInvalid` event — fired when a session is found terminally invalid *before* a refresh can run (no credentials, or an OAuth grant whose DPoP key is gone). At that point no `Session` object exists, so `SessionRefreshFailed` cannot fire; consumers listen for `SessionInvalid` to flag the account for reconnect from these pre-refresh paths (e.g. a scheduled publish that touches a dead session).

### Fixed
- `Credentials::expiresIn()` cast the Carbon 3 float result to `int` explicitly, silencing the PHP 8.4 implicit float→int precision-loss deprecation raised on every session build/probe.

## Version 0.3.1

### Added
- `RefreshFailureReason` enum + `OAuthErrorClassifier` — structured, parse-the-`error` classification of refresh failures into terminal (`invalid_grant`, `invalid_client`, missing refresh token, account inactive/not-found) vs transient (`use_dpop_nonce`, `temporarily_unavailable`, rate-limit, 5xx, network, unknown), replacing message string-sniffing. Both real terminal shapes are covered: `invalid_grant` and the account-gone `{"error":"InvalidRequest","message":"Could not find user info..."}`.
- `SessionHealth` DTO + `AtpClient::probe()` — a cheap authenticated liveness probe over `com.atproto.server.getSession` that reports healthy / stale-access / terminal (dead grant or takendown/suspended/deactivated) / transient. Ideal for inactivity keep-alive that flags a session only on a real refusal.
- `SessionManager::refresh(string $actor)` — force a token refresh regardless of the access-token window (inactivity keep-alive, reactive-401).
- `SessionRefreshFailed::$failureReason` (typed, nullable) alongside the existing `reason` string; `config('atp-client.session.allow_key_regeneration')` (default `false`).
- `docs/sessions.md` documenting the session lifecycle and a copy-paste keep-alive command.

### Fixed
- Do not silently mint a new DPoP key for an EXISTING OAuth session when the key is missing — the refresh token is bound to the old key, so a new one guarantees `invalid_grant`. Throw `OAuthSessionInvalidException::missingDpopKey()` for a clean reconnect instead (opt out via `allow_key_regeneration`).
- Lock-timeout no longer replays a consumed single-use refresh token: it adopts a concurrently-rotated token or fails transient (`TransientAuthFailureException`), never `invalid_grant`.
- Reactive refresh on a `401` (non-`use_dpop_nonce`): the access token can be stale before its stored window elapses because `expires_in` is unreliable across PDSes, so a call now force-refreshes once and replays.
- README: corrected the stale `TokenRefreshed`/`TokenRefreshing` event references to `SessionUpdated`/`SessionRefreshing`.

## Version 0.3.0

### Fixed
- Serialize OAuth token refreshes per-DID with an atomic cache lock. Refresh tokens are single-use, so when a publish fanned out into several authenticated calls they could race to refresh the same stale token: the first rotated it, the rest got `invalid_grant`, and the session was stranded until the user reconnected. The lock now re-reads credentials before refreshing and adopts a concurrently-rotated token instead of replaying a consumed one.

### Added
- `session.refresh_serialize`, `session.refresh_lock_wait`, and `session.refresh_lock_ttl` config (env: `ATP_REFRESH_SERIALIZE`, `ATP_REFRESH_LOCK_WAIT`, `ATP_REFRESH_LOCK_TTL`). Serialization is on by default and requires a lock-capable cache store (redis, memcached, database, array, file); disable to restore the previous unsynchronized behavior.

## Version 0.2.4

### Fixed
- Apply boolean query-param encoding to the **public** (unauthenticated) XRPC path too. v0.2.3 fixed only the authenticated path, so public calls such as `Atp::public($pds)->atproto->repo->listRecords(...)` still sent the default `reverse=false` as `"0"` and were rejected by strict PDSes with `Expected boolean value type (got "0")`.

## Version 0.2.3

### Fixed
- Encode boolean query parameters as the literal strings `true`/`false` on GET/DELETE requests. PHP previously cast `false` to `"0"`, which XRPC rejected with `Expected boolean value type (got "0")` (e.g. `com.atproto.repo.listRecords` with the default `reverse: false`).

## Version 1.0

### Added
- Everything
