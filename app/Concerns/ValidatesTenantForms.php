<?php

namespace App\Concerns;

use App\Services\CompanyContextService;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Dimensions;
use Illuminate\Validation\Rules\Exists;
use Illuminate\Validation\Rules\File as FileRule;
use Illuminate\Validation\Rules\Unique;

trait ValidatesTenantForms
{
    protected function isUpdating(?int $recordId): bool
    {
        return $recordId !== null && $recordId > 0;
    }

    protected function requiredOnCreate(?int $recordId): string
    {
        return $this->isUpdating($recordId) ? 'nullable' : 'required';
    }

    protected function uniqueRule(string $table, string $column, ?int $ignoreId = null): Unique
    {
        $rule = Rule::unique($table, $column);

        return $this->isUpdating($ignoreId) ? $rule->ignore($ignoreId) : $rule;
    }

    /**
     * Resolve the company ID used to scope tenant-aware validation rules.
     */
    protected function resolveValidationCompanyId(?int $companyId = null): int
    {
        if ($companyId !== null && $companyId > 0) {
            return $companyId;
        }

        return app(CompanyContextService::class)->requireCompanyId();
    }

    /**
     * Build a company-scoped unique rule constrained to the active or given company.
     *
     * @param  null|Closure(QueryBuilder): void  $scope
     */
    protected function companyUniqueRule(
        string $table,
        string $column,
        ?int $ignoreId = null,
        ?int $companyId = null,
        ?Closure $scope = null,
    ): Unique {
        $resolvedCompanyId = $this->resolveValidationCompanyId($companyId);

        $rule = $this->uniqueRule($table, $column, $ignoreId)
            ->where('company_id', $resolvedCompanyId);

        if ($scope !== null) {
            $rule->using($scope);
        }

        return $rule;
    }

    protected function existsRule(string $table, string $column = 'id'): Exists
    {
        return Rule::exists($table, $column);
    }

    /**
     * Build a company-scoped exists rule constrained to the active or given company.
     *
     * @param  null|Closure(QueryBuilder): void  $scope
     */
    protected function companyExistsRule(
        string $table,
        string $column = 'id',
        ?int $companyId = null,
        ?Closure $scope = null,
    ): Exists {
        $resolvedCompanyId = $this->resolveValidationCompanyId($companyId);

        $rule = $this->existsRule($table, $column)
            ->where('company_id', $resolvedCompanyId);

        if ($scope !== null) {
            $rule->using($scope);
        }

        return $rule;
    }

    /**
     * Build validation rules for a company-owned foreign key reference.
     *
     * @param  null|Closure(QueryBuilder): void  $scope
     * @return list<ValidationRule|Exists|string>
     */
    protected function companyRelatedRecordRules(
        string $table,
        bool $required = true,
        string $column = 'id',
        ?int $companyId = null,
        ?Closure $scope = null,
    ): array {
        return [
            $required ? 'required' : 'nullable',
            'integer',
            'min:1',
            $this->companyExistsRule($table, $column, $companyId, $scope),
        ];
    }

    /**
     * Build validation rules ensuring a child reference belongs to both the active company and parent record.
     *
     * @return list<ValidationRule|Exists|string>
     */
    protected function companyChildRecordRules(
        string $table,
        string $parentColumn,
        ?int $parentId,
        bool $required = true,
        string $column = 'id',
        ?int $companyId = null,
    ): array {
        return $this->companyRelatedRecordRules(
            table: $table,
            required: $required,
            column: $column,
            companyId: $companyId,
            scope: static function (QueryBuilder $query) use ($parentColumn, $parentId): void {
                if ($parentId === null || $parentId <= 0) {
                    $query->whereRaw('1 = 0');

                    return;
                }

                $query->where($parentColumn, $parentId);
            },
        );
    }

    /**
     * Build validation rules ensuring a selected user holds an active membership in the active or given company.
     *
     * @return list<ValidationRule|Exists|string>
     */
    protected function companyMemberUserRules(
        bool $required = true,
        ?int $companyId = null,
    ): array {
        $resolvedCompanyId = $this->resolveValidationCompanyId($companyId);

        $rule = $this->existsRule('company_memberships', 'user_id')
            ->where('company_id', $resolvedCompanyId)
            ->where('status', 'active')
            ->using(static function (QueryBuilder $query): void {
                $query->whereExists(static function (QueryBuilder $subQuery): void {
                    $subQuery->selectRaw('1')
                        ->from('users')
                        ->whereColumn('users.id', 'company_memberships.user_id')
                        ->where('users.status', 'active');
                });
            });

        return [
            $required ? 'required' : 'nullable',
            'integer',
            'min:1',
            $rule,
        ];
    }

