<?php

declare(strict_types=1);

namespace OxidNova\Domain\User\Api\V1;

use OxidNova\Domain\User\Users;
use OxidNova\KernelContracts\Api\ApiOperation;
use OxidNova\KernelContracts\Api\ApiRequest;
use OxidNova\KernelContracts\Api\ApiResult;

/**
 * GET /v1/customers/{customerId} of the public contract (operation "getCustomer").
 */
final readonly class GetCustomer implements ApiOperation
{
    public function __construct(private Users $users)
    {
    }

    public function handle(ApiRequest $request): ApiResult
    {
        $user = $this->users->find($request->path('customerId'));

        return $user === null ? ApiResult::notFound() : ApiResult::found(CustomerView::from($user));
    }
}
