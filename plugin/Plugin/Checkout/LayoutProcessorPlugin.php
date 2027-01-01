<?php

declare(strict_types=1);

/**
 * BillMySales for Magento.
 *
 * Copyright (c) 2026 BillMySales <https://www.billmysales.com>
 * Licensed under the GNU General Public License v3.0 or later.
 * See LICENSE file for more details.
 */

namespace BillMySales\Magento\Plugin\Checkout;

use BillMySales\Magento\Checkout\CheckoutFields;
use Magento\Checkout\Block\Checkout\LayoutProcessor;

/**
 * Adds the admin-defined checkout fields to the shipping step's "before-form"
 * area (above the address form), which every customer sees: with a saved
 * address selected there is no address form. Each field is bound to its own
 * scratch data scope (shippingAddress.billmysales_fields.*,
 * not a real address attribute: Magento\Quote\Model\Quote\Address only
 * carries a custom_attributes code that is also a real customer_address EAV
 * attribute, which these dynamic, admin-defined fields aren't).
 * view/frontend/web/js/collect-checkout-fields.js (a payload-extender
 * mixin) reads them from there and combines them into the one
 * extension attribute etc/extension_attributes.xml declares.
 * view/frontend/web/js/validate-checkout-fields.js validates them, whatever
 * the address, through their own validation scope (VALIDATION_SCOPE).
 */
class LayoutProcessorPlugin
{
    /**
     * Scope of the validation event the fields listen to (the address form
     * has its own, and isn't validated when a saved address is selected).
     */
    private const VALIDATION_SCOPE = 'billmysalesFields';

    /**
     * The admin-defined checkout fields.
     *
     * @var CheckoutFields
     */
    private CheckoutFields $checkoutFields;

    /**
     * @param CheckoutFields $checkoutFields The admin-defined checkout fields.
     */
    public function __construct(CheckoutFields $checkoutFields)
    {
        $this->checkoutFields = $checkoutFields;
    }

    /**
     * Adds the fields to the shipping step, above the address form.
     *
     * @param LayoutProcessor $subject The checkout's own layout processor.
     * @param array<string,mixed> $result Its own result.
     * @return array<string,mixed>
     */
    public function afterProcess(LayoutProcessor $subject, array $result): array // phpcs:ignore
    {
        $fields = $this->checkoutFields->get();
        if (empty($fields)) {
            return $result;
        }

        if (!isset(
            $result['components']['checkout']['children']['steps']['children']['shipping-step']
            ['children']['shippingAddress']['children']['before-form']
        )) {
            return $result;
        }

        $children = [];
        foreach ($fields as $sortOrder => $field) {
            $children[$field['key']] = $this->fieldConfig($field, $sortOrder);
        }
        $area = &$result['components']['checkout']['children']['steps']['children']['shipping-step']
            ['children']['shippingAddress']['children']['before-form']['children'];
        $area['billmysales-fields'] = [
            'component' => 'uiComponent',
            'config' => ['template' => 'BillMySales_Magento/checkout-fields'],
            'children' => $children,
        ];
        return $result;
    }

    /**
     * The knockout UI component configuration of one field, in the same
     * shape Magento's own AttributeMerger builds for a customer address
     * attribute (Magento\Checkout\Block\Checkout\AttributeMerger::getFieldConfig()).
     *
     * @param array{key:string,label:string,values:string[],required:bool} $field Field definition.
     * @param int $sortOrder Field's position among the others.
     * @return array<string,mixed>
     */
    private function fieldConfig(array $field, int $sortOrder): array
    {
        $isSelect = !empty($field['values']);
        return [
            'component' => $isSelect ? 'Magento_Ui/js/form/element/select' : 'Magento_Ui/js/form/element/abstract',
            'config' => [
                'customScope' => self::VALIDATION_SCOPE,
                'template' => 'ui/form/field',
                'elementTmpl' => $isSelect ? 'ui/form/element/select' : 'ui/form/element/input',
            ],
            'dataScope' => 'shippingAddress.billmysales_fields.' . $field['key'],
            'label' => $field['label'],
            'provider' => 'checkoutProvider',
            'sortOrder' => $sortOrder,
            'validation' => ['required-entry' => $field['required']],
            'options' => $isSelect ? $this->options($field['values']) : [],
            'visible' => true,
        ];
    }

    /**
     * A select field's options, with a blank one first (no value selected yet).
     *
     * @param string[] $values Field's own values.
     * @return array<int,array{value:string,label:string}>
     */
    private function options(array $values): array
    {
        $options = [['value' => '', 'label' => '']];
        foreach ($values as $value) {
            $options[] = ['value' => $value, 'label' => $value];
        }
        return $options;
    }
}