    /**
     * Merge shared rules with create-only or update-only rules based on editing record ID.
     *
     * @param  array<string, mixed>  $shared
     * @param  array<string, mixed>  $createOnly
     * @param  array<string, mixed>  $updateOnly
     * @return array<string, mixed>
     */
    protected function mergeModeRules(?int $recordId, array $shared, array $createOnly = [], array $updateOnly = []): array
    {
        return array_merge(
            $shared,
            $this->isUpdating($recordId) ? $updateOnly : $createOnly,
        );
    }

    /**
     * Prepare a Livewire modal/form for create vs. update mode by clearing stale validation errors
     * and resetting form fields when entering create mode.
     *
     * @param  list<string>  $fieldsToReset
     */
    protected function beginFormValidation(?int $recordId = null, array $fieldsToReset = []): bool
    {
        $this->resetValidation();

        $updating = $this->isUpdating($recordId);

        if (! $updating && $fieldsToReset !== []) {
            $this->reset($fieldsToReset);
        }

        return $updating;
    }

    /**
     * Reset form fields and validation errors cleanly after a successful create/update submission.
     *
     * @param  list<string>  $fieldsToReset
     */
    protected function finishFormValidation(array $fieldsToReset = []): void
    {
        if ($fieldsToReset !== []) {
            $this->reset($fieldsToReset);
        }

        $this->resetValidation();
    }

    /**
     * @return list<string>
     */
    protected function shortTextRules(bool $required = true, int $max = 255): array
    {
        return [
            $required ? 'required' : 'nullable',
            'string',
            "max:{$max}",
        ];
    }

    /**
     * @return list<string>
     */
    protected function codeIdentifierRules(bool $required = true, int $max = 50): array
    {
        return [
            $required ? 'required' : 'nullable',
            'string',
            "max:{$max}",
            'regex:/^[A-Za-z0-9_-]+$/',
        ];
    }

    /**
     * @return list<string>
     */
    protected function emailFieldRules(bool $required = false, int $max = 255): array
    {
        return [
            $required ? 'required' : 'nullable',
            'string',
            'email',
            "max:{$max}",
        ];
    }

    /**
     * @return list<string>
     */
    protected function phoneFieldRules(bool $required = false, int $max = 30): array
    {
        return [
            $required ? 'required' : 'nullable',
            'string',
            "max:{$max}",
            'regex:/^[0-9+\-\s()]+$/',
        ];
    }

    /**
     * @return list<string>
     */
    protected function notesRules(bool $required = false, int $max = 5000): array
    {
        return [
            $required ? 'required' : 'nullable',
            'string',
            "max:{$max}",
        ];
    }

    /**
     * @return list<string>
     */
    protected function moneyRules(bool $required = true, float $min = 0, ?float $max = null): array
    {
        $rules = [
            $required ? 'required' : 'nullable',
            'numeric',
            "min:{$min}",
        ];

        if ($max !== null) {
            $rules[] = "max:{$max}";
        }

        return $rules;
    }

    /**
     * @return list<string>
     */
    protected function quantityRules(bool $required = true, float $min = 0.001): array
    {
        return [
            $required ? 'required' : 'nullable',
            'numeric',
            "min:{$min}",
        ];
    }

    /**
     * @return list<string>
     */
    protected function percentageRules(bool $required = false): array
    {
        return [
            $required ? 'required' : 'nullable',
            'numeric',
            'min:0',
            'max:100',
        ];
    }

    /**
     * @param  list<string>  $allowedStatuses
     * @return list<ValidationRule|string>
     */
    protected function statusRules(array $allowedStatuses, bool $required = true): array
    {
        return [
            $required ? 'required' : 'nullable',
            Rule::in($allowedStatuses),
        ];
    }

    /**
     * Build safe validation rules for raster image uploads (SVG disabled by default).
     *
     * @param  list<string>  $allowedTypes
     * @return list<ValidationRule|FileRule|string>
     */
    protected function imageFileRules(
        bool $required = false,
        int $maxKilobytes = 5120,
        array $allowedTypes = ['jpg', 'jpeg', 'png', 'webp'],
        ?Dimensions $dimensions = null,
    ): array {
        $rule = FileRule::image()
            ->types($allowedTypes)
            ->extensions($allowedTypes)
            ->max($maxKilobytes);

        if ($dimensions !== null) {
            $rule->dimensions($dimensions);
        }

        return [
            $required ? 'required' : 'nullable',
            $rule,
        ];
    }

