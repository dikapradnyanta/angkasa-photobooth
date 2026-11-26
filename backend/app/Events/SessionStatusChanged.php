<?php

namespace App\Events;

use App\Models\Session;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

/**
 * Event: Status sesi berubah — AB-16.
 *
 * Di-dispatch setelah `Session::transitionTo()` berhasil dan model di-save.
 * Listener UpdateDailyStatOnStatusChange akan merekonstruksi ulang rollup
 * daily_stats untuk hari dan kiosk yang bersangkutan.
 */
class SessionStatusChanged
{
    use Dispatchable, SerializesModels;

    /**
     * @param  Session  $session  Sesi yang statusnya baru berubah (sudah di-save)
     * @param  string  $oldStatus  Status sebelum transisi
     * @param  string  $newStatus  Status setelah transisi
     */
    public function __construct(
        public readonly Session $session,
        public readonly string $oldStatus,
        public readonly string $newStatus,
    ) {}
}
