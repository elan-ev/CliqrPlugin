import Backbone from 'backbone';
import _ from 'underscore';

const showConfirmDialog = function (question, yes, no = null) {
    window.STUDIP.Dialog.confirm(question, yes, no);
};

// Mirrors Stud.IP core's extractButtons()
function extractDialogButtons(element) {
    const buttons = [];

    Backbone.$('[data-dialog-button]', element)
        .hide()
        .find('a,button')
        .addBack()
        .filter('a,button')
        .each(function () {
            const id = Backbone.$(this).uniqueId().attr('id');
            const classes = (Backbone.$(this).attr('class') || '').replace(/\bbutton\b/, '').trim();

            buttons.push({
                id,
                text: Backbone.$(this).text(),
                class: classes,
                name: Backbone.$(this).attr('name') || '',
                disabled: Backbone.$(this).is(':disabled'),
                click: () => this.click(),
            });
        });

    return buttons;
}

const showDialog = function (backboneView, dialogOptions) {
    return new Promise(function (resolve) {
        const hygenicDialogClass = _.uniqueId('cliqr--dialog-');

        Backbone.$(document).on(`dialog-update.${hygenicDialogClass}`, (_, data) => {
            if (data.dialog.closest('.ui-dialog').hasClass(hygenicDialogClass)) {
                data.dialog.append(backboneView.$el);

                const buttons = extractDialogButtons(backboneView.$el);
                const cancelButton = buttons.find((button) => button.class.split(' ').includes('cancel'));
                if (cancelButton) {
                    cancelButton.click = () => data.dialog.dialog('close');
                } else {
                    buttons.push({
                        text: 'Schließen',
                        class: 'cancel',
                        click: () => data.dialog.dialog('close'),
                    });
                }

                data.dialog.dialog('option', 'buttons', buttons).dialog('open');
                resolve(() => data.dialog.dialog('close'));
            }
        });

        Backbone.$(document).on(
            `dialogcreate.${hygenicDialogClass}`,
            `.${hygenicDialogClass}`,
            function (event, data) {
                Backbone.$(event.target).dialog('option', 'autoOpen', false);
            },
        );

        Backbone.$(document).on(
            `dialogclose.${hygenicDialogClass}`,
            `.${hygenicDialogClass}`,
            function (event) {
                if (Backbone.$(this).hasClass(hygenicDialogClass)) {
                    backboneView.destroy();
                    Backbone.$(document).off(`.${hygenicDialogClass}`);
                }
            },
        );

        window.STUDIP.Dialog.show('', {
            buttons: false,
            id: hygenicDialogClass,
            ...dialogOptions,
            dialogClass: `cliqr--dialog ${hygenicDialogClass}`,
        });
    });
};

export { showConfirmDialog, showDialog };