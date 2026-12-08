---
paths:
  - 'composer.json'
  - 'composer.lock'
  - 'packages/**'
---

# Packages and dependencies

The host and first-party packages target PHP ^8.4. Keep Composer constraints, lock metadata and READMEs aligned. Declare package runtime dependencies in the package manifest. The host owns development dependencies, Composer scripts and package test autoloading. Child manifests may use `autoload-dev` for their own factories.

## Vendra Transitive API Policy

- Treat a Vendra dependency intentionally exposed through the public API of a directly required Vendra platform package as part of the supported public contract of that package.
- Do not add a redundant direct Composer requirement solely because source code imports a type from that exposed dependency.
- Apply this only to Vendra platform packages listed under `require`; never extend it to `require-dev`, `suggest`, incidental implementation dependencies, or third-party packages. Removing or replacing an exposed dependency is a breaking change; keep `self.version` alignment across the Vendra package graph.

## Documentation

Keep each package README aligned with its public setup and usage. Its Boost guidelines own the package's architecture, constraints and contracts. Its Boost skill owns implementation and verification workflows. Describe optional integrations as optional and update affected sources together.
