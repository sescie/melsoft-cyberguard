<?php

use Illuminate\Support\Facades\Schedule;

// Clean up old resolved alerts (older than 30 days)
Schedule::command('model:prune')->daily();
