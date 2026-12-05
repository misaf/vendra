<?php

declare(strict_types=1);

namespace Misaf\VendraSupport\Filament\Tables\Columns;

use Filament\Facades\Filament;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Gate;

final class IsActiveToggleColumn extends BooleanToggleColumn
{
    public static function getDefaultName(): string
    {
        return 'active';
    }

    /**
     * Disable the toggle unless the user may update the record.
     *
     * Filament does not consult the policy for inline updates on its own.
     */
    public function isDisabled(): bool
    {
        return parent::isDisabled() || ! $this->canUpdateRecord();
    }

    protected function setUp(): void
    {
        parent::setUp();

        $this
            ->label(__('vendra-support::attributes.active'));
    }

    private function canUpdateRecord(): bool
    {
        $record = $this->getRecord();

        if (! $record instanceof Model) {
            return true;
        }

        $policy = Gate::getPolicyFor($record);

        if (! is_object($policy) || ! method_exists($policy, 'update')) {
            return true;
        }

        return Gate::forUser(Filament::getCurrentOrDefaultPanel()?->auth()->user())->allows('update', $record);
    }
}
