<?php

namespace App\Modules\Accounting\Models;

use App\Traits\HasTenantScope;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class ExpenseCategory extends Model
{
    use HasFactory, HasTenantScope, SoftDeletes;

    protected $fillable = [
        'tenant_id',
        'name',
        'description',
        'ledger_account_id',
        'account_group_id',
        'balance_sheet_type',
        'sort_order',
        'is_active',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'sort_order' => 'integer',
        'ledger_account_id' => 'integer',
        'account_group_id' => 'integer',
    ];

    public function ledgerAccount(): BelongsTo
    {
        return $this->belongsTo(LedgerAccount::class, 'ledger_account_id');
    }

    public function accountGroup(): BelongsTo
    {
        return $this->belongsTo(AccountGroup::class, 'account_group_id');
    }

    /**
     * Get expenses for this category.
     * Note: Expenses store category as a string (name), not a foreign key
     */
    public function getExpensesAttribute()
    {
        return Expense::where('category', $this->name)->get();
    }

    /**
     * Get expenses count for this category.
     */
    public function expensesCount()
    {
        return Expense::where('category', $this->name)->count();
    }

    /**
     * Scope for active categories.
     */
    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }
}
