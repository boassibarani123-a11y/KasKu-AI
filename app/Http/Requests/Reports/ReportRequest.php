<?php

namespace App\Http\Requests\Reports;

use App\Models\Transaction;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Carbon;

class ReportRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('viewAny', Transaction::class);
    }

    public function rules(): array
    {
        return [
            'month' => ['nullable', 'date_format:Y-m', 'after_or_equal:2000-01'],
            'from' => ['nullable', 'date', 'required_with:to'],
            'to' => ['nullable', 'date', 'required_with:from', 'after_or_equal:from'],
        ];
    }

    public function month(): Carbon
    {
        $month = $this->validated('month');

        return $month ? Carbon::createFromFormat('!Y-m', $month) : now()->startOfMonth();
    }

    /** @return array{0: Carbon, 1: Carbon} */
    public function range(): array
    {
        if ($this->validated('from')) {
            $from = Carbon::parse($this->validated('from'))->startOfDay();
            $to = Carbon::parse($this->validated('to'))->endOfDay();
            if ($from->diffInDays($to) > 366) {
                $from = $to->copy()->subDays(366)->startOfDay();
            }

            return [$from, $to];
        }

        $month = $this->month();

        return [$month->copy()->startOfMonth(), $month->copy()->endOfMonth()];
    }
}
