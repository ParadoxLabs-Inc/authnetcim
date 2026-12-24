<?php

declare(strict_types=1);

namespace ParadoxLabs\Authnetcim\Test\Unit\Controller;

use Magento\Framework\App\Action\Forward;
use Magento\Framework\App\ActionFactory;
use Magento\Framework\App\Request\Http;
use ParadoxLabs\Authnetcim\Controller\Router;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;

class RouterTest extends TestCase
{
    private Router $router;
    private ActionFactory|MockObject $actionFactoryMock;

    protected function setUp(): void
    {
        $this->actionFactoryMock = $this->createMock(ActionFactory::class);
        $this->router = new Router($this->actionFactoryMock);
    }

    /**
     * @return array<string, array<int, string>>
     */
    public static function matchingPathProvider(): array
    {
        return [
            'no extension' => ['/.well-known/apple-developer-merchantid-domain-association'],
            'txt extension' => ['/.well-known/apple-developer-merchantid-domain-association.txt'],
            'trailing slash' => ['/.well-known/apple-developer-merchantid-domain-association/'],
            'txt trailing slash' => ['/.well-known/apple-developer-merchantid-domain-association.txt/'],
        ];
    }

    /**
     * @dataProvider matchingPathProvider
     * @param string $path
     */
    public function testMatchForwardsToWalletController(string $path): void
    {
        $forward = $this->createMock(Forward::class);
        $this->actionFactoryMock->expects($this->once())
            ->method('create')
            ->with(Forward::class)
            ->willReturn($forward);

        $request = $this->createRequestMock($path, 'cms');
        $request->expects($this->once())->method('setModuleName')->with('authnetcim')->willReturnSelf();
        $request->expects($this->once())->method('setControllerName')->with('wallet')->willReturnSelf();
        $request->expects($this->once())->method('setActionName')->with('domainAssociation')->willReturnSelf();

        $this->assertSame($forward, $this->router->match($request));
    }

    /**
     * @return array<string, array<int, string>>
     */
    public static function nonMatchingPathProvider(): array
    {
        return [
            'json extension' => ['/.well-known/apple-developer-merchantid-domain-association.json'],
            'double txt' => ['/.well-known/apple-developer-merchantid-domain-association.txt.txt'],
            'extra segment' => ['/.well-known/apple-developer-merchantid-domain-association/extra'],
            'suffix' => ['/.well-known/apple-developer-merchantid-domain-association-old'],
            'prefix' => ['/foo/.well-known/apple-developer-merchantid-domain-association'],
            'other file' => ['/.well-known/security.txt'],
            'empty' => ['/'],
        ];
    }

    /**
     * @dataProvider nonMatchingPathProvider
     * @param string $path
     */
    public function testMatchIgnoresOtherPaths(string $path): void
    {
        $this->actionFactoryMock->expects($this->never())->method('create');

        $request = $this->createRequestMock($path, 'cms');
        $request->expects($this->never())->method('setModuleName');

        $this->assertNull($this->router->match($request));
    }

    /**
     * @dataProvider matchingPathProvider
     * @param string $path
     */
    public function testMatchSkipsWhenAlreadyRouted(string $path): void
    {
        $this->actionFactoryMock->expects($this->never())->method('create');

        $request = $this->createRequestMock($path, 'authnetcim');
        $request->expects($this->never())->method('setModuleName');

        $this->assertNull($this->router->match($request));
    }

    /**
     * With Apple Pay disabled, the wallet controller forwards to the 404 page and the default router resets the module
     * to 'cms'. Matching that request again would loop until Magento's 100-iteration limit (HTTP 500).
     *
     * @dataProvider matchingPathProvider
     * @param string $path
     */
    public function testMatchSkipsAfterWalletControllerForwardedToNoRoute(string $path): void
    {
        $this->actionFactoryMock->expects($this->never())->method('create');

        $request = $this->createRequestMock($path, 'cms');
        $request->method('getBeforeForwardInfo')->with('module_name')->willReturn('authnetcim');
        $request->expects($this->never())->method('setModuleName');

        $this->assertNull($this->router->match($request));
    }

    private function createRequestMock(string $path, string $moduleName): Http|MockObject
    {
        $request = $this->createMock(Http::class);
        $request->method('getPathInfo')->willReturn($path);
        $request->method('getModuleName')->willReturn($moduleName);

        return $request;
    }
}
