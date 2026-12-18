<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\Pivot;

/**
 * A row of `hotel_owner`: grants a user the owner panel for one hotel. A
 * pivot model so that attach and detach fire model events, which
 * PanelAuditObserver logs.
 */
class HotelOwner extends Pivot
{
    protected $table = 'hotel_owner';

    public $incrementing = true;
}
