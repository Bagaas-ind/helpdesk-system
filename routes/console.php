<?php

use App\Jobs\PruneStaleRecords;
use Illuminate\Support\Facades\Schedule;

Schedule::job(new PruneStaleRecords)->daily();
