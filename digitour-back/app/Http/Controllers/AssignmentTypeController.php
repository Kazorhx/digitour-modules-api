<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreAssignmentTypeRequest;
use App\Http\Requests\UpdateAssignmentTypeRequest;
use App\Models\AssignmentType;

class AssignmentTypeController extends BaseApiController
{
    public function index()
    {
        return $this->success([], 'AssignmentType list retrieved successfully.');
    }

    public function store(StoreAssignmentTypeRequest $request)
    {
        return $this->success(null, 'AssignmentType created successfully.', 201);
    }

    public function show(AssignmentType $assignmentType)
    {
        return $this->success($assignmentType, 'AssignmentType retrieved successfully.');
    }

    public function update(UpdateAssignmentTypeRequest $request, AssignmentType $assignmentType)
    {
        return $this->success($assignmentType, 'AssignmentType updated successfully.');
    }

    public function destroy(AssignmentType $assignmentType)
    {
        return $this->success(null, 'AssignmentType deleted successfully.');
    }
}
