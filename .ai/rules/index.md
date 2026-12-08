# Project Rules Index

Before planning or editing, check every row for a glob matching the file's path and read every matching rule file. A file may match multiple rows.

| Applies to | Rule file |
| --- | --- |
| app/Actions/**, packages/*/src/Actions/** | .ai/rules/actions.md |
| app/**, packages/**, bootstrap/providers.php, config/** | .ai/rules/architecture.md |
| packages/*/src/Policies/**, packages/*/src/Enums/**, app/Policies/** | .ai/rules/authorization.md |
| app/Filament/**, packages/*/src/Filament/** | .ai/rules/filament.md |
| **/*.php | .ai/rules/general.md |
| app/Models/**, packages/*/src/Models/**, packages/*/src/Observers/**, **/database/migrations/** | .ai/rules/models.md |
| composer.json, composer.lock, packages/** | .ai/rules/packages.md |
| packages/*/src/Providers/**, app/Providers/** | .ai/rules/providers.md |
| **/database/seeders/** | .ai/rules/seeders.md |
| app/Settings/** | .ai/rules/settings.md |
| tests/**, packages/*/tests/**, phpunit.xml | .ai/rules/tests.md |
