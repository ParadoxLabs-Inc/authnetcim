<?php
/**
 * Copyright © 2015-present ParadoxLabs, Inc.
 *
 * Licensed under the Apache License, Version 2.0 (the "License");
 * you may not use this file except in compliance with the License.
 * You may obtain a copy of the License at
 *
 *   http://www.apache.org/licenses/LICENSE-2.0
 *
 * Unless required by applicable law or agreed to in writing, software
 * distributed under the License is distributed on an "AS IS" BASIS,
 * WITHOUT WARRANTIES OR CONDITIONS OF ANY KIND, either express or implied.
 * See the License for the specific language governing permissions and
 * limitations under the License.
 *
 * Need help? Try our knowledgebase and support system:
 *
 * @link https://support.paradoxlabs.com
 */

declare(strict_types=1);

namespace ParadoxLabs\Authnetcim\Test\Unit\Block\Info;

use Magento\Framework\App\Area;
use Magento\Framework\App\State;
use Magento\Framework\Exception\LocalizedException;
use Magento\Framework\View\Element\Template\Context;
use Magento\Payment\Gateway\ConfigInterface;
use Magento\Sales\Model\Order\Payment;
use ParadoxLabs\Authnetcim\Block\Info\Wallet;
use ParadoxLabs\Authnetcim\Model\Wallet\PaymentResponseHandler;
use ParadoxLabs\TokenBase\Model\Gateway\Response;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;

class WalletTest extends TestCase
{
    private const CONFIG = [
        'paymentInfoKeys' => 'wallet_type,card_display,avs_result_code,auth_code,transaction_id',
        'privateInfoKeys' => 'avs_result_code,auth_code,transaction_id',
    ];

    /**
     * @return void
     */
    public function testAdminSeesTransactionDetailsAfterAuthorization(): void
    {
        $info = $this->getBlock($this->getAuthorizedPayment(), Area::AREA_ADMINHTML)->getSpecificInformation();

        $this->assertSame(
            [
                'Wallet' => 'Google Pay',
                'Card' => 'Test Card Visa••••1111',
                'AVS Response' => 'Y',
                'Authorization Code' => 'ABC123',
                'Transaction ID' => '60012345',
            ],
            $info
        );
    }

    /**
     * @return void
     */
    public function testFrontendSeesOnlyWalletAndCard(): void
    {
        $info = $this->getBlock($this->getAuthorizedPayment(), Area::AREA_FRONTEND)->getSpecificInformation();

        $this->assertSame(
            [
                'Wallet' => 'Google Pay',
                'Card' => 'Test Card Visa••••1111',
            ],
            $info
        );
    }

    /**
     * @return void
     */
    public function testExplicitSecureModeHidesDetailsInAdmin(): void
    {
        $block = $this->getBlock($this->getAuthorizedPayment(), Area::AREA_ADMINHTML);
        $block->setIsSecureMode(true);

        $this->assertSame(['Wallet', 'Card'], array_keys($block->getSpecificInformation()));
    }

    /**
     * @return void
     */
    public function testUnavailableAreaFallsBackToSecureMode(): void
    {
        $block = $this->getBlock(
            $this->getAuthorizedPayment(),
            Area::AREA_ADMINHTML,
            true
        );

        $this->assertSame(['Wallet', 'Card'], array_keys($block->getSpecificInformation()));
    }

    /**
     * @return Payment
     */
    private function getAuthorizedPayment(): Payment
    {
        $payment = $this->getMockBuilder(Payment::class)
            ->disableOriginalConstructor()
            ->onlyMethods(['getOrder'])
            ->getMock();
        $payment->setAdditionalInformation('wallet_type', 'googlepay');
        $payment->setAdditionalInformation('card_display', 'Test Card Visa••••1111');
        $payment->setAdditionalInformation('wallet_token', 'dG9rZW4=');

        $handler = new PaymentResponseHandler($this->createMock(Payment\Transaction\Repository::class));
        $handler->handleNewTransaction(
            $payment,
            new Response(
                [
                    'transaction_id' => '60012345',
                    'auth_code' => 'ABC123',
                    'avs_result_code' => 'Y',
                    'acc_number' => 'XXXX1111',
                    'card_type' => 'Visa',
                    'is_fraud' => false,
                ]
            )
        );

        return $payment;
    }

    /**
     * @param Payment $payment
     * @param string $areaCode
     * @param bool $areaThrows
     * @return Wallet
     */
    private function getBlock(Payment $payment, string $areaCode, bool $areaThrows = false): Wallet
    {
        /** @var ConfigInterface|MockObject $config */
        $config = $this->createMock(ConfigInterface::class);
        $config->method('getValue')->willReturnCallback(
            static fn (string $field): ?string => self::CONFIG[$field] ?? null
        );

        $appState = $this->createMock(State::class);
        if ($areaThrows) {
            $appState->method('getAreaCode')->willThrowException(new LocalizedException(__('Area code is not set')));
        } else {
            $appState->method('getAreaCode')->willReturn($areaCode);
        }

        $block = new Wallet(
            $this->createMock(Context::class),
            $config,
            $appState
        );
        $block->setInfo($payment);

        return $block;
    }
}