    /**
     * Build safe validation rules for business document, receipt, or attachment uploads.
     *
     * @param  list<string>  $allowedTypes
     * @return list<ValidationRule|FileRule|string>
     */
    protected function documentFileRules(
        bool $required = false,
        int $maxKilobytes = 10240,
        array $allowedTypes = ['pdf', 'jpg', 'jpeg', 'png', 'webp'],
    ): array {
        return [
            $required ? 'required' : 'nullable',
            FileRule::types($allowedTypes)
                ->extensions($allowedTypes)
                ->max($maxKilobytes),
        ];
    }

    /**
     * Build container array validation rules for multi-file uploads.
     *
     * @return list<string>
     */
    protected function multipleFilesRules(bool $required = false, int $maxFiles = 5): array
    {
        return [
            $required ? 'required' : 'nullable',
            'array',
            "max:{$maxFiles}",
        ];
    }

    /**
     * Shared user-friendly validation messages for all tenant Livewire forms.
     *
     * @return array<string, mixed>
     */
    protected function baseValidationMessages(): array
    {
        return [
            'required' => 'The :attribute field is required.',
            'email' => 'Please enter a valid :attribute address.',
            'numeric' => 'The :attribute field must be a valid number.',
            'in' => 'The selected :attribute is invalid.',
            'unique' => 'This :attribute is already in use.',
            'exists' => 'The selected :attribute could not be found in this workspace.',
            'file' => 'The :attribute must be a valid uploaded file.',
            'image' => 'The :attribute must be a valid image file.',
            'mimes' => 'The :attribute file format is not supported.',
            'mimetypes' => 'The :attribute file type is not supported.',
            'extensions' => 'The :attribute file extension is not supported.',
            'max' => [
                'file' => 'The :attribute must not be larger than :max kilobytes.',
                'array' => 'You may upload at most :max items for :attribute.',
            ],
            'phone.regex' => 'Please enter a valid :attribute number using digits, spaces, +, -, or parentheses.',
            'slug.regex' => 'The :attribute may only contain letters, numbers, hyphens, and underscores.',
            'asset_code.regex' => 'The :attribute may only contain letters, numbers, hyphens, and underscores.',
            'sku.regex' => 'The :attribute may only contain letters, numbers, hyphens, and underscores.',
        ];
    }

    /**
     * Shared human-readable field attribute labels.
     *
     * @return array<string, string>
     */
    protected function baseValidationAttributes(): array
    {
        return [
            'name' => 'name',
            'email' => 'email',
            'phone' => 'phone',
            'slug' => 'slug',
            'status' => 'status',
            'notes' => 'notes',
            'customer_id' => 'customer',
            'service_location_id' => 'service location',
            'service_id' => 'service',
            'asset_id' => 'asset',
            'asset_code' => 'asset code',
            'sku' => 'SKU',
            'quotation_number' => 'quotation number',
            'invoice_number' => 'invoice number',
            'po_number' => 'purchase order number',
            'receiving_number' => 'receiving number',
            'work_order_id' => 'work order',
            'quotation_id' => 'quotation',
            'invoice_id' => 'invoice',
            'vendor_id' => 'vendor',
            'purchase_order_id' => 'purchase order',
            'vendor_invoice_id' => 'vendor invoice',
            'inventory_item_id' => 'inventory item',
            'technician_user_id' => 'technician',
            'received_by_user_id' => 'receiver',
            'submitted_by_user_id' => 'submitter',
            'unit_price' => 'unit price',
            'unit_cost' => 'unit cost',
            'tax_rate' => 'tax rate',
            'discount_amount' => 'discount amount',
            'file' => 'file',
            'image' => 'image',
            'logo' => 'company logo',
            'photo' => 'photo',
            'photos' => 'photos',
            'photos.*' => 'photo',
            'attachment' => 'attachment',
            'attachments' => 'attachments',
            'attachments.*' => 'attachment',
            'document' => 'document',
            'receipt' => 'receipt',
            'selectedRoles.*' => 'role',
        ];
    }

    /**
     * Hook used automatically by Livewire's ValidatesRequests::validate().
     *
     * @return array<string, mixed>
     */
    protected function messages(): array
    {
        return $this->baseValidationMessages();
    }

    /**
     * Hook used automatically by Livewire's ValidatesRequests::validate().
     *
     * @return array<string, string>
     */
    protected function validationAttributes(): array
    {
        return $this->baseValidationAttributes();
    }
}
