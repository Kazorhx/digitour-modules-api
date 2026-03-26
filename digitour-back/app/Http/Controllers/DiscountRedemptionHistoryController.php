<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreDiscountRedemptionHistoryRequest;
use App\Http\Requests\UpdateDiscountRedemptionHistoryRequest;
use App\Models\DiscountRedemptionHistory;

class DiscountRedemptionHistoryController extends BaseApiController
{
    public function index()
    {
        return $this->success([], 'DiscountRedemptionHistory list retrieved successfully.');
    }

    public function store(StoreDiscountRedemptionHistoryRequest $request)
    {
        return $this->success(null, 'DiscountRedemptionHistory created successfully.', 201);
    }

    public function show(DiscountRedemptionHistory $discountRedemptionHistory)
    {
        return $this->success($discountRedemptionHistory, 'DiscountRedemptionHistory retrieved successfully.');
    }

    public function update(UpdateDiscountRedemptionHistoryRequest $request, DiscountRedemptionHistory $discountRedemptionHistory)
    {
        return $this->success($discountRedemptionHistory, 'DiscountRedemptionHistory updated successfully.');
    }

    public function destroy(DiscountRedemptionHistory $discountRedemptionHistory)
    {
        return $this->success(null, 'DiscountRedemptionHistory deleted successfully.');
    }
}
