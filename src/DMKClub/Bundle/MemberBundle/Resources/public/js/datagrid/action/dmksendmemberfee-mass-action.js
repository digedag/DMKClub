define([
    'jquery',
    'underscore',
    'orotranslation/js/translator',
    'oroui/js/messenger',
    'oroui/js/modal',
    'oro/datagrid/action/mass-action'
], function($, _, __, messenger, Modal, MassAction) {
    'use strict';

    /**
     * Send member fee to member by email.
     *
     * @export  dmkclubmember/js/datagrid/action/dmksendmemberfee-mass-action
     * @class   oro.datagrid.action.SendMemberFeeAction
     * @extends oro.datagrid.action.MassAction
     */
    const SendMemberFee = MassAction.extend({
        templateId: null,

        /**
         * @inheritdoc
         */
        constructor: function SendMemberFee(options) {
            SendMemberFee.__super__.constructor.call(this, options);
        },

        /**
         * @inheritdoc
         */
        initialize: function(options) {
            SendMemberFee.__super__.initialize.call(this, options);
            this.templateChoices = this.template_choices ||
                (this.options && this.options.template_choices) ||
                [];
        },

        /**
         * Opens the template selection dialog instead of the default confirmation.
         */
        execute: function() {
            if (!this.checkSelectionState()) {
                return;
            }

            this.templateId = null;

            if (!this.templateChoices.length) {
                messenger.notificationFlashMessage(
                    'error',
                    __('dmkclub.member.memberfee.action.send_memberfee.no_templates')
                );
                return;
            }

            this.openTemplateDialog();
        },

        /**
         * @returns {Object}
         */
        getActionParameters: function() {
            const params = SendMemberFee.__super__.getActionParameters.call(this);
            params.template = this.templateId;

            return params;
        },

        /**
         * Shows the template selector.
         */
        openTemplateDialog: function() {
            const selectId = 'fee-mail-template-' + this.cid;
            let optionsHtml = '<option value="">' + _.escape(
                __('dmkclub.member.memberfee.action.send_memberfee.template.placeholder')
            ) + '</option>';

            _.each(this.templateChoices, function(choice) {
                optionsHtml += '<option value="' + _.escape(choice.id) + '">' +
                    _.escape(choice.name) +
                    '</option>';
            });

            const content = '<div class="control-group">' +
                '<label class="control-label required" for="' + selectId + '">' +
                _.escape(__('dmkclub.member.memberfee.action.send_memberfee.template.label')) +
                '</label>' +
                '<div class="controls">' +
                '<select id="' + selectId + '" class="form-control" required>' + optionsHtml + '</select>' +
                '</div>' +
                '</div>';

            const modal = new Modal({
                title: __('dmkclub.member.memberfee.action.send_memberfee.dialog_title'),
                content: content,
                okText: __('dmkclub.member.memberfee.action.send_memberfee.send'),
                cancelText: __('dmkclub.member.memberfee.action.send_memberfee.cancel'),
                allowOk: true,
                okCloses: false,
                disposeOnHidden: true
            });

            modal.$el.on('change', 'select', function() {
                const hasValue = !!$(this).val();
                modal.$('.ok')
                    .toggleClass('disabled', !hasValue)
                    .attr('aria-disabled', !hasValue);
            });

            modal.on('ok', function() {
                const templateId = modal.$('select').val();
                if (!templateId) {
                    return;
                }

                this.templateId = templateId;
                modal.close();
                this.executeConfiguredAction();
            }.bind(this));

            modal.open();
            modal.$('.ok').addClass('disabled').attr('aria-disabled', 'true');
        }
    });

    return SendMemberFee;
});
