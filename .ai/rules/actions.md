---
paths:
  - 'app/Actions/**'
  - 'packages/*/src/Actions/**'
---

# Actions

Use a final `<Verb><Noun>Action` with one public `execute()` method and promoted dependencies. Keep Filament, notifications and caller-specific input handling at the entry point. Callers validate and normalize inputs. Application-specific validation that belongs to the operation can use `Validator::make` inside the host action. Models still enforce their canonical storage formats.

Use actions for operations that decide or change state. For a read, use the model or contract directly. Keep invariants that depend on locked state in the action and enforce uniqueness in the database. Wrap multi-write operations in a transaction and lock rows before reading values that the operation writes back. Use Spatie's `QueueableAction` concern when the action also runs on the queue.
