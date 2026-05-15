<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreStatusRequest;
use App\Http\Requests\UpdateStatusRequest;
use App\Models\Status;

class StatusController extends BaseApiController
{
    public function index()
    {
        $statuses = Status::query()
            ->select('id', 'name')
            ->where('softdeleted', false)
            ->orderBy('id', 'asc')
            ->get();

        return $this->success(
            $statuses,
            'Estados cargados exitosamente.'
        );
    }

    public function store(StoreStatusRequest $request)
    {
        return $this->success(null, 'Status created successfully.', 201);
    }

    public function show(Status $status)
    {
        return $this->success($status, 'Status retrieved successfully.');
    }

    public function update(UpdateStatusRequest $request, Status $status)
    {
        return $this->success($status, 'Status updated successfully.');
    }

    public function destroy(Status $status)
    {
        return $this->success(null, 'Status deleted successfully.');
    }
}
