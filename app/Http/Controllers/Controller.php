<?php

namespace App\Http\Controllers;

use Illuminate\Foundation\Auth\Access\AuthorizesRequests;

abstract class Controller
{
    use AuthorizesRequests; // since laravel 11 the base controller is empty, without this every $this->authorize() is a 500
}
