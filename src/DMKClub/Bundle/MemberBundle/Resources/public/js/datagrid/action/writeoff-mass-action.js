define(function(require) {
    'use strict';

    const MassAction = require('oro/datagrid/action/mass-action');
    const Modal = require('oroui/js/modal');
    const __ = require('orotranslation/js/translator');

    /**
     * Massenaktion "Abschreiben": Oro-Modal mit Grund und Datum.
     *
     * @export  dmkclubmember/js/datagrid/action/writeoff-mass-action
     */
    const WriteOffMassAction = MassAction.extend({
        execute: function() {
            if (!this.checkSelectionState()) {
                return;
            }

            const modal = new Modal({
                title: __('dmkclub.member.memberfee.action.write_off.title'),
                content: this.getDialogContent(),
                okText: __('dmkclub.member.memberfee.action.write_off.ok'),
                cancelText: __('dmkclub.member.memberfee.action.write_off.cancel'),
                allowCancel: true,
                okCloses: true
            });

            modal.on('ok', function() {
                const reason = modal.$el.find('.writeoff-reason').val();
                const date = modal.$el.find('.writeoff-date').val();

                this.writeOffReason = reason ? reason.trim() : '';
                this.writeOffDate = date || '';
                WriteOffMassAction.__super__.execute.call(this);
            }.bind(this));

            modal.open();
        },

        getDialogContent: function() {
            const today = new Date();
            const pad = function(value) {
                return String(value).padStart(2, '0');
            };
            const date = today.getFullYear() + '-' + pad(today.getMonth() + 1) + '-' + pad(today.getDate());

            return '' +
                '<div class="control-group">' +
                '  <label class="control-label" for="writeoff-reason">' +
                __('dmkclub.member.memberfee.action.write_off.reason_label') +
                '</label>' +
                '  <div class="controls">' +
                '    <input type="text" id="writeoff-reason" class="writeoff-reason" value="' +
                __('dmkclub.member.memberfee.write_off.default_reason') +
                '">' +
                '  </div>' +
                '</div>' +
                '<div class="control-group">' +
                '  <label class="control-label" for="writeoff-date">' +
                __('dmkclub.member.memberfee.action.write_off.date_label') +
                '</label>' +
                '  <div class="controls">' +
                '    <input type="date" id="writeoff-date" class="writeoff-date" value="' + date + '">' +
                '  </div>' +
                '</div>';
        },

        getActionParameters: function() {
            const params = WriteOffMassAction.__super__.getActionParameters.call(this);
            if (this.writeOffReason) {
                params.writeOffReason = this.writeOffReason;
            }
            if (this.writeOffDate) {
                params.writeOffDate = this.writeOffDate;
            }

            return params;
        }
    });

    return WriteOffMassAction;
});
