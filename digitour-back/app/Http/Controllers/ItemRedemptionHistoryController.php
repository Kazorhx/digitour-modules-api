<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreItemRedemptionHistoryRequest;
use App\Http\Requests\UpdateItemRedemptionHistoryRequest;
use App\Models\ItemRedemptionHistory;

class ItemRedemptionHistoryController extends BaseApiController
{
    public function index()
    {
        return $this->success([], 'ItemRedemptionHistory list retrieved successfully.');
    }

    public function store(StoreItemRedemptionHistoryRequest $request)
    {
        return $this->success(null, 'ItemRedemptionHistory created successfully.', 201);
    }

    public function show(ItemRedemptionHistory $itemRedemptionHistory)
    {
        return $this->success($itemRedemptionHistory, 'ItemRedemptionHistory retrieved successfully.');
    }

    public function update(UpdateItemRedemptionHistoryRequest $request, ItemRedemptionHistory $itemRedemptionHistory)
    {
        return $this->success($itemRedemptionHistory, 'ItemRedemptionHistory updated successfully.');
    }

    public function destroy(ItemRedemptionHistory $itemRedemptionHistory)
    {
        return $this->success(null, 'ItemRedemptionHistory deleted successfully.');
    }
}
