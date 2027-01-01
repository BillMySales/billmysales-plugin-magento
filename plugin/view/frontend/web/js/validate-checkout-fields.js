/**
 * BillMySales for Magento.
 *
 * Copyright (c) 2026 BillMySales <https://www.billmysales.com>
 * Licensed under the GNU General Public License v3.0 or later.
 * See LICENSE file for more details.
 */

/**
 * Mixin of Magento_Checkout/js/view/shipping: validates the admin-defined
 * checkout fields (Plugin\Checkout\LayoutProcessorPlugin) before the shipping
 * step is saved, also with a saved address selected, when the checkout
 * doesn't validate the address form.
 */
define([], function () {
    'use strict';

    return function (Shipping) {
        return Shipping.extend({
            /**
             * @return {boolean} Whether the step can be saved.
             */
            validateShippingInformation: function () {
                var valid;

                this.source.set('params.invalid', false);
                this.source.trigger('billmysalesFields.data.validate');
                valid = !this.source.get('params.invalid');

                // Both, so the customer sees every error at once.
                return this._super() && valid;
            },
        });
    };
});
