<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreChargeRequest;
use App\Http\Resources\ChargeResource;
use App\Models\Charge;

class ChargeController extends Controller
{
    public function store(StoreChargeRequest $request): ChargeResource
    {
        return new ChargeResource(Charge::create($request->validated()));
    }

    public function show(Charge $charge): ChargeResource
    {
        return new ChargeResource($charge);
    }
}
