export type AllocationType = 'fixed' | 'percent' | 'remainder';
export type TransactionType = 'expense' | 'income' | 'adjustment';
export type PaymentMethod = 'qris' | 'ewallet' | 'transfer' | 'cash';

export const PAYMENT_METHODS: { value: PaymentMethod; label: string }[] = [
    { value: 'qris', label: 'QRIS' },
    { value: 'ewallet', label: 'E-Wallet' },
    { value: 'transfer', label: 'Transfer' },
    { value: 'cash', label: 'Tunai' },
];

export const PAYMENT_METHOD_LABELS: Record<PaymentMethod, string> = {
    qris: 'QRIS',
    ewallet: 'E-Wallet',
    transfer: 'Transfer',
    cash: 'Tunai',
};

export const ALLOCATION_TYPE_LABELS: Record<AllocationType, string> = {
    fixed: 'Tetap',
    percent: 'Persen',
    remainder: 'Sisa',
};

export const TRANSACTION_TYPE_LABELS: Record<TransactionType, string> = {
    expense: 'Pengeluaran',
    income: 'Pemasukan',
    adjustment: 'Penyesuaian',
};

export type CategoryItem = {
    id: number;
    template_id: number;
    name: string;
    is_active: boolean;
};

export type AllocationTemplateItem = {
    id: number;
    name: string;
    type: AllocationType;
    value: number;
    is_bill: boolean;
    is_active: boolean;
    sort_order: number;
    categories: CategoryItem[];
};

export type ActiveTemplatePreview = {
    id: number;
    name: string;
    type: AllocationType;
    value: number;
    is_bill: boolean;
    sort_order: number;
};

export type PeriodBrief = {
    id: number;
    start_date: string;
    end_date?: string | null;
    salary: number;
    opening_balance?: number;
    is_active?: boolean;
};

export type PeriodListItem = {
    id: number;
    start_date: string;
    end_date: string | null;
    salary: number;
    opening_balance: number;
    is_active: boolean;
    total_expense: number;
};

export type AllocationSummary = {
    id: number;
    name: string;
    planned_amount: number;
    spent_amount: number;
    remaining_amount: number;
    is_overbudget: boolean;
    overbudget_amount: number;
    usage_basis_points: number;
    is_bill: boolean;
    is_bill_paid: boolean;
};

export type CategorySummary = {
    category_id: number | null;
    category_name: string;
    total_amount: number;
    transaction_count: number;
};

export type CategoryDelta = {
    category_id: number | null;
    category_name: string;
    current_amount: number;
    previous_amount: number;
    delta: number;
};

export type PeriodComparison = {
    has_previous: boolean;
    previous_total_expense: number | null;
    expense_delta: number | null;
    expense_delta_basis_points: number | null;
    category_deltas: CategoryDelta[];
};

export type PeriodTotals = {
    total_planned: number;
    total_expense: number;
    total_income: number;
    total_adjustment: number;
    total_remaining: number;
};

export type SummaryTransactionItem = {
    id: number;
    type: TransactionType;
    amount: number;
    allocation_id: number | null;
    category_id: number | null;
    category_name: string | null;
    note: string | null;
    occurred_on: string;
    is_bill_payment: boolean;
};

export type PeriodSummary = {
    allocations: AllocationSummary[];
    totals: PeriodTotals;
    categories: CategorySummary[];
    top_expenses: SummaryTransactionItem[];
    comparison: PeriodComparison;
};

export type QuickAddAllocation = {
    id: number;
    template_id: number;
    name: string;
    planned_amount?: number;
    is_bill?: boolean;
};

export type QuickAddCategory = {
    id: number;
    template_id: number;
    name: string;
};

export type QuickAddData = {
    allocations: QuickAddAllocation[];
    categories: QuickAddCategory[];
    lastPaymentMethod: PaymentMethod;
    defaultDate: string;
};

export type TransactionListItem = {
    id: number;
    type: TransactionType;
    amount: number;
    allocation_id: number | null;
    allocation_name: string | null;
    category_id: number | null;
    category_name: string | null;
    payment_method: PaymentMethod | null;
    occurred_on: string;
    note: string | null;
    is_bill_payment: boolean;
};

export type BalanceCheckItem = {
    id: number;
    actual_balance: number;
    expected_balance: number;
    difference: number;
    checked_at: string;
};
