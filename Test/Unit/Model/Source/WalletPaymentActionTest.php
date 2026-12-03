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

namespace ParadoxLabs\Authnetcim\Test\Unit\Model\Source;

use ParadoxLabs\Authnetcim\Model\Source\WalletPaymentAction;
use PHPUnit\Framework\TestCase;

class WalletPaymentActionTest extends TestCase
{
    /**
     * @return void
     */
    public function testOffersOnlyAuthorizeAndCapture(): void
    {
        $options = (new WalletPaymentAction())->toOptionArray();

        $this->assertSame(
            ['authorize', 'authorize_capture'],
            array_column($options, 'value')
        );
        $this->assertNotContains('order', array_column($options, 'value'));
    }

    /**
     * @return void
     */
    public function testLabels(): void
    {
        $options = (new WalletPaymentAction())->toOptionArray();

        $this->assertSame(
            ['Authorize', 'Authorize and Capture'],
            array_map(static fn (array $option): string => (string)$option['label'], $options)
        );
    }
}
