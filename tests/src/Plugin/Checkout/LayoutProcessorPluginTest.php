<?php

declare(strict_types=1);

/**
 * Tests for LayoutProcessorPlugin.
 *
 * @package BillMySales\TestsMagento
 */

namespace BillMySales\TestsMagento\Plugin\Checkout;

use BillMySales\Magento\Checkout\CheckoutFields;
use BillMySales\Magento\Plugin\Checkout\LayoutProcessorPlugin;
use Magento\Checkout\Block\Checkout\LayoutProcessor;
use Mockery;
use Mockery\Adapter\Phpunit\MockeryPHPUnitIntegration;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(LayoutProcessorPlugin::class)]
/**
 * LayoutProcessorPluginTest.
 */
final class LayoutProcessorPluginTest extends TestCase
{
    use MockeryPHPUnitIntegration;

    /**
     * A jsLayout with the shipping step's "before-form" area present, with
     * the given existing children.
     *
     * @param array<string,mixed> $children Existing children of the area.
     * @return array<string,mixed>
     */
    private static function jsLayout(array $children = []): array
    {
        return [
            'components' => [
                'checkout' => [
                    'children' => [
                        'steps' => [
                            'children' => [
                                'shipping-step' => [
                                    'children' => [
                                        'shippingAddress' => [
                                            'children' => [
                                                'before-form' => [
                                                    'children' => $children,
                                                ],
                                            ],
                                        ],
                                    ],
                                ],
                            ],
                        ],
                    ],
                ],
            ],
        ];
    }

    /**
     * @return void
     */
    public function testReturnsResultUnchangedWithNoFieldsConfigured(): void
    {
        $checkoutFields = Mockery::mock(CheckoutFields::class);
        $checkoutFields->shouldReceive('get')->once()->andReturn([]);

        $subject = Mockery::mock(LayoutProcessor::class);
        $result = self::jsLayout();

        self::assertSame($result, (new LayoutProcessorPlugin($checkoutFields))->afterProcess($subject, $result));
    }

    /**
     * @return void
     */
    public function testReturnsResultUnchangedWhenTheShippingStepIsMissing(): void
    {
        $checkoutFields = Mockery::mock(CheckoutFields::class);
        $checkoutFields->shouldReceive('get')->once()->andReturn([
            ['key' => 'rut', 'label' => 'RUT', 'values' => [], 'required' => true],
        ]);

        $subject = Mockery::mock(LayoutProcessor::class);
        $result = ['components' => []];

        self::assertSame($result, (new LayoutProcessorPlugin($checkoutFields))->afterProcess($subject, $result));
    }

    /**
     * The area is shown above the address form and also to a customer who
     * picks a saved address, when there is no address form.
     *
     * @return void
     */
    public function testAddsATextFieldToTheShippingStep(): void
    {
        $checkoutFields = Mockery::mock(CheckoutFields::class);
        $checkoutFields->shouldReceive('get')->once()->andReturn([
            ['key' => 'rut', 'label' => 'RUT', 'values' => [], 'required' => true],
        ]);

        $subject = Mockery::mock(LayoutProcessor::class);
        $result = self::jsLayout(['company' => ['label' => 'Company']]);

        $processed = (new LayoutProcessorPlugin($checkoutFields))->afterProcess($subject, $result);

        $area = $processed['components']['checkout']['children']['steps']['children']['shipping-step']
            ['children']['shippingAddress']['children']['before-form']['children'];

        self::assertArrayHasKey('company', $area);
        self::assertSame('uiComponent', $area['billmysales-fields']['component']);
        self::assertSame(
            'BillMySales_Magento/checkout-fields',
            $area['billmysales-fields']['config']['template']
        );
        self::assertSame([
            'component' => 'Magento_Ui/js/form/element/abstract',
            'config' => [
                'customScope' => 'billmysalesFields',
                'template' => 'ui/form/field',
                'elementTmpl' => 'ui/form/element/input',
            ],
            'dataScope' => 'shippingAddress.billmysales_fields.rut',
            'label' => 'RUT',
            'provider' => 'checkoutProvider',
            'sortOrder' => 0,
            'validation' => ['required-entry' => true],
            'options' => [],
            'visible' => true,
        ], $area['billmysales-fields']['children']['rut']);
    }

    /**
     * @return void
     */
    public function testAddsASelectFieldWithABlankFirstOption(): void
    {
        $checkoutFields = Mockery::mock(CheckoutFields::class);
        $checkoutFields->shouldReceive('get')->once()->andReturn([
            ['key' => 'doc_type', 'label' => 'Document type', 'values' => ['Receipt', 'Invoice'], 'required' => false],
        ]);

        $subject = Mockery::mock(LayoutProcessor::class);
        $result = self::jsLayout();

        $processed = (new LayoutProcessorPlugin($checkoutFields))->afterProcess($subject, $result);

        $field = $processed['components']['checkout']['children']['steps']['children']['shipping-step']
            ['children']['shippingAddress']['children']['before-form']['children']
            ['billmysales-fields']['children']['doc_type'];

        self::assertSame('Magento_Ui/js/form/element/select', $field['component']);
        self::assertSame('ui/form/element/select', $field['config']['elementTmpl']);
        self::assertSame([
            ['value' => '', 'label' => ''],
            ['value' => 'Receipt', 'label' => 'Receipt'],
            ['value' => 'Invoice', 'label' => 'Invoice'],
        ], $field['options']);
    }
}
