<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreRegistrationRequest;
use App\Http\Requests\UpdateRegistrationRequest;
use App\Models\Registration;

class RegistrationController extends BaseApiController
{
    public function index()
    {
        return $this->success([], 'Registration list retrieved successfully.');
    }

    public function store(StoreRegistrationRequest $request)
    {
        return $this->success(null, 'Registration created successfully.', 201);
    }

    public function show(Registration $registration)
    {
        return $this->success($registration, 'Registration retrieved successfully.');
    }

    public function update(UpdateRegistrationRequest $request, Registration $registration)
    {
        return $this->success($registration, 'Registration updated successfully.');
    }

    public function destroy(Registration $registration)
    {
        return $this->success(null, 'Registration deleted successfully.');
    }
}
