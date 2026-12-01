<?php

namespace Dotdigitalgroup\Sms\Controller\CustomerAddress;

use Dotdigitalgroup\Email\Logger\Logger;
use Magento\Customer\Api\AddressRepositoryInterface;
use Magento\Customer\Model\Session as CustomerSession;
use Magento\Framework\App\Action\Context;
use Magento\Framework\App\Action\HttpPostActionInterface;
use Magento\Framework\App\RequestInterface;
use Magento\Framework\Controller\ResultInterface;
use Magento\Framework\Controller\ResultFactory;
use Magento\Framework\Exception\NoSuchEntityException;

class UpdateTelephoneNumber implements HttpPostActionInterface
{
    /**
     * @var AddressRepositoryInterface
     */
    private $addressRepository;

    /**
     * @var RequestInterface
     */
    private $request;

    /**
     * @var ResultFactory
     */
    private $resultFactory;

    /**
     * @var CustomerSession
     */
    private $customerSession;

    /**
     * @var Logger
     */
    private $logger;

    /**
     * UpdatePhoneNumber constructor.
     *
     * @param Context $context
     * @param AddressRepositoryInterface $addressRepository
     * @param ResultFactory $resultFactory
     * @param CustomerSession $customerSession
     * @param Logger $logger
     */
    public function __construct(
        Context $context,
        AddressRepositoryInterface $addressRepository,
        ResultFactory $resultFactory,
        CustomerSession $customerSession,
        Logger $logger
    ) {
        $this->addressRepository = $addressRepository;
        $this->request = $context->getRequest();
        $this->resultFactory = $resultFactory;
        $this->customerSession = $customerSession;
        $this->logger = $logger;
    }

    /**
     * Execute action.
     *
     * @return ResultInterface
     */
    public function execute()
    {
        if (!$this->customerSession->isLoggedIn()) {
            return $this->respond(401);
        }

        $addressId = (int) $this->request->getParam('addressId');
        $phoneNumber = trim((string) $this->request->getParam('phoneNumber'));

        if (!$addressId || $phoneNumber === '' || mb_strlen($phoneNumber) > 255) {
            return $this->respond(400);
        }

        try {
            $address = $this->addressRepository->getById($addressId);

            if ((int) $address->getCustomerId() !== (int) $this->customerSession->getCustomerId()) {
                return $this->respond(404);
            }

            $address->setTelephone($phoneNumber);
            $this->addressRepository->save($address);
        } catch (NoSuchEntityException $e) {
            return $this->respond(404);
        } catch (\Throwable $e) {
            $this->logger->error('Unable to update customer address telephone number.', ['exception' => $e]);
            return $this->respond(500);
        }

        return $this->respond(200);
    }

    /**
     * Build an empty response with the given status code.
     *
     * @param int $code
     * @return ResultInterface
     */
    private function respond(int $code)
    {
        return $this->resultFactory->create(ResultFactory::TYPE_RAW)
            ->setHttpResponseCode($code);
    }
}
