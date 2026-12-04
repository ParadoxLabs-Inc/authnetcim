<?php

declare(strict_types=1);

namespace ParadoxLabs\Authnetcim\Test\Unit\Controller\Wallet;

use Magento\Framework\Controller\Result\Forward;
use Magento\Framework\Controller\Result\ForwardFactory;
use Magento\Framework\Controller\Result\Raw;
use Magento\Framework\Controller\Result\RawFactory;
use Magento\Store\Api\Data\StoreInterface;
use Magento\Store\Model\StoreManagerInterface;
use ParadoxLabs\Authnetcim\Controller\Wallet\DomainAssociation;
use ParadoxLabs\Authnetcim\Model\Wallet\Config;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;

class DomainAssociationTest extends TestCase
{
    private DomainAssociation $controller;
    private RawFactory|MockObject $rawFactoryMock;
    private ForwardFactory|MockObject $forwardFactoryMock;
    private Config|MockObject $configMock;

    protected function setUp(): void
    {
        $this->rawFactoryMock = $this->createMock(RawFactory::class);
        $this->forwardFactoryMock = $this->createMock(ForwardFactory::class);
        $this->configMock = $this->createMock(Config::class);

        $store = $this->createMock(StoreInterface::class);
        $store->method('getId')->willReturn(1);
        $storeManager = $this->createMock(StoreManagerInterface::class);
        $storeManager->method('getStore')->willReturn($store);

        $this->controller = new DomainAssociation(
            $this->rawFactoryMock,
            $this->forwardFactoryMock,
            $storeManager,
            $this->configMock,
        );
    }

    public function testExecuteServesContentsAsPlainText(): void
    {
        $this->configureConfig('file-contents', true, '1');

        $raw = $this->createMock(Raw::class);
        $raw->expects($this->once())->method('setHeader')->with('Content-Type', 'text/plain', true);
        $raw->expects($this->once())->method('setContents')->with('file-contents');
        $this->rawFactoryMock->method('create')->willReturn($raw);
        $this->forwardFactoryMock->expects($this->never())->method('create');

        $this->assertSame($raw, $this->controller->execute());
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public static function unavailableProvider(): array
    {
        return [
            'empty contents' => ['', true, '1'],
            'method inactive' => ['file-contents', false, '1'],
            'apple pay disabled' => ['file-contents', true, '0'],
        ];
    }

    /**
     * @dataProvider unavailableProvider
     * @param string $contents
     * @param bool $active
     * @param string $applePayActive
     */
    public function testExecuteForwardsToNoroute(string $contents, bool $active, string $applePayActive): void
    {
        $this->configureConfig($contents, $active, $applePayActive);

        $forward = $this->createMock(Forward::class);
        $forward->expects($this->once())->method('forward')->with('noroute')->willReturnSelf();
        $this->forwardFactoryMock->method('create')->willReturn($forward);
        $this->rawFactoryMock->expects($this->never())->method('create');

        $this->assertSame($forward, $this->controller->execute());
    }

    private function configureConfig(string $contents, bool $active, string $applePayActive): void
    {
        $this->configMock->method('getApplePayDomainAssociation')->willReturn($contents);
        $this->configMock->method('isActive')->willReturn($active);
        $this->configMock->method('getValue')->with('applepay_active')->willReturn($applePayActive);
    }
}
