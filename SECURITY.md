# Security Policy

## Supported Versions

Security updates and patches are actively provided for the following branches and releases of **RivoCP**:

| Version / Branch | Supported | Notes |
| :--- | :---: | :--- |
| `main` (current) | :white_check_mark: | Active development & security hardening (PHP 8.5 target) |
| Latest `v3.x` Release | :white_check_mark: | SHA-256 checksummed & SLSA provenance attested |
| Older / Legacy Releases | :x: | Upgrade to the latest release |

---

## Reporting a Vulnerability

**Please do NOT report security vulnerabilities through public GitHub Issues, Discussions, or Pull Requests.**

Instead, report security issues privately using **GitHub Private Vulnerability Reporting**:

👉 **[Report a vulnerability privately](https://github.com/RivoCP/rivocp/security/advisories/new)**

### What to Include
- Clear description of the vulnerability and affected component (`panel/`, `server/`, `install/`, OpenAPI endpoint, or configuration template)
- Reproduction steps, proof-of-concept, or affected HTTP/CLI request
- Potential impact (privilege escalation, tenant isolation bypass, RCE, SSRF, XSS, credential disclosure, etc.)
- Suggested fix or mitigation (optional)

### Response Timeline
- **Acknowledgement:** Within 48 hours
- **Initial Triage & Severity Assessment:** Within 7 days
- **Coordinated Disclosure:** A fix and GitHub Security Advisory (with CVE if applicable) will be published once a patch is verified.

---

## Security Architecture & Supply-Chain Hardening

RivoCP enforces defense-in-depth across code, runtime, and CI/CD:

- **Least-Privilege & Multi-Tenant Isolation:** Strict RBAC (`ADMIN`-only system operations), global Eloquent tenant scoping (`BelongsToRivoTenant`), TOTP 2FA with encrypted secrets, and scoped Sanctum API tokens.
- **Encrypted Secrets at Rest:** API tokens, backup credentials, TOTP secrets, and bouncer keys are encrypted at rest and never exposed in logs or API responses.
- **Automated Security Scanning:** Continuous CodeQL analysis (`actions` & `javascript-typescript`), Trivy filesystem/secret/misconfiguration scans (SARIF), OpenSSF Scorecard, `composer audit --locked`, `npm audit`, Dependency Review, and weekly Dependabot updates.
- **Verified Releases:** Release archives include SHA-256 checksums and GitHub Artifact Build Provenance attestations (`actions/attest-build-provenance`).
