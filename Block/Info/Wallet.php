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

namespace ParadoxLabs\Authnetcim\Block\Info;

use Magento\Framework\App\Area;
use Magento\Framework\App\State;
use Magento\Framework\Phrase;
use Magento\Framework\View\Element\Template\Context;
use Magento\Payment\Block\ConfigurableInfo;
use Magento\Payment\Gateway\ConfigInterface;
use Throwable;
use ParadoxLabs\Authnetcim\Model\Wallet\WalletType;

/**
 * Payment info block: wallet type, card, and (admin only) transaction details.
 */
class Wallet extends ConfigurableInfo
{
    /**
     * @param Context $context
     * @param ConfigInterface $config
     * @param State $appState
     * @param array $data
     */
    public function __construct(
        Context $context,
        ConfigInterface $config,
        private readonly State $appState,
        array $data = [],
    ) {
        parent::__construct(
            $context,
            $config,
            $data
        );
    }

    /**
     * Show the private transaction details (AVS, auth code, transaction ID) only in the admin area.
     *
     * Core derives this from the payment method's store, which is set to the order's store as soon as anything in
     * the admin touches the method instance; that would hide the details from admins. An explicit is_secure_mode
     * (e.g. email and storefront rendering) still wins. With no area set, it stays secure.
     *
     * @return bool
     */
    public function getIsSecureMode()
    {
        if ($this->hasIsSecureMode()) {
            return (bool)(int)$this->_getData('is_secure_mode');
        }

        try {
            return $this->appState->getAreaCode() !== Area::AREA_ADMINHTML;
        } catch (Throwable) {
            return true;
        }
    }

    /**
     * @param string $field
     * @return Phrase
     */
    protected function getLabel($field)
    {
        return match ($field) {
            'wallet_type' => __('Wallet'),
            'card_display' => __('Card'),
            'avs_result_code' => __('AVS Response'),
            'auth_code' => __('Authorization Code'),
            'transaction_id' => __('Transaction ID'),
            default => __($field),
        };
    }

    /**
     * @param string $field
     * @param string $value
     * @return string|Phrase
     */
    protected function getValueView($field, $value)
    {
        if ($field === 'wallet_type') {
            return WalletType::LABELS[(string)$value] ?? $value;
        }

        return parent::getValueView($field, $value);
    }
}
