<?php

// Office rules in ONE place. Change a value here and the whole system follows.
return [
    'office_start'       => '09:00', // official start time
    'late_after_minutes' => 15,      // check-in after 09:15 = "Late"
    'standard_hours'     => 8,       // hours more than this = overtime
    'half_day_hours'     => 4,       // worked less than this = "Half Day"
    'weekend_days'       => [0, 6],  // Carbon dayOfWeek: 0 = Sunday, 6 = Saturday
    'currency'           => 'Rs.',
];
