<?php

namespace App\Http\Controllers;

use App\Support\DTO\ServiceResponseDTO;
use App\Traits\ApiResponse;

class BaseApiController extends Controller
{
    use ApiResponse;

    protected function respondService(ServiceResponseDTO $response)
    {
        if ($response->success) {
            return $this->success(
                $response->data,
                $response->message,
                $response->code
            );
        }

        return $this->error(
            $response->message,
            $response->code
        );
    }
}
