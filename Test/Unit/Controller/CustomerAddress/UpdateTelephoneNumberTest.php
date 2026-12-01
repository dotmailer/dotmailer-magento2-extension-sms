<?php

namespace Dotdigitalgroup\Sms\Test\Unit\Controller\CustomerAddress;

use Dotdigitalgroup\Email\Logger\Logger;
use Dotdigitalgroup\Sms\Controller\CustomerAddress\UpdateTelephoneNumber;
use Magento\Customer\Api\AddressRepositoryInterface;
use Magento\Customer\Api\Data\AddressInterface;
use Magento\Customer\Model\Session as CustomerSession;
use Magento\Framework\App\Action\Context;
use Magento\Framework\App\RequestInterface;
use Magento\Framework\Controller\Result\Raw;
use Magento\Framework\Controller\ResultFactory;
use Magento\Framework\Exception\NoSuchEntityException;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;

class UpdateTelephoneNumberTest extends TestCase
{
    /**
     * @var AddressRepositoryInterface|MockObject
     */
    private $addressRepository;

    /**
     * @var CustomerSession|MockObject
     */
    private $customerSession;

    /**
     * @var RequestInterface|MockObject
     */
    private $request;

    /**
     * @var Raw|MockObject
     */
    private $result;

    /**
     * @var UpdateTelephoneNumber
     */
    private $controller;

    protected function setUp(): void
    {
        $this->addressRepository = $this->createMock(AddressRepositoryInterface::class);
        $this->customerSession = $this->createMock(CustomerSession::class);
        $this->request = $this->createMock(RequestInterface::class);
        $this->result = $this->createMock(Raw::class);

        $context = $this->createMock(Context::class);
        $context->method('getRequest')->willReturn($this->request);

        $resultFactory = $this->createMock(ResultFactory::class);
        $resultFactory->method('create')->with(ResultFactory::TYPE_RAW)->willReturn($this->result);

        $this->controller = new UpdateTelephoneNumber(
            $context,
            $this->addressRepository,
            $resultFactory,
            $this->customerSession,
            $this->createMock(Logger::class)
        );
    }

    public function testGuestIsRejected(): void
    {
        $this->customerSession->method('isLoggedIn')->willReturn(false);
        $this->addressRepository->expects($this->never())->method('getById');
        $this->addressRepository->expects($this->never())->method('save');
        $this->result->expects($this->once())->method('setHttpResponseCode')->with(401);

        $this->controller->execute();
    }

    public function testAddressOwnedByAnotherCustomerIsNotUpdated(): void
    {
        $this->loggedInAs(1);
        $this->requestParams(10, '07123456789');
        $address = $this->createMock(AddressInterface::class);
        $address->method('getCustomerId')->willReturn('2');
        $this->addressRepository->method('getById')->with(10)->willReturn($address);
        $address->expects($this->never())->method('setTelephone');
        $this->addressRepository->expects($this->never())->method('save');
        $this->result->expects($this->once())->method('setHttpResponseCode')->with(404);

        $this->controller->execute();
    }

    public function testMissingAddressReturnsNotFound(): void
    {
        $this->loggedInAs(1);
        $this->requestParams(10, '07123456789');
        $this->addressRepository->method('getById')->willThrowException(new NoSuchEntityException());
        $this->result->expects($this->once())->method('setHttpResponseCode')->with(404);

        $this->controller->execute();
    }

    public function testOwnerCanUpdateTelephone(): void
    {
        $this->loggedInAs(1);
        $this->requestParams(10, '07123456789');
        $address = $this->createMock(AddressInterface::class);
        $address->method('getCustomerId')->willReturn('1');
        $this->addressRepository->method('getById')->with(10)->willReturn($address);
        $address->expects($this->once())->method('setTelephone')->with('07123456789');
        $this->addressRepository->expects($this->once())->method('save')->with($address);
        $this->result->expects($this->once())->method('setHttpResponseCode')->with(200);

        $this->controller->execute();
    }

    public function testEmptyTelephoneIsRejected(): void
    {
        $this->loggedInAs(1);
        $this->requestParams(10, '  ');
        $this->addressRepository->expects($this->never())->method('save');
        $this->result->expects($this->once())->method('setHttpResponseCode')->with(400);

        $this->controller->execute();
    }

    private function loggedInAs(int $customerId): void
    {
        $this->customerSession->method('isLoggedIn')->willReturn(true);
        $this->customerSession->method('getCustomerId')->willReturn($customerId);
    }

    private function requestParams(int $addressId, string $phone): void
    {
        $this->request->method('getParam')->willReturnMap([
            ['addressId', null, (string) $addressId],
            ['phoneNumber', null, $phone],
        ]);
    }
}
