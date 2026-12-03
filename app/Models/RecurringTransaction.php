<?php

namespace App\Models;

use App\Models\Concerns\BelongsToWorkspace;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/** Template transaksi rutin (kos, langganan, gaji) yang dicatat otomatis oleh perintah recurring:run. */
class RecurringTransaction extends Model
{
    use BelongsToWorkspace;

    public const FREQUENCIES = ['weekly' => 'Mingguan', 'monthly' => 'Bulanan'];

    public const WEEKDAYS = [1 => 'Senin', 2 => 'Selasa', 3 => 'Rabu', 4 => 'Kamis', 5 => 'Jumat', 6 => 'Sabtu', 7 => 'Minggu'];

    protected $attributes = ['active' => true, 'wallet' => 'Tunai'];

    protected $fillable = [
        'workspace_id', 'user_id', 'category_id', 'type', 'amount', 'wallet', 'note',
        'frequency', 'day', 'next_run_on', 'last_run_on', 'active',
    ];

    protected function casts(): array
    {
        return [
            'amount' => 'integer',
            'day' => 'integer',
            'next_run_on' => 'date',
            'last_run_on' => 'date',
            'active' => 'boolean',
        ];
    }

    protected function nextRunOn(): Attribute
    {
        return Attribute::make(set: fn ($v) => $v === null ? null : Carbon::parse($v)->toDateString());
    }

    protected function lastRunOn(): Attribute
    {
        return Attribute::make(set: fn ($v) => $v === null ? null : Carbon::parse($v)->toDateString());
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** Jadwal pertama yang jatuh pada atau setelah $from. */
    public function firstOccurrenceFrom(Carbon $from): Carbon
    {
        $from = $from->copy()->startOfDay();

        if ($this->frequency === 'weekly') {
            $diff = ($this->day - $from->dayOfWeekIso + 7) % 7;

            return $from->addDays($diff);
        }

        $candidate = $this->monthlyDate($from->year, $from->month);

        return $candidate->lt($from) ? $this->monthlyDate($from->copy()->addMonthNoOverflow()->year, $from->copy()->addMonthNoOverflow()->month) : $candidate;
    }

    /** Jadwal berikutnya setelah tanggal $date. */
    public function occurrenceAfter(Carbon $date): Carbon
    {
        if ($this->frequency === 'weekly') {
            return $date->copy()->startOfDay()->addWeek();
        }

        $next = $date->copy()->startOfMonth()->addMonthNoOverflow();

        return $this->monthlyDate($next->year, $next->month);
    }

    /** Tanggal 31 di bulan pendek jatuh di hari terakhir bulan itu. */
    private function monthlyDate(int $year, int $month): Carbon
    {
        $first = Carbon::create($year, $month, 1)->startOfDay();

        return $first->setDay(min($this->day, $first->daysInMonth));
    }

    public function scheduleLabel(): string
    {
        return $this->frequency === 'weekly'
            ? 'Setiap '.self::WEEKDAYS[$this->day]
            : 'Setiap tanggal '.$this->day;
    }
}
