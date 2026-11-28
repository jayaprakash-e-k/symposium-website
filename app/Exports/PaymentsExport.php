<?php

namespace App\Exports;

use App\Models\Payment;
use App\Support\Money;
use Illuminate\Database\Eloquent\Builder;
use Maatwebsite\Excel\Concerns\FromQuery;

class PaymentsExport extends SpreadsheetExport implements FromQuery
{
    /**
     * @param  Builder<Payment>  $query
     */
    public function __construct(private Builder $query) {}

    public function query(): Builder
    {
        return $this->query->with('participant.user');
    }

    /**
     * @return list<string>
     */
    public function headings(): array
    {
        return ['Payment', 'ID', 'Participant', 'Purpose', 'Amount ('.Money::currency().')', 'Method', 'Status', 'Order ID', 'Payment ID', 'Reference', 'Paid at'];
    }

    /**
     * @param  Payment  $record
     * @return array<int, mixed>
     */
    protected function row(mixed $record): array
    {
        return [
            $record->getKey(), $record->participant->code, $record->participant->user->name, $record->purpose, $record->amount,
            $record->method, $record->status, $record->gateway_order_id, $record->gateway_payment_id, $record->reference, $record->paid_at,
        ];
    }

    protected function moneyColumns(): array
    {
        return [4];
    }

    protected function dateColumns(): array
    {
        return [10];
    }
}
