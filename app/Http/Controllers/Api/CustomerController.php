<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\ERP\ListCustomersRequest;
use App\Http\Resources\CustomerResource;
use App\Models\Customer;
use App\Services\CustomerService;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Gate;

class CustomerController extends Controller
{
    public function __construct(
        private readonly CustomerService $customerService
    ) {}

    public function index(ListCustomersRequest $request): AnonymousResourceCollection
    {
        $customers = $this->customerService->paginate(
            $request->validated(),
            $request->user()
        );

        return CustomerResource::collection($customers);
    }

    public function show(Customer $customer): CustomerResource
    {
        Gate::authorize('view', $customer);

        return new CustomerResource(
            $this->customerService->loadDetails($customer)
        );
    }
}