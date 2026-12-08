---
paths:
  - '**/*.php'
---

# PHP conventions

Use comments for non-obvious intent. Keep type-only PHPDoc such as generics, array shapes, `@property`, `@use` and bare `@throws`. Use short full sentences when prose is needed. Run `vendor/bin/rector` after PHP edits and follow the configured transformations, including the dead-code and code-quality sets.
