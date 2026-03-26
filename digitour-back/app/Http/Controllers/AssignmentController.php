<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreAssignmentRequest;
use App\Http\Requests\UpdateAssignmentRequest;
use App\Models\Assignment;

class AssignmentController extends BaseApiController
{
    public function index()
    {
        return $this->success([], 'Assignment list retrieved successfully.');
    }

    public function store(StoreAssignmentRequest $request)
    {
        return $this->success(null, 'Assignment created successfully.', 201);
    }

    public function show(Assignment $assignment)
    {
        return $this->success($assignment, 'Assignment retrieved successfully.');
    }

    public function update(UpdateAssignmentRequest $request, Assignment $assignment)
    {
        return $this->success($assignment, 'Assignment updated successfully.');
    }

    public function destroy(Assignment $assignment)
    {
        return $this->success(null, 'Assignment deleted successfully.');
    }
}
