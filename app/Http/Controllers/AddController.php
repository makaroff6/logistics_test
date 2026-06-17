<?php

namespace App\Http\Controllers;

use App\Http\Requests\ReceiveMessageRequest;
use App\Jobs\AddMessageJob;

class AddController
{
    public function add(ReceiveMessageRequest $request)
    {
        AddMessageJob::dispatch($request->getDTO())->onQueue('receive');
    }
}
